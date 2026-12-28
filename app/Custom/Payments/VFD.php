<?php

namespace App\Custom\Payments;

use App\Custom\CachedMiddleware;
use App\Enums\Transaction\Type;
use App\Models\Account;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletService;
use Cknow\Money\Money;
use Closure;
use Exception;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class VFD
{
    const ACCESS_TOKEN = "vfd_access_token";

    public static string $url = "https://api-devapps.vfdbank.systems/vtech-wallet/api/v1/wallet2";

    public static function wid() : string
    {
        $api    = config("vfd.consumer.key");
        $secret = config("vfd.consumer.secret");

        return base64_encode($api . ":" . $secret);
    }

    public static function auth() : ?string
    {
        $api    = config("vfd.consumer.key");
        $secret = config("vfd.consumer.secret");

        $payload = [
            "grant_type" => "client_credentials",
        ];

        $result = Http::withBasicAuth($api, $secret)->asForm()->post("https://api-devapps.vfdbank.systems/v-token/v1/oauth2/token", $payload);

        abort_if($result->json("error"), 400, "Failed to Authenticate VFD Wallet");

        //Cache::set(self::ACCESS_TOKEN, $result->json("access_token"), $result->json("expires_in") / 1000000);

        return $result->json("access_token");
    }

    public static function token() : ?string
    {
        return Cache::remember(self::ACCESS_TOKEN, 7 * 24 * 3600, fn () => self::auth());
    }

    private static function setup(?Closure $middleware = null) : Http|PendingRequest
    {
        $request = Http::withToken(self::token())
            ->acceptJson()
            ->asJson()
            ->baseUrl(self::$url);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }

    private static function post(string $url, array $payload = [], ?Closure $middleware = null) : Response
    {
        return self::setup($middleware)->post($url, $payload);
    }

    private static function get(string $url, array $query = [], ?Closure $middleware = null) : Response
    {
        return self::setup($middleware)->get($url, $query);
    }

    // public static function create(User $user):array
    // {
    //     $data = [
    //         "firstname" => $user->firstname,
    //         "lastname"  => $user->lastname,
    //         "dob"       => $user->birthday_at->format("d F Y"),
    //         "address"   => $user->address->full_address,
    //         "gender"    => $user->gender->label(),
    //         "phone"     => $user->phone->formatE164(),
    //         "bvn"       => $user->bvn,
    //     ];

    //     $wid = self::wid();

    //     $reply = self::post("/client/individual?wallet-credentials={$wid}", $data);
    //     abort_unless($reply["status"] == "00" or $reply["status"] == "01", 400, "Failed to create VFD wallet");

    //     return $reply["data"];
    // }


    public static function create(User $user) : array
    {
        $data = http_build_query([
            "wallet-credentials" => self::wid(),
            "dateOfBirth"        => $user->birthday_at->format("d-M-Y"),
            "bvn"                => $user->bvn,
        ]);

        $reply = self::post("/client/create?{$data}");

        abort_unless($reply[ "status" ] == "00" or $reply[ "status" ] == "01", 400, "Failed to create VFD wallet");

        return $reply[ "data" ];
    }

    public static function balance(Wallet $wallet) : string
    {
        return self::info($wallet)[ "accountBalance" ];
    }

    public static function info(Wallet $wallet) : array
    {
        $data = [
            "wallet-credentials" => self::wid(),
            "accountNumber"      => $wallet->account,
        ];

        $reply = self::get("/account/enquiry", $data, CachedMiddleware::getTimedCache());
        report_unless($reply[ "status" ] == "00", "Failed to get account details");

        return $reply[ "data" ];
    }

    public static function withdraw(Wallet $wallet, Money $money) : array
    {
        $data = [

            "fromAccount"   => config("vfd.account.number"),
            "fromClient"    => config("vfd.account.name"),
            "fromClientId"  => config("vfd.account.client"),
            "fromSavingsId" => config("vfd.account.savings"),
            "fromBank"      => "999999",
            "toAccount"     => $wallet->account,
            "toClient"      => $wallet->name,
            "toClientId"    => $wallet->cid,
            "toSavingsId"   => $wallet->aid,
            "toBVN"         => $wallet->bvn,
            "amount"        => $money->getAmount(),
            "signature"     => hash("sha512", config("vfd.account.number") . $wallet->account),
            "remark"        => "Transfer From Stacs VFD Account to {$wallet->user->fullname}",
            "reference"     => "Stacs Testing Wallet-" . Payment::reference(Type::CREDIT),
            "transferType"  => "intra",

        ];

        $wid = self::wid();

        $reply = self::post("/transfer?wallet-credentials={$wid}", $data);
        abort_unless($reply[ "status" ] == "00", 400, "Failed to Transfer Money");

        return [
            "pid"       => $reply[ "data" ][ "txnId" ],
            "reference" => $reply[ "data" ][ "txnId" ],
            "currency"  => $money->getCurrency()->getCode(),
            "amount"    => $money->getAmount(),
            "status"    => "successful",
        ];
    }

    public static function payInterest(Wallet $wallet) : array
    {
        $money = WalletService::interest($wallet);
        $data  = [

            "fromAccount"   => config("vfd.account.number"),
            "fromClient"    => config("vfd.account.name"),
            "fromClientId"  => config("vfd.account.client"),
            "fromSavingsId" => config("vfd.account.savings"),
            "fromBank"      => "999999",
            "toAccount"     => $wallet->account,
            "toClient"      => $wallet->name,
            "toClientId"    => $wallet->cid,
            "toSavingsId"   => $wallet->aid,
            "toBVN"         => $wallet->bvn,
            "amount"        => $money->getAmount(),
            "signature"     => hash("sha512", config("vfd.account.number") . $wallet->account),
            "remark"        => "Stacs Interest Payment on Wallet",
            "reference"     => "Stacs Testing Wallet-" . Payment::reference(Type::CREDIT),
            "transferType"  => "intra",

        ];

        $wid = self::wid();

        $reply = self::post("/transfer?wallet-credentials={$wid}", $data);
        abort_unless($reply[ "status" ] == "00", 400, "Failed to Transfer Money");

        return [
            "pid"       => $reply[ "data" ][ "txnId" ],
            "reference" => $reply[ "data" ][ "txnId" ],
            "currency"  => $money->getCurrency()->getCode(),
            "amount"    => $money->getAmount(),
            "status"    => "successful",
        ];
    }

    public static function transfer(User $user, Account $account, Money $money) : array
    {
        $data = [
            "fromAccount"   => config("vfd.account.number"),
            "fromClient"    => config("vfd.account.name"),
            "fromClientId"  => config("vfd.account.client"),
            "fromSavingsId" => config("vfd.account.savings"),
            "fromBank"      => "999999",
            // "fromBVN"       => $wallet->bvn,
            "toAccount"     => $account->number,
            "toClient"      => $account->name,
            //"toClientId"    => config("vfd.account.client"),
            //"toSavingsId"   => config("vfd.account.savings"),
            "toBank"        => $account->code,
            "amount"        => $money->getAmount() / 100,
            "signature"     => hash("sha512", config("vfd.account.number") . $account->number),
            "remark"        => "Transfer From Stacs VFD Account to {$user->fullname}",
            "reference"     => "Stacs Testing Wallet-" . Payment::reference(Type::CREDIT),
            "transferType"  => "inter",
        ];

        $wid = self::wid();

        $reply = self::post("/transfer?wallet-credentials={$wid}", $data);
        throw_unless($reply[ "status" ] == "00", new Exception("Failed to Transfer Money From VFD Wallet"));
        //abort_unless($reply["status"] == "00", 400, "Failed to Make Payment From Wallet");

        return [
            "pid"       => $reply[ "data" ][ "txnId" ],
            "reference" => $reply[ "data" ][ "txnId" ],
            "currency"  => $money->getCurrency()->getCode(),
            "amount"    => $money->getAmount(),
            "status"    => "successful",
        ];
    }

    public static function payment(Wallet $wallet, Money $money) : array
    {
        $data = [
            "fromAccount"   => $wallet->account,
            "fromClient"    => $wallet->name,
            "fromClientId"  => $wallet->cid,
            "fromSavingsId" => $wallet->aid,
            "fromBVN"       => $wallet->bvn,
            "toAccount"     => config("vfd.account.number"),
            "toClient"      => config("vfd.account.name"),
            "toClientId"    => config("vfd.account.client"),
            "toSavingsId"   => config("vfd.account.savings"),
            "toBank"        => "999999",
            "amount"        => $money->getAmount() / 100,
            "signature"     => hash("sha512", $wallet->account . config("vfd.account.number")),
            "remark"        => "Payment From {$wallet->user->fullname} to Stacs VFD Account",
            "reference"     => "Stacs Testing Wallet-" . Payment::reference(),
            "transferType"  => "intra",
        ];

        $wid = self::wid();

        $reply = self::post("/transfer?wallet-credentials={$wid}", $data);
        abort_unless($reply[ "status" ] == "00", 400, "Failed to Make Payment From Wallet");

        return $reply[ "data" ];
    }

    public static function getTransaction(string $reference) : array
    {
        $data = [
            "wallet-credentials" => self::wid(),
            "reference"          => $reference,
        ];

        $reply = self::get("/transactions", $data, CachedMiddleware::getTimedCache());
        abort_unless($reply[ "status" ] == "00", 400, "Failed to get Transaction");

        return $reply[ "data" ];
    }

    public static function getTransactions(Wallet $wallet, Carbon $date = null) : Collection
    {
        if (is_null($date)) {
            $date = $wallet->created_at;
        }
        $data = [
            "wallet-credentials" => self::wid(),
            "account"            => $wallet->account,
            "page"               => 1,
            "fromDate"           => $date,
            "endDate"            => now()->format("Y-m-d"),
        ];

        $reply = self::get("/account/transactions", $data, CachedMiddleware::getTimedCache());
        abort_unless($reply[ "status" ] == "00", 400, "Failed to get Transaction List");

        $transactions = collect($reply[ "data" ]);

        return $transactions->map(fn ($transaction) => [
            "id"      => $transaction[ "id" ],
            //"reference" => $transaction["reference"],
            "amount"  => money_parse($transaction[ "amount" ], $transaction[ "currency" ][ "code" ]),
            "balance" => money_parse($transaction[ "runningBalance" ], $transaction[ "currency" ][ "code" ]),
            "type"    => Type::VFD($transaction[ "transactionType" ][ "value" ]),
            "date"    => self::getDateTime($transaction[ "date" ], $transaction[ "transactionTime" ]),
            "message" => $transaction[ "paymentDetailData" ][ "remarks" ],
        ]);
    }

    private static function getDateTime(array $date, array $time) : Carbon
    {
        $date = implode("-", $date);
        $hrs  = str_pad($time[ "hour" ], 2, "0", STR_PAD_LEFT);
        $min  = str_pad($time[ "minute" ], 2, "0", STR_PAD_LEFT);
        $sec  = str_pad($time[ "second" ], 2, "0", STR_PAD_LEFT);
        $mic  = str_pad($time[ "nano" ], 6, "0", STR_PAD_LEFT);

        return Carbon::createFromFormat("Y-m-d G:i:s.u", "{$date} {$hrs}:{$min}:{$sec}.{$mic}");
    }


    public static function remove(Wallet $wallet) : array
    {
        $data = [
            "accountNo" => $wallet->account,
        ];

        $wid = self::wid();

        $reply = self::post("/client/release?wallet-credentials={$wid}", $data);
        abort_unless($reply[ "status" ] == "00", 400, "Failed to get Transaction List");

        return $reply[ "data" ];
    }

    public static function getAccountToken(Account $account, Money $money, int $freq) : string
    {
        $data = [
            "reference"        => Payment::reference(),
            "payerBank"        => $account->code,
            "payerAccount"     => $account->number,
            "payerAddress"     => $account->user->address,
            "payerPhone"       => $account->user->phone,
            "payerEmail"       => $account->user->email,
            "payerAccountName" => $account->user->fullname,
            "receiverBank"     => "99999",
            "receiverAccount"  => config("vfd.account.number"),
            "amount"           => $money->getAmount(),
            "frequency"        => $freq,
            "startDate"        => now(),
            "endDate"          => now()->addYears(2),
        ];

        $wid = self::wid();

        $reply = self::post("/directdebit/mandate/setup?wallet-credentials={$wid}", $data);

        abort_unless($reply[ "status" ] == "00", 400, "Failed to get Transaction List");

        return $reply[ "data" ][ "mandateCode" ];
    }

    public static function payWithAccount(Subscription $subscription)
    {
        $data = [
            "amount"               => $subscription->amount->getAmount(),
            "narration"            => "Automatic Payment for {$subscription->subscribable}",
            "mandateReference"     => "",
            "transactionReference" => "",
        ];

        $wid = self::wid();

        $reply = self::post("/directdebit/account/debit?wallet-credentials={$wid}", $data);

        abort_unless($reply[ "status" ] == "00", 400, "Failed to get Transaction List");

        return $reply[ "data" ][ "mandateCode" ];
    }

    public static function payWithWallet(Subscription $subscription) : array
    {
        return self::payment($subscription->payable, $subscription->amount);
    }
}
