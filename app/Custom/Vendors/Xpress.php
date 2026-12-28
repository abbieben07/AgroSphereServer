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
use Exception;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;

class Xpress extends Vendor implements WalletInterface
{
    public static function setup(?Closure $middleware = null): Http|PendingRequest
    {
        $request = Http::baseUrl("https://payment.xpress-wallet.com/api/v1")
            ->withUserAgent("stacs")
            ->withToken(config("xpress.key.secret"))
            ->asJson()
            ->acceptJson();

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }

    public static function createWallet(User $user): array
    {
        return self::checkCustomer($user) ?? self::createCustomer($user);
    }

    public static function createCustomer(User $user): array
    {
        $payload = [
            "bvn"         => $user->bvn,
            "firstName"   => $user->firstname,
            "lastName"    => $user->lastname,
            "dateOfBirth" => $user->birthday_at->format("Y-m-d"),
            "phoneNumber" => Str::replace("+", "", $user->phone->formatE164()),
            "email"       => $user->email,
            "address"     => $user->address->full_address,
            "metadata"    => [
                "webhook" => route("transaction.webhook.xpress")
            ]
        ];

        $response = self::post("/wallet", $payload);

        $response->throwIf(fn (Response $response) => !$response->json("status"));

        return [
            "cid" => $response->json("customer.id"),
            "aid" => $response->json("wallet.id"),
            "vid" => "N/A"
        ];
    }

    public static function updateCustomer(Wallet $wallet): array
    {
        $payload = [
            "firstName"   => $wallet->user->firstname,
            "lastName"    => $wallet->user->lastname,
            "dateOfBirth" => $wallet->user->birthday_at->format("Y-m-d"),
            "phoneNumber" => $wallet->user->phone->formatE164(),
            "email"       => $wallet->user->email,
            "address"     => $wallet->user->address->full_address,
            "metadata"    => [
                "webhook" => route("transaction.webhook.xpress")
            ]
        ];

        $response = self::put("/customer/{$wallet->cid}", $payload);

        $response->throwIf(fn (Response $response) => !$response->json("status"));

        return $response->json();
    }

    public static function checkCustomer(User $user): ?array
    {
        $response = self::get("/customer", [ "page" => 1 ]);

        $response->throwIf(fn (Response $response) => !$response->json("status"));

        $customers = $response->json("customers", []);

        foreach ($customers as $customer) {
            if (data_get($customer, "bvn") === $user->bvn) {
                return [
                    "cid" => data_get($customer, "id"),
                    "aid" => data_get($customer, "walletId"),
                    "vid" => "N/A"
                ];
            }

            if (data_get($customer, "email") === $user->email) {
                return [
                    "cid" => data_get($customer, "id"),
                    "aid" => data_get($customer, "walletId"),
                    "vid" => "N/A"
                ];
            }

            if ($user->phone->equals(data_get($customer, "phoneNumber"), "NG")) {
                return [
                    "cid" => data_get($customer, "id"),
                    "aid" => data_get($customer, "walletId"),
                    "vid" => "N/A"
                ];
            }
        }

        return null;
    }

    public static function getWallets(): array
    {
        $response = self::get("/wallet");

        $response->throwIf(fn (Response $response) => !$response->json("status"));

        return $response->json("wallets");
    }

    public static function getWallet(Wallet $wallet): array
    {
        $response = self::get("/wallet/customer", [ "customerId" => $wallet->cid ]);

        $response->throwIf(fn (Response $response) => !$response->json("status"));

        return $response->json("wallet");
    }

    public static function getAccount(Wallet $wallet): Fluent
    {
        $data = self::getWallet($wallet);

        return new Fluent([
            "name"   => data_get($data, "accountName"),
            "number" => data_get($data, "accountNumber"),
            "bank"   => data_get($data, "bankName")
        ]);
    }

    public static function getBalance(Wallet $wallet): Money
    {
        return self::getMoney(data_get(self::getWallet($wallet), "availableBalance"));
    }

    public static function credit(Wallet $wallet, Money $money, string $narration): array
    {
        $payload = [
            "amount"     => $money->getAmount() / 100,
            "reference"  => Payment::reference(),
            "customerId" => $wallet->cid,
            "metadata"   => [
                "webhook" => route("transaction.webhook.xpress")
            ]
        ];

        $response = self::post("/wallet/credit", $payload);

        $response->throwIf(fn (Response $response) => !$response->json("status"));

        $wallet->resetWalletBalance();

        return [
            "amount"    => self::getMoney($response->json("data.amount")),
            "reference" => $response->json("data.reference"),
            "pid"       => $response->json("data.reference"),
            "status"    => Status::SUCCESSFUL,
            "platform"  => Platform::XPRESS
        ];
    }

    public static function debit(Wallet $wallet, Money $money, string $narration): array
    {
        $payload = [
            "amount"     => $money->getAmount() / 100,
            "reference"  => Payment::reference(),
            "customerId" => $wallet->cid,
            "metadata"   => [
                "webhook" => route("transaction.webhook.xpress")
            ]
        ];

        $response = self::post("wallet/debit", $payload);

        $response->throwIf(fn (Response $response) => !$response->json("status"));

        $wallet->resetWalletBalance();

        return [
            "amount"    => self::getMoney($response->json("data.amount")),
            "reference" => $response->json("data.reference"),
            "pid"       => $response->json("data.reference"),
            "status"    => Status::SUCCESSFUL,
            "platform"  => Platform::XPRESS
        ];
    }

