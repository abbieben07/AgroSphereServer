<?php

namespace App\Custom\Vendors;

use App\Custom\Payments\Payment;
use App\Custom\Vendor;
use App\Enums\Transaction\Narration;
use App\Enums\Transaction\Platform;
use App\Enums\Transaction\Status;
use App\Enums\Transaction\Type;
use App\Enums\User\GID;
use App\Events\Wallet\TransferEvent;
use App\Interfaces\BankInterface;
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

class Anchor extends Vendor implements WalletInterface, BankInterface
{
    public static function setup(?Closure $middleware): Http|PendingRequest
    {
        $request = Http::acceptJson()
            ->withHeader("X-Anchor-Key", config("anchor.key"))
            ->asJson()
            ->baseUrl(config("anchor.url") . "/api/v1")
            ->timeout(60);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }

    public static function createCustomer(User $user): array
    {
        $payload = [
            "data" => [
                "type"       => "IndividualCustomer",
                "attributes" => [
                    "fullName"             => [
                        "firstName" => $user->firstname,
                        "lastName"  => $user->lastname,
                    ],
                    "email"                => $user->email,
                    "phoneNumber"          => $user->phone->formatForMobileDialingInCountry("NG"),
                    "address"              => [
                        "addressLine_1" => $user->address->street,
                        "city"          => $user->address->city,
                        "state"         => strtoupper($user->address->state),
                        "postalCode"    => "1000032",
                        "country"       => "NG",
                    ],
                    "identificationLevel2" => [
                        "dateOfBirth" => $user->birthday_at->format("Y-m-d"),
                        "gender"      => $user->gender->label(),
                        "bvn"         => $user->bvn,
                    ],
                ],
            ],
        ];

        $response = self::post("/customers", $payload);
        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }

    public static function searchCustomer(string $search)
    {
        $query = [
            "searchValue"  => $search,
            "customerType" => "IndividualCustomer",
            "include"      => "subAccount,virtualNuban",
        ];

        $response = self::get("/customers/search", $query);

        $response->throwIf(fn (Response $response) => !$response->ok() and !$response->notFound());

        return $response->json("data", []);
    }


    public static function updateCustomer(User $user, string $cid): array
    {
        //$data = self::getCustomer($cid);

        $payload = [
            "data" => [
                "type"       => "IndividualCustomer",
                "attributes" => [
                    "fullName"             => [
                        "firstName" => $user->firstname,
                        "lastName"  => $user->lastname,
                    ],
                    "email"                => $user->email,
                    "phoneNumber"          => $user->phone->formatForMobileDialingInCountry("NG"),
                    "address"              => [
                        "addressLine_1" => $user->address->street,
                        "city"          => $user->address->city,
                        "state"         => strtoupper($user->address->state),
                        "postalCode"    => "1000032",
                        "country"       => "NG",
                    ],
                    "identificationLevel2" => [
                        "dateOfBirth" => $user->birthday_at->format("Y-m-d"),
                        "gender"      => $user->gender->label(),
                        "bvn"         => $user->bvn,
                    ],
                ],
            ],
        ];

        $response = self::put("/customers/update/{$cid}", $payload);
        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }
    public static function getCustomer(string $cid)
    {
        $response = self::get("/customers/{$cid}", [ "include" => "subAccounts,virtualNubans" ]);

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }

    public static function deleteCustomer(string $id)
    {
        $response = self::delete("/customers/{$id}");

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }

    public static function checkCustomer(User $user): ?array
    {
        $customer_data = self::searchCustomer($user->email);
        if ($customer_data) {
            return $customer_data[0];
        }
        $customer_data = self::searchCustomer($user->phone);
        if ($customer_data) {
            return $customer_data[0];
        }
        $customer_data = self::searchCustomer($user->bvn);
        if ($customer_data) {
            return $customer_data[0];
        }
        return null;
    }

    public static function cleanCustomer(User $user)
    {
        $customer_data = self::searchCustomer($user->email);
        foreach ($customer_data as $data) {
            self::deleteCustomer($data["id"]);
        }

        $customer_data = self::searchCustomer($user->phone->formatForMobileDialingInCountry("NG"));
        foreach ($customer_data as $data) {
            self::deleteCustomer($data["id"]);
        }

        $customer_data = self::searchCustomer($user->bvn);
        foreach ($customer_data as $data) {
            self::deleteCustomer($data["id"]);
        }

        $virtual_nuban_data = self::getVirtualNubans();
        foreach ($virtual_nuban_data as $data) {
            $fullname = "{$user->lastname} {$user->firstname}";
            if (data_get($data, "attributes.accountName") === $fullname and data_get($data, "attributes.status") === "ACTIVE") {
                self::deleteVirtualNuban($data["id"]);
                self::deleteAccount(data_get($data, "relationships.subAccount.data.id"));
            }
        }
    }

    public static function createAccount(User $user, string $customerId): array
    {
        $payload = [
            "data" => [
                "type"          => "SubAccount",
                "relationships" => [
                    "customer"      => [
                        "data" => [
                            "type" => "individualCustomer",
                            "id"   => $customerId,
                        ],
                    ],
                    "parentAccount" => [
                        "data" => [
                            "type" => "depositAccount",
                            "id"   => config("anchor.account.fbo"),
                        ],
                    ],
                ],
            ],
        ];

        $response = self::post("/sub-accounts", $payload);

        $response->throwIf(fn (Response $response) => !$response->ok() and !$response->created());

        return $response->json("data");
        ;
    }

    public static function checkAccount(string $cid): ?array
    {
        $results = self::getAccounts([ "customerId" => $cid ]);

        foreach ($results as $result) {
            if (data_get($result, "relationships.customer.data.id") === $cid) {
                return $result;
            }
        }

        return null;
    }

    public static function deleteAccount(string $aid)
    {
        $response = self::delete("/sub-accounts/{$aid}");

        return $response->json();
    }

    public static function getAccounts($data = [])
    {
        $response = self::get("/sub-accounts", [ "include" => "virtualNubans", "type" => "REGULAR", "size" => 100, ...$data ]);

        $response->throwIf(fn (Response $response) => !$response->ok());

        $data = $response->json("data");

        return $data;
    }

    public static function createCounterParty(Account $account): array
    {
        $payload = [
            "data" => [
                "type"       => "CounterParty",
                "attributes" => [
                    "accountName"   => $account->user?->fullname ?? $account->name,
                    "accountNumber" => $account->number,
                    "bankCode"      => $account->nip ?? $account->code,
                    "verifyName"    => true,
                ],
            ],
        ];

        $response = self::post("/counterparties", $payload);

        $response->throwIf(fn (Response $response) => !$response->created());

        $data = $response->json("data");

        return $data;
    }

    public static function updateCounterParty($cpid): array
    {
        $payload = [
            "data" => [
                "type"       => "Counterparty",
                "attributes" => [
                    "verifyName" => true,
                ],
            ],
        ];

        $response = self::patch("/counterparties/$cpid", $payload);

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }

    public static function getCounterParties($data = [])
    {
        $response = self::get("/counterparties", [ "size" => 100, ...$data ]);

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }

    public static function createNuban(User $user, string $aid): array
    {
        $payload = [
            "data" => [
                "type"          => "VirtualNuban",
                "attributes"    => [
                    "provider"             => app()->environment([ "production", "staging" ]) ? "ninepsb" : "providus",
                    "virtualAccountDetail" => [
                        "name"      => $user->fullname,
                        "bvn"       => $user->bvn,
                        "permanent" => true,
                        "email"     => $user->email,
                        "reference" => Str::random(12)
                    ],
                ],
                "relationships" => [
                    "settlementAccount" => [
                        "data" => [
                            "type" => "SubAccount",
                            "id"   => $aid,
                        ],
                    ],
                ],
            ],
        ];

        $response = self::post("/virtual-nubans", $payload);

        $response->throwIf(fn (Response $response) => !$response->created());

        return $response->json("data");
    }

    public static function checkNuban($aid): ?array
    {
        $results = self::getVirtualNubans([ "subAccountId" => $aid ]);
        foreach ($results as $result) {
            if (data_get($result, "relationships.subAccount.data.id") === $aid) {
                return $result;
            }
        }

        return null;
    }

    public static function updateNuban(User $user, string $aid, string $vid): array
    {
        $payload = [
            "data" => [
                "type"          => "VirtualNuban",
                "attributes"    => [
                    "provider"             => app()->environment([ "production", "staging" ]) ? "ninepsb" : "providus",
                    "virtualAccountDetail" => [
                        "name"      => $user->fullname,
                        "bvn"       => $user->bvn,
                        "permanent" => true,
                        "email"     => $user->email,
                        "reference" => Str::random(12)
                    ],
                ],
                "relationships" => [
                    "settlementAccount" => [
                        "data" => [
                            "type" => "SubAccount",
                            "id"   => $aid,
                        ],
                    ],
                ],
            ],
        ];

        $response = self::patch("/virtual-nubans/{$vid}", $payload);

        $response->throwIf(fn (Response $response) => !$response->created());

        return $response->json("data");
    }

    public static function getVirtualNubans($data = [])
    {
        $response = self::get("/virtual-nubans", [ "include" => "subAccount,customer", "status" => "ACTIVE", "size" => 1000, ...$data ]);

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }


    public static function getVirtualNuban(Wallet $wallet)
    {
        $response = self::get("/virtual-nubans/{$wallet->vid}");

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }

    public static function deleteVirtualNuban(string $vid)
    {
        $response = self::delete("/virtual-nubans/close-account/{$vid}");

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }

    public static function getTransactions(Wallet $wallet, int $page, int $size): Collection
    {
        $query = [
            //"transactionFilter" => [
            "subAccountId" => $wallet->aid,
            //"parentAccountId" => config("anchor.account.subaccount"),
            "startDate"    => $wallet->created_at->format("Y-m-d"),
            "toDate"       => now()->format("Y-m-d"),
            //],
            "page"         => $page,
            "size"         => $size,
        ];

        $response = self::get("/sub-accounts/transactions", $query);

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->collect();
    }

    public static function parseTransactions(Wallet $wallet, int $page, int $size): Collection
    {
        $result = self::getTransactions($wallet, $page, $size);
        return collect([
            "transactions" => collect(data_get($result, "data"))->map(fn ($data) => ([
                "date"       => Carbon::parse(data_get($data, "attributes.transactionDate"))->addHour(),
                "message"    => data_get($data, "attributes.summary"),
                "type"       => self::getType(data_get($data, "attributes.direction")),
                "amount"     => self::getMoney(data_get($data, "attributes.amount")),
                "processing" => false
            ])),
            "pagination"   => data_get($result, "meta.pagination")
        ]);
    }

    public static function getTransaction(string $id)
    {

        $response = self::get("/transactions/{$id}");

        $response->throwIf(fn (Response $response) => !$response->ok());

        return [
            "currency"  => $response->json("attributes.currency"),
            "amount"    => $response->json("attributes.amount"),
            "pid"       => $id,
            "status"    => $response->json("attributes.status"),
            "reference" => $response->json("attributes.reference"),
            "metadata"  => $response->json("attributes.metadata"),
            "platform"  => Platform::ANCHOR,
        ];
    }

    public static function withdraw(Wallet $wallet, Account $account, Money $money, string $message): array
    {

        $payload = [
            "data" => [
                "type"          => "NIPTransfer",
                "attributes"    => [
                    "amount"    => $money->getAmount(),
                    "currency"  => $money->getCurrency()->getCode(),
                    "reason"    => self::getPrefix() . $message,
                    "reference" => strtolower(Payment::reference(TYPE::CREDIT)),
                ],

                "relationships" => [
                    "account"      => [
                        "data" => [
                            "type" => "SubAccount",
                            "id"   => $wallet->aid,
                        ],
                    ],
                    "counterParty" => [
                        "data" => [
                            "type" => "CounterParty",
                            "id"   => $account->cpid(),
                        ],
                    ],
                ],
            ],
        ];

        $response = self::post("/transfers", $payload);

        $response->throwIf(fn (Response $response) => !$response->created());

        $wallet->resetWalletBalance();

        return $response->json("data");
    }

    public static function payout(Account $account, Money $money, string $message): array
    {
        $payload = [
            "data" => [
                "type"          => "NIPTransfer",
                "attributes"    => [
                    "amount"    => $money->getAmount(),
                    "currency"  => $money->getCurrency()->getCode(),
                    "reason"    => self::getPrefix() . $message,
                    "reference" => strtolower(Payment::reference(TYPE::CREDIT)),
                ],
                "relationships" => [
                    "account"      => [
                        "data" => [
                            "type" => "SubAccount",
                            "id"   => self::getSubAccount($message),
                        ],
                    ],
                    "counterParty" => [
                        "data" => [
                            "type" => "CounterParty",
                            "id"   => $account->cpid(),
                        ],
                    ],
                ],
            ],
        ];

        $response = self::post("/transfers", $payload);

        $response->throwIf(fn (Response $response) => !$response->created());


        $data = $response->json("data");

        return [
            "amount"    => self::getMoney(data_get($data, "attributes.amount"), data_get($data, "attributes.currency")),
            "pid"       => data_get($data, "id"),
            "status"    => data_get($data, "attributes.status"),
            "reference" => data_get($data, "attributes.reference"),
            "metadata"  => data_get($data, "attributes.metadata"),
            "platform"  => Platform::ANCHOR,
            "narration" => $message
        ];
    }

    public static function getTransfer(string $id)
    {

        $response = self::get("/transfers/verify/{$id}");

        $response->throwIf(fn (Response $response) => !$response->ok());

        $data = $response->json("data");

        return [
            "amount"    => self::getMoney(data_get($data, "attributes.amount"), data_get($data, "attributes.currency")),
            "pid"       => $id,
            "status"    => data_get($data, "attributes.status"),
            "reference" => data_get($data, "attributes.reference"),
            "metadata"  => data_get($data, "attributes.metadata"),
            "platform"  => Platform::ANCHOR,
        ];
    }

    public static function credit(Wallet $wallet, Money $money, string $message): array
    {
        $payload = [
            "data" => [
                "type"          => "BookTransfer",
                "attributes"    => [

                    "amount"    => $money->getAmount(),
                    "currency"  => $money->getCurrency()->getCode(),
                    "reason"    => self::getPrefix() . $message,
                    "reference" => strtolower(Payment::reference(Type::CREDIT)),
                ],

                "relationships" => [
                    "account"            => [
                        "data" => [
                            "type" => "SubAccount",
                            "id"   => self::getSubAccount($message),
                        ],
                    ],
                    "destinationAccount" => [
                        "data" => [
                            "type" => "SubAccount",
                            "id"   => $wallet->aid,
                        ],
                    ],
                ],
            ],
        ];

        $response = self::post("/transfers", $payload);

        $response->throwIf(fn (Response $response) => !$response->created());

        $wallet->resetWalletBalance();

        $data = $response->json("data");

        return [
            "amount"    => self::getMoney(data_get($data, "attributes.amount"), data_get($data, "attributes.currency")),
            "pid"       => data_get($data, "id"),
            "status"    => data_get($data, "attributes.status"),
            "reference" => data_get($data, "attributes.reference"),
            "metadata"  => data_get($data, "attributes.metadata"),
            "platform"  => Platform::ANCHOR,
            "narration" => $message
        ];
    }


    public static function debit(Wallet $wallet, Money $money, string $message): array
    {
        $payload = [
            "data" => [
                "type"          => "BookTransfer",
                "attributes"    => [
                    "amount"    => $money->getAmount(),
                    "currency"  => $money->getCurrency()->getCode(),
                    "reason"    => self::getPrefix() . $message,
                    "reference" => strtolower(Payment::reference()),
                ],
                "relationships" => [
                    "account"            => [
                        "data" => [
                            "type" => "SubAccount",
                            "id"   => $wallet->aid,
                        ],
                    ],
                    "destinationAccount" => [
                        "data" => [
                            "type" => "SubAccount",
                            "id"   => self::getSubAccount($message),
                        ],
                    ],
                ],
            ],
        ];

        $response = self::post("/transfers", $payload);

        $response->throwIf(fn (Response $response) => !$response->created());

        //$response->throwIf(fn (Response $response) => Str::similar($response->json("data.attributes.status"), "FAILED"));

        abort_if(Str::similar($response->json("data.attributes.status"), "FAILED"), 400, "Failed to Transfer, {$response->json("data.attributes.failureReason")}");

        $wallet->resetWalletBalance();

        return [
            "amount"    => self::getMoney($response->json("data.attributes.amount"), $response->json("data.attributes.currency")),
            "pid"       => $response->json("data.id"),
            "status"    => $response->json("data.attributes.status"),
            "reference" => $response->json("data.attributes.reference"),
            "metadata"  => $response->json("data.attributes.metadata"),
            "platform"  => Platform::ANCHOR,
            "narration" => $message
        ];
    }

    public static function getBalance(Wallet $wallet): Money
    {
        $response = self::get("/sub-accounts/balance/{$wallet->aid}");

        $response->throwIf(fn (Response $response) => !$response->ok());

        return self::getMoney($response->json("data.availableBalance", 0));
    }

    public static function getAccount(Wallet $wallet): Fluent
    {
        $data = self::getVirtualNuban($wallet);

        return new Fluent([
            "name"   => data_get($data, "attributes.accountName"),
            "number" => data_get($data, "attributes.accountNumber"),
            "bank"   => data_get($data, "attributes.bank.name")
        ]);
    }

    public static function createWallet(User $user): array
    {
        $customer_data = self::checkCustomer($user) ?? self::createCustomer($user);
        $account_data  = self::checkAccount(data_get($customer_data, "id")) ?? self::createAccount($user, data_get($customer_data, "id"));
        $nuban_data    = self::checkNuban(data_get($account_data, "id")) ?? self::createNuban($user, data_get($account_data, "id"));

        return [
            "cid" => data_get($customer_data, "id"),
            "aid" => data_get($account_data, "id"),
            "vid" => data_get($nuban_data, "id")
        ];
    }

    public static function webhook(array $data)
    {
        $type = data_get($data, "type");
        switch ($type) {
            case "book.transfer.successful":
            case "book.transfer.failed":
                self::webhookTransfer($data);
                break;
            case "nip.transfer.successful":
            case "nip.transfer.reversed":
            case "nip.transfer.failed":
                self::webhookWithdrawal($data);
                break;
            //case "payment.received":
            case "payment.successful":
            case "payment.settled":
                //case "payment.failed":
                self::webhookIncoming($data);
                break;
            default:
                abort(200, "Anchor Payment: Event Type Unknown [{$type}]");
        }
    }

    private static function webhookTransfer(array $data)
    {
        $payload = self::getTransfer(data_get($data, "relationships.transfer.data.id"));
        /** @var Transaction $transaction */
        $transaction = Transaction::reference($payload)->first();
        if ($transaction) {
            if ($transaction->amount->equals($payload["amount"])) {
                if (Str::similarAny($payload["status"], [ "successful", "completed", "success" ])) {
                    $transaction->verify(Status::SUCCESSFUL);
                } elseif (Str::similar($payload["status"], "failed")) {
                    $transaction->verify(Status::FAILED);
                } else {
                    abort(200, "Anchor Payment: Status Unknown [{$payload["status"]}]");
                }
            } else {
                abort(200, "Anchor Payment: Amount Mismatch [{$payload["amount"]} != {$transaction->amount}]");
            }
        } else {
            TransactionService::setFutureTransaction($payload);
        }
    }

    private static function webhookWithdrawal(array $data)
    {
        $wallets  = Wallet::where("aid", data_get($data, "relationships.subAccount.data.id"))->get();
        $transfer = self::getTransfer(data_get($data, "relationships.transfer.data.id"));
        foreach ($wallets as $wallet) {
            $wallet->resetWalletBalance();
            TransferEvent::dispatch($wallet, data_get($transfer, "amount"), Type::DEBIT);
        }
    }

    private static function webhookIncoming(array $data)
    {

        $wallets = Wallet::where("vid", data_get($data, "attributes.payment.virtualNuban.accountId"))->get();
        $amount  = self::getMoney(data_get($data, "attributes.payment.amount"));
        foreach ($wallets as $wallet) {
            $wallet->resetWalletBalance();
            TransferEvent::dispatch($wallet, $amount, Type::CREDIT);
        }
    }

    public static function gidType(GID $gid): string
    {
        return match ($gid) {
            GID::NIN => "NATIONAL_ID",
            GID::DLN => "DRIVERS_LICENSE",
        };
    }

    public static function getMoney(int|float|string|Money $amount, string $currency = "NGN"): Money
    {
        if ($amount instanceof Money) {
            return $amount;
        } else {
            return money_parse($amount, $currency);
        }
    }

    public static function getType(string $type): Type
    {
        return match ($type) {
            "Credit" => Type::CREDIT,
            "Debit"  => Type::DEBIT,
            default  => throw (new Exception("Anchor Payment: Transaction Type Unknown [{$type}]")),
        };
    }

    public static function fakeDeposit(Wallet $wallet, Money $money)
    {
        $payload = [
            "data" => [
                "type"          => "Notification",
                "attributes"    => [
                    "transactionAmount" => $money->getAmount(),
                    "sourceAccount"     => [
                        "accountNumber" => "1234567890",
                        "accountName"   => "fake",
                    ],
                ],
                "relationships" => [
                    "destinationAccount" => [
                        "data" => [
                            "type" => "virtualNuban",
                            "id"   => $wallet->vid,
                        ],
                    ],
                ],
            ],
        ];

        $response = self::post("/transaction-notification", $payload);

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }

    public static function getPrefix(): string
    {
        return app()->environment([ "staging" ]) ? "Test: " : "";
    }


    public static function getBankAccount(Account $account): array
    {
        $response = self::get("/payments/verify-account/{$account->nip}/{$account->number}");

        $response->throwIf(fn (Response $response) => !$response->ok());

        return [
            "name" => $response->json("data.attributes.accountName"),
        ];
    }

    public static function getSubAccount(string $message): string
    {
        return match ($message) {
            Narration::EASY_CREATION->value,
            Narration::EASY_DEPOSIT->value,
            Narration::EASY_DISBURSEMENT->value   => config("anchor.subaccount.easy"),
            Narration::VAULT_CREATION->value,
            Narration::VAULT_DISBURSEMENT->value   => config("anchor.subaccount.vault"),
            Narration::RNPL_EXTENSION->value,
            Narration::RNPL_PAYMENT->value,
            Narration::RNPL_RENEWAL->value   => config("anchor.subaccount.rnpl"),
            Narration::QUALIFICATION_APPLICATION->value   => config("anchor.subaccount.qualification"),
            Narration::RNPL_INSURANCE->value   => config("anchor.subaccount.insurance"),
            default => config("anchor.account.subaccount")
        };
    }
}