<?php

namespace App\Custom\Vendors;

use App\Custom\Payments\Payment;
use App\Custom\Vendor;
use App\Enums\Transaction\Platform;
use App\Enums\Transaction\Status;
use App\Enums\Transaction\Type;
use App\Events\Wallet\TransferEvent;
use App\Interfaces\WalletInterface;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\TransactionService;
use Cknow\Money\Money;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;

class NaijaPay extends Vendor implements WalletInterface
{
    public static string $bank_code = "090629";
    public static function setup(?Closure $middleware): Http|PendingRequest
    {
        $request = Http::acceptJson()
            ->withHeader("api-key", config("naijapay.key.api"))
            ->withHeader("secret", config("naijapay.key.secret"))
            ->asJson()
            ->baseUrl(config("naijapay.url"))
            ->timeout(60);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }

    /**
     * @inheritDoc
     */
    public static function createWallet(User $user): array
    {

        $payload = [
            "accountName"       => $user->fullname,
            "autoPayoutEnabled" => false,
            "requestReference"  => self::reference()
        ];

        $response = self::post("/virtual-accounts/permanent", $payload);

        $response->throwIf(fn (Response $response) => !$response->created() or !$response->json("statusCode") == "00");

        return [
            "aid"    => $response->json("data.accountNumber"),
            "vid"    => $response->json("data.id"),
            "name"   => $response->json("data.accountName"),
            "number" => $response->json("data.accountNumber"),
        ];
    }

    public static function createVirtualAccount(User $user)
    {
        $payload = [
            "accountName"       => $user->fullname,
            "autoPayoutEnabled" => false,
            "requestReference"  => self::reference()
        ];

        $response = self::post("/virtual-accounts/permanent", $payload);

        $response->throwIf(fn (Response $response) => !$response->created() or !$response->json("statusCode") == "00");

        return [
            "vid"    => $response->json("data.id"),
            "name"   => $response->json("data.accountName"),
            "number" => $response->json("data.accountNumber"),
        ];
    }

    public static function getVirtualAccount(User $user)
    {
        $response = self::post("/virtual-accounts/permanent");

        $response->throwIf(fn (Response $response) => !$response->created() or !$response->json("statusCode") == "00");

    }

    /**
     * @inheritDoc
     */
    public static function credit(Wallet $wallet, Money $money, string $narration): array
    {
        $enquiry = self::enquiry($wallet->number);
        $stacs   = self::enquiry(config("naijapay.accounts.main"));

        $payload = [
            "paymentReference"       => Payment::reference(),
            "senderAccountNumber"    => $stacs["number"],
            "senderAccountName"      => $stacs["name"],
            "recipientAccountNumber" => $enquiry["number"],
            "recipientAccountName"   => $enquiry["name"],
            "recipientBankCode"      => $enquiry["code"],
            "nameEnquiryReference"   => $enquiry["reference"],
            "amount"                 => $money->getAmount(),
            "narration"              => $narration,
        ];

        $response = self::post("/transfers/virtual-account", $payload);
        $response->throwIf(fn (Response $response) => !$response->ok() or !$response->json("statusCode") == "00");

        $wallet->resetWalletBalance();

        return [
            "platform"  => Platform::NAIJAPAY,
            "pid"       => $response->json("data.id"),
            "reference" => data_get($payload, "reference"),
            "amount"    => $money
        ];
    }

    /**
     * @inheritDoc
     */
    public static function debit(Wallet $wallet, Money $money, string $narration): array
    {
        $enquiry = self::enquiry(config("naijapay.accounts.main"));

        $payload = [
            "paymentReference"       => Payment::reference(),
            "senderAccountNumber"    => $wallet->number,
            "senderAccountName"      => $wallet->name,
            "recipientAccountNumber" => $enquiry["number"],
            "recipientAccountName"   => $enquiry["name"],
            "recipientBankCode"      => $enquiry["code"],
            "nameEnquiryReference"   => $enquiry["reference"],
            "amount"                 => $money->getAmount(),
            "narration"              => $narration,
        ];

        $response = self::post("/transfers/virtual-account", $payload);
        $response->throwIf(fn (Response $response) => !$response->ok() or !$response->json("statusCode") == "00");

        //$data = self::getTransfer($response->json("data.id"));
        $wallet->resetWalletBalance();

        return [
            "platform"  => Platform::NAIJAPAY,
            "pid"       => $response->json("data.id"),
            "reference" => data_get($payload, "paymentReference"),
            "amount"    => $money,
            "status"    => self::getStatus($response->json("status"))
        ];
    }

    public static function payout(Account $account, Money $money, string $narration): array
    {
        $enquiry = self::enquiry($account->number, $account->nip ?? $account->code);
        $stacs   = self::enquiry(config("naijapay.accounts.main"));

        $payload = [
            "paymentReference"       => Payment::reference(),
            "senderAccountNumber"    => $stacs["number"],
            "senderAccountName"      => $stacs["name"],
            "recipientAccountNumber" => $enquiry["number"],
            "recipientAccountName"   => $enquiry["name"],
            "recipientBankCode"      => $enquiry["code"],
            "nameEnquiryReference"   => $enquiry["reference"],
            "amount"                 => $money->getAmount(),
            "narration"              => $narration,
        ];

        $response = self::post("/transfers/virtual-account", $payload);
        $response->throwIf(fn (Response $response) => !$response->ok() or !$response->json("statusCode") == "00");



        return [
            "platform"  => Platform::NAIJAPAY,
            "pid"       => $response->json("data.id"),
            "reference" => data_get($payload, "reference"),
            "amount"    => $money
        ];
    }

    public static function enquiry(string $number, ?string $code = "090629"): array
    {
        return cache()->remember("naijapay:enquiry:{$number}:{$code}", now()->addDay(), fn () => self::getEnquiry($number, $code));
    }

    public static function getEnquiry(string $number, string $code): array
    {
        $payload = [
            "bankCode"      => $code,
            "accountNumber" => $number
        ];

        $response = self::post("/transfers/name-enquiry", $payload);

        $response->throwIf(fn (Response $response) => !$response->ok() or !$response->json("statusCode") == "00");

        return [
            "reference" => $response->json("data.nameEnquiryReference"),
            "name"      => $response->json("data.accountName"),
            "number"    => $number,
            "code"      => $code
        ];
    }

    /**
     * @inheritDoc
     */
    public static function getAccount(Wallet $wallet): Fluent
    {
        $response = self::get("/virtual-accounts/permanent/{$wallet->aid}");

        $response->throwIf(fn (Response $response) => !$response->ok() or !$response->json("statusCode") == "00");

        return new Fluent([
            "name"    => $response->json("data.accountName"),
            "number"  => $response->json("data.accountNumber"),
            "bank"    => "9JAPAY",
            "balance" => self::getMoney($response->json("data.accountBalance"))
        ]);
    }

    /**
     * @inheritDoc
     */
    public static function getBalance(Wallet $wallet): Money
    {
        return money_parse(self::getAccount($wallet)->balance);
    }

    /**
     * @inheritDoc
     */
    public static function withdraw(Wallet $wallet, Account $account, Money $money, string $narration): array
    {

        $enquiry = self::enquiry($account->number, $account->nip ?? $account->code);
        $stacs   = self::enquiry(config("naijapay.accounts.main"));

        $payload = [
            "paymentReference"       => Payment::reference(),
            "senderAccountNumber"    => $wallet->number,
            "senderAccountName"      => $wallet->name,
            "recipientAccountNumber" => $enquiry["number"],
            "recipientAccountName"   => $enquiry["name"],
            "recipientBankCode"      => $enquiry["code"],
            "nameEnquiryReference"   => $enquiry["reference"],
            "amount"                 => $money->getAmount(),
            "narration"              => $narration,
        ];

        $response = self::post("/transfers/virtual-account", $payload);
        $response->throwIf(fn (Response $response) => !$response->ok() or !$response->json("statusCode") == "00");

        $wallet->resetWalletBalance();

        return [
            "platform"  => Platform::NAIJAPAY,
            "pid"       => $response->json("data.id"),
            "reference" => data_get($payload, "reference"),
            "amount"    => $money
        ];
    }


    public static function getTransaction(string $id)
    {
        $response = self::get("/transactions/{$id}");
        $response->throwIf(fn (Response $response) => !$response->ok() or !$response->json("statusCode") == "00");

        return [
            "pid"       => $response->json("data.id"),
            "reference" => $response->json("data.paymentReference"),
            "status"    => $response->json("data.status"),
            "platform"  => Platform::NAIJAPAY,
            "amount"    => self::getMoney($response->json("data.amount"))
        ];

    }

    public static function getTransactions(Wallet $wallet, int $page, int $size): array
    {
        $response = self::get("/transactions", [ "page-number" => $page + 1, "page-size" => $size, "account-number" => $wallet->number ]);

        $response->throwIf(fn (Response $response) => !$response->ok() or !$response->json("statusCode") == "00");

        return $response->json("data");
    }

    public static function parseTransactions(Wallet $wallet, int $page, int $size): Collection
    {
        $result = self::getTransactions($wallet, $page, $size);
        return collect([
            "transactions" => collect($result)->map(fn ($data) => ([
                "date"       => Carbon::parse(data_get($data, "transactionDate")),
                "message"    => data_get($data, "narration"),
                "type"       => self::getType(data_get($data, "transactionType")),
                "amount"     => self::getMoney(data_get($data, "amount")),
                "processing" => false
            ])),
            "pagination"   => data_get($result, "meta.pagination")
        ]);
    }


    public static function getTransfer(string $reference)
    {
        $response = self::get("/transfers/tsq/{$reference}");
        $response->throwIf(fn (Response $response) => !$response->ok() or !$response->json("statusCode") == "00");

        return [
            "pid"       => $response->json("data.id"),
            "reference" => $response->json("data.paymentReference"),
            "status"    => $response->json("data.status"),
            "platform"  => Platform::NAIJAPAY,
            "amount"    => self::getMoney($response->json("data.amount"))
        ];
    }

    public static function fakeDeposit(Wallet $wallet, Money $money): ?array
    {
        $payload = [
            "amount"                 => $money->getAmount(),
            "recipientAccountNumber" => $wallet->number,
            "authKey"                => config("naijapay.key.auth")
        ];

        $response = self::post("/transactions/simulate-deposit", $payload);

        $response->throwIf(fn (Response $response) => !$response->ok() or !$response->json("statusCode") == "00");

        return $response->json("data");
    }

    public static function getType(string $value)
    {
        return Type::from(str($value)->lower());
    }

    public static function getStatus(string $value)
    {
        return match (Str::lower($value)) {
            "success", "successful" => Status::SUCCESSFUL,
            "failed"                => Status::FAILED,
            "processing"            => Status::PENDING,
            default                 => abort(400, "NaijaPayx Payment: Event Status unknown [{$value}]")
        };
    }


    public static function webhook(string $type, array $data)
    {
        switch ($type) {
            case "transfer_response":
                self::webhookTransfer($data);
                break;
            case "new_transaction":
                self::webhookTransaction($data);
                break;
            default:
                abort(200, "Anchor Payment: Event Type Unknown [{$type}]");
        }
    }

    private static function webhookTransfer(array $data)
    {
        $payload = self::getTransfer(data_get($data, "requestReference"));
        /** @var Transaction $transaction */
        $transaction = Transaction::reference($payload)->first();
        if ($transaction) {
            if ($transaction->amount->equals($payload["amount"])) {
                if (Str::similarAny($payload["status"], [ "successful", "completed", "success" ])) {
                    $transaction->verify(Status::SUCCESSFUL);
                } elseif (Str::similar($payload["status"], "failed")) {
                    $transaction->verify(Status::FAILED);
                } else {
                    abort(200, "NaijaPay Payment: Status Unknown [{$payload['status']}]");
                }
            } else {
                abort(200, "NaijaPay Payment: Amount Mismatch [{$payload["amount"]} != {$transaction->amount}]");
            }
        } else {
            TransactionService::setFutureTransaction($payload);
        }
    }

    private static function webhookTransaction(array $data)
    {
        $wallet = Wallet::where("aid", data_get($data, "accountNumber"))->first();

        if (!$wallet) {
            return;
        }

        $wallet->resetWalletBalance();

        $type = match (data_get($data, "transactionType")) {
            "Credit" => Type::CREDIT,
            "Debit"  => Type::DEBIT,
            default  => abort(200, "NaijaPay Payment: Transaction Type Unknown [{$data['transactionType']}]")
        };

        TransferEvent::dispatch($wallet, money_parse(data_get($data, "amount")), $type);
    }

    private static function reference()
    {
        return str()->randomString(20);
    }
}