    public static function fakeCredit(Wallet $wallet, Money $money): array
    {
        $payload = [
            "amount"     => $money->getAmount() / 100,
            "reference"  => Payment::reference(),
            "customerId" => $wallet->cid,
            "metadata"   => [
                "webhook" => route("transaction.webhook.xpress")
            ]
        ];

        $response = self::post("/wallet/credit", $payload);

        $response->throwIf(fn (Response $response) => !$response->json("status"));

        $wallet->resetWalletBalance();

        return [
            "amount"    => self::getMoney($response->json("data.amount")),
            "reference" => $response->json("data.reference"),
            "pid"       => $response->json("data.reference"),
            "status"    => Status::SUCCESSFUL,
            "platform"  => Platform::XPRESS
        ];
    }

    public static function withdraw(Wallet $wallet, Account $account, Money $money, string $narration): array
    {
        $payload = [
            "amount"        => $money->getAmount() / 100,
            "sortCode"      => $account->nip,
            "narration"     => $narration,
            "accountNumber" => $account->number,
            "accountName"   => $account->name,
            "customerId"    => $wallet->cid,
            "metadata"      => [
                "webhook" => route("transaction.webhook.xpress")
            ]
        ];

        $response = self::post("/transfer/bank/customer", $payload);

        $response->throwIf(fn (Response $response) => !$response->json("status"));

        $wallet->resetWalletBalance();

        return $response->json();
    }

    public static function getTransaction(string $reference): array
    {
        $response = self::get("/merchant/transaction/{$reference}");

        $response->throwIf(fn (Response $response) => !$response->json("status"));

        return [
            "status"    => $response->json("transaction.status"),
            "amount"    => self::getMoney($response->json("transaction.amount")),
            "narration" => $response->json("transaction.description"),
            "reference" => $response->json("transaction.reference"),
            "pid"       => $response->json("transaction.reference"),
            "platform"  => Platform::XPRESS,
            "type"      => Type::from(strtolower($response->json("transaction.type"))),
        ];
    }

    public static function getTransactions(Wallet $wallet, int $page, int $size): Collection
    {
        $response = self::get("/transaction/customer", [ "page" => $page, "perPage" => $size, "customerId" => $wallet->cid ]);

        $response->throwIf(fn (Response $response) => !$response->json("status"));

        return $response->collect();
    }

    public static function parseTransactions(Wallet $wallet, int $page, int $size): Collection
    {
        $page++;
        $result = self::getTransactions($wallet, $page, $size);

        return collect([
            "transactions" => collect(data_get($result, "transactions"))->map(fn ($data) => ([
                "date"       => Carbon::parse(data_get($data, "createdAt"))->addHour(),
                "message"    => data_get($data, "description"),
                "type"       => self::getType(data_get($data, "type")),
                "amount"     => self::getMoney(data_get($data, "amount")),
                "processing" => false,
            ])),
            "pagination"   => data_get($result, "metadata")
        ]);
    }


    public static function webhook(string $event, array $data)
    {
        switch ($event) {
            case "customer_wallet_credited":
            case "customer_wallet_debited":
                $action = match ($event) {
                    "customer_wallet_credited" => Type::CREDIT,
                    "customer_wallet_debited"  => Type::DEBIT
                };
                self::webhookTransfer($action, $data);
                self::webhookTransaction($data);
                break;
            case "customer_bank_transfer":
                self::webhookWithdrawal($data);
                break;
            case "bank_transfer":
                self::webhookIncoming($data);
                break;
        }
    }


    public static function webhookTransaction($data)
    {
        $payload = self::getTransaction(data_get($data, "reference"));
        /** @var Transaction $transaction */
        $transaction = Transaction::reference($payload)->first();
        if ($transaction) {
            if ($transaction->amount->equals($payload["amount"])) {
                if (Str::similarAny($payload["status"], [ "success" ])) {
                    $transaction->verify(Status::SUCCESSFUL);
                } elseif (Str::similar($payload["status"], "failed")) {
                    $transaction->verify(Status::FAILED);
                } else {
                    abort(200, "Xpress Payment: Status Unknown [{$payload["status"]}]");
                }
            } else {
                abort(200, "Xpress Payment: Amount Mismatch [{$payload["amount"]} != {$transaction->amount}]");
            }
        } else {
            TransactionService::setFutureTransaction($payload);
        }
    }

    public static function webhookTransfer(Type $action, array $data)
    {
        $wallet = Wallet::where("cid", data_get($data, "customer_id"))->firstOrFail();
        $wallet->resetWalletBalance();
        TransferEvent::dispatch($wallet, self::getMoney(data_get($data, "amount")), $action);
    }

    public static function webhookWithdrawal($data)
    {
        $wallet = Wallet::where("cid", data_get($data, "customerId"))->firstOrFail();
        $wallet->resetWalletBalance();
        TransferEvent::dispatch($wallet, self::getMoney(data_get($data, "amount")), Type::DEBIT);
    }

    public static function webhookIncoming($data)
    {
        $wallet = Wallet::where("cid", data_get($data, "metadata.walletId"))->firstOrFail();
        $wallet->resetWalletBalance();
        TransferEvent::dispatch($wallet, self::getMoney(data_get($data, "amount")), Type::CREDIT);
    }

    public static function getType(string $type): Type
    {
        return match ($type) {
            "CREDIT" => Type::CREDIT,
            "DEBIT"  => Type::DEBIT,
            default  => throw (new Exception("Anchor Payment: Transaction Type Unknown [{$type}]")),
        };
    }

    public static function getMoney(int|float|string|Money $amount, string $currency = "NGN"): Money
    {
        if ($amount instanceof Money) {
            return $amount;
        } else {
            return money_parse($amount * 100, $currency);
        }
    }
}