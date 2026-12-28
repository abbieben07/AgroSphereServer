<?php

namespace App\Custom\Vendors;

use App\Custom\Payments\Payment;
use App\Custom\Vendor;
use App\Enums\Transaction\Platform;
use App\Enums\Transaction\Status;
use App\Enums\Transaction\Type;
use App\Models\Account;
use App\Models\Card;
use App\Models\Easy;
use App\Models\Qualification;
use App\Models\RNPL;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vault;
use App\Models\Zero;
use App\Services\EasyService;
use App\Services\QualificationService;
use App\Services\RNPLService;
use App\Services\TransactionService;
use App\Services\VaultService;
use App\Services\ZeroService;
use Carbon\Carbon;
use Cknow\Money\Money;
use Closure;
use Exception;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Money\Money as BaseMoney;

class Flutterwave extends Vendor
{
    public static string $url = "https://api.flutterwave.com/v3";

    public static function setup(?Closure $middleware): Http|PendingRequest
    {
        $request = Http::acceptJson()
            ->withToken(config("flutterwave.secret"))
            ->asJson()
            ->baseUrl(self::$url);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }

    public static function account(Account $account)
    {
        $payload  = [
            "account_number" => $account->number,
            "account_bank"   => $account->code,
        ];
        $response = self::post("/accounts/resolve", $payload);

        $response->throwIf(fn (Response $response) => $response->json("status") !== "success");

        $data = $response->json("data");

        return [
            "name" => data_get($data, "account_name"),
        ];
    }

    public static function transfer(User $user, Account $account, Money|BaseMoney $money): array
    {
        $data = [
            "amount"           => $money->getAmount() / 100,
            "account_bank"     => $account->code,
            "account_number"   => $account->number,
            "narration"        => "Stacs Withdrawal Payment",
            "currency"         => $money->getCurrency(),
            "reference"        => Payment::reference(Type::CREDIT),
            "beneficiary_name" => $user->fullname,
        ];

        $response = self::post("/transfers", $data);

        $response->throwIf(fn (Response $response) => $response->json("status") !== "success");

        $data = $response->json("data");

        return [
            "pid"       => data_get($data, "id"),
            "reference" => data_get($data, "reference"),
            "amount"    => self::getMoney(data_get($data, "amount"), data_get($data, "currency")),
            "status"    => data_get($data, "status"),
            "platform"  => Platform::FLUTTERWAVE,
        ];
    }

    public static function getTransfer(string $id): ?array
    {
        $response = self::get("/transfers/{$id}");

        $response->throwIf(fn (Response $response) => $response->json("status") !== "success");

        $data = $response->json("data");

        return [
            "pid"       => data_get($data, "id"),
            "reference" => data_get($data, "reference"),
            "amount"    => self::getMoney(data_get($data, "amount"), data_get($data, "currency")),
            "status"    => data_get($data, "status"),
            "platform"  => Platform::FLUTTERWAVE,
        ];
    }

    public static function getPayment(string $id): ?array
    {
        $response = self::get("/transactions/{$id}/verify");

        $response->throwIf(fn (Response $response) => $response->json("status") !== "success");

        $data = $response->json("data");

        return [
            "pid"       => data_get($data, "id"),
            "reference" => data_get($data, "tx_ref"),
            "amount"    => self::getMoney(data_get($data, "amount"), data_get($data, "currency")),
            "status"    => data_get($data, "status"),
            "platform"  => Platform::FLUTTERWAVE,
        ];
    }


    public static function transaction($id): array
    {
        return self::get("/transactions/{$id}/verify")["data"];
    }

    public static function getTransaction(string $id): array
    {
        $response = self::get("/transactions/{$id}/verify");

        $response->throwIf(fn (Response $response) => $response->json("status") !== "success");

        return $response->json("data");
    }

    public static function createCard(User $user, array $data): array
    {
        /** @var Carbon $expiry */
        $expiry = Carbon::createFromFormat("m/y", $data["expiry"]);
        $data   = [
            "amount"        => 1,
            "currency"      => "NGN",
            "card_number"   => $data["number"],
            "cvv"           => $data["cvv"],
            "expiry_month"  => $expiry->format("m"),
            "expiry_year"   => $expiry->format("y"),
            "tx_ref"        => Payment::reference(),
            "email"         => $user->email,
            "authorization" => [
                "mode" => "pin",
                "pin"  => $data["pin"],
                // "city"    => $user->address->city,
                // "address" => $user->address->street,
                // "state"   => $user->address->state,
                // "country" => $user->address->country,
            ],
            "phone_number"  => $user->phone,
            "fullname"      => $user->fullname,
            "preauthorize"  => false,
            "redirect_url"  => config("flutterwave.redirect"),
            "client_ip"     => request()->getClientIp(),
        ];

        $response = self::post("/charges?type=card", [ "client" => self::encrypt($data) ]);

        $response->throwIf(fn (Response $response) => $response->json("status") !== "success");

        return $response["data"];

    }

    public static function validateCard($data): array
    {
        $data = [
            "otp"     => $data["otp"],
            "flw_ref" => $data["reference"],
        ];

        $response = self::post("/validate-charge", $data);

        $response->throwIf(fn (Response $response) => $response->json("status") !== "success");

        return $response->json("data");
    }

    public static function tokenizeCard(Card $card, string $pid)
    {
        $data = self::getTransaction($pid);
        abort_unless(isset($data["card"]["token"]), 400, "Failed to Tokenize card");

        $card->update([ "token" => $data["card"]["token"] ]);
    }

    public static function chargeCard(Card $card, Money|BaseMoney $money): array
    {
        $data = [
            "narration"    => "Stacs Payment via Debit Card",
            "token"        => $card->token,
            "currency"     => $money->getCurrency()->getCode(),
            "country"      => "NG",
            "amount"       => $money->getAmount(),
            "tx_ref"       => Payment::reference(),
            "email"        => $card->user->email,
            "phone"        => $card->user->phone->formatE164(),
            "first_name"   => $card->user->firstname,
            "last_name"    => $card->user->lastname,
            "preauthorize" => true
        ];

        $response = self::post("/tokenized-charges", $data);

        $response->throwIf(fn (Response $response) => $response->json("status") !== "success");

        return $response["data"];
    }

    public static function getCard(string $id): ?array
    {
        $response = self::get("/transactions/{$id}/verify");
        if (!isset($response["data"])) {
            return null;
        }

        return $response["data"];
    }

    public static function payWithCard(Subscription $subscription)
    {
        $data = [
            "narration"    => "Auto Payments for {$subscription->subscribable->title}",
            "token"        => $subscription->payable->token,
            "currency"     => $subscription->amount->getCurrency()->getCode(),
            "country"      => "NG",
            "amount"       => $subscription->amount->getAmount(),
            "tx_ref"       => Payment::reference(),
            "email"        => $subscription->user->email,
            "firstname"    => $subscription->user->firstname,
            "lastname"     => $subscription->user->lastname,
            "preauthorize" => true
        ];

        $response = self::post("/tokenized-charges", $data);

        $response->throwIf(fn (Response $response) => $response->json("status") !== "success");

        return $response["data"];
    }

    public static function encrypt(mixed $data): string
    {
        return base64_encode(openssl_encrypt(json_encode($data), "DES-EDE3", config("flutterwave.encryption"), OPENSSL_RAW_DATA));
    }

    public static function webhook(string $event, array $data, array $meta = [])
    {
        switch ($event) {
            case "charge.completed":
                self::webhookPayment($data);
                break;
            case "transfer.completed":
                self::webhookTransfer($data);
                break;
            default:
                abort(200, "Flutterwave Event Unknown");
        }
    }

    public static function webhookPayment(array $data)
    {
        $amount  = self::getMoney(data_get($data, "amount"), data_get($data, "currency"));
        $status  = data_get($data, "status");
        $payload = [
            "platform"  => Platform::FLUTTERWAVE,
            "amount"    => $amount,
            "reference" => data_get($data, "tx_ref"),
            "pid"       => data_get($data, "id"),
            "status"    => $status
        ];

        /** @var Transaction $transaction */
        $transaction = Transaction::reference($payload)->first();
        if ($transaction) {
            if ($transaction->amount->equals($amount)) {
                if (Str::similar(data_get($data, "status"), "successful")) {
                    $transaction->verify(Status::SUCCESSFUL);
                } elseif (Str::similar(data_get($data, "status"), "failed")) {
                    $transaction->verify(Status::FAILED);
                } else {
                    abort(200, "Flutterwave Payment: Status Unknown");
                }
            } else {
                abort(200, "Flutterwave Payment: Amount Unknown");
            }
            //$transaction->verify();
        } else {
            $metadata = data_get($data, "metadata");

            //self::action($metadata, [ "channel" => "mobile", ...$payload, ...$metadata["extra"] ]);

            TransactionService::setFutureTransaction([ "amount" => $amount, ...$payload ]);
        }
    }

    public static function webhookTransfer(array $data)
    {
        $amount  = self::getMoney(data_get($data, "amount"), data_get($data, "currency"));
        $status  = data_get($data, "status");
        $payload = [
            "platform"  => Platform::FLUTTERWAVE,
            "amount"    => $amount,
            "reference" => $data["reference"],
            "pid"       => $data["id"],
            "status"    => $status
        ];

        /** @var Transaction $transaction */
        $transaction = Transaction::reference($payload)->first();
        if ($transaction) {
            if ($transaction->amount->equals($amount)) {
                if (Str::similar(data_get($data, "status"), "success")) {
                    $transaction->status = Status::SUCCESSFUL;
                } elseif (Str::similar(data_get($data, "status"), "failed")) {
                    $transaction->status = Status::FAILED;
                } else {
                    abort(500, "Flutterwave Payment Status Unknown");
                }
            } else {
                abort(500, "Flutterwave Payment Amount Unknown");
            }
            //$transaction->verify();
        } else {
            TransactionService::setFutureTransaction([ "amount" => $amount, ...$payload ]);
        }
    }

    public static function amount($amount): float|int
    {
        return is_float($amount) ? $amount : $amount * 100;
    }

    public static function getMoney(int|float|string|Money $amount, string $currency = "NGN"): Money
    {
        if ($amount instanceof Money) {
            return $amount;
        } else if (is_int($amount)) {
            return money_parse($amount * 100, $currency);
        } else {
            return money_parse($amount, $currency);
        }
    }

    public static function action(array $metadata, array $data)
    {
        $user = data_get($metadata, "user");
        switch (data_get($metadata, "action")) {
            case "vault_create":
                $service = new VaultService($user);
                $vault = new Vault;
                $service->create($vault, $data);
                break;
            case "easy_create":
                $service = new EasyService($user);
                $easy = new Easy;
                $service->create($easy, $data);
                break;
            case "easy_deposit":
                $service = new EasyService($user);
                $easy = Easy::find(data_get($metadata, "easy"));
                $service->deposit($easy, $data);
                break;
            case "zero_payment":
                $service = new ZeroService($user);
                $zero = Zero::find(data_get($metadata, "zero"));
                $service->payment($zero, $data);
                break;
            case "rnpl_create":
                $service = new RNPLService($user);
                $rnpl = new RNPL;
                $service->create($data);
                break;
            case "rnpl_payment":
                $service = new RNPLService($user);
                $rnpl = RNPL::find(data_get($metadata, "rnpl"));
                $service->payment($rnpl, $data);
                break;
            case "qualification_create":
                $service = new QualificationService($user);
                $service->create($data);
                break;
        };
    }
}