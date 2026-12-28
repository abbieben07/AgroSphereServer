<?php

namespace App\Custom\Vendors;

use App\Custom\Vendor;
use App\Enums\Transaction\Platform;
use App\Enums\Transaction\Status;
use App\Models\Account;
use App\Models\Mandate;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use Cknow\Money\Money;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MonoDirectPay extends Vendor
{
    public static function setup(?Closure $middleware) : Http|PendingRequest
    {
        $request = Http::acceptJson()
            ->withHeader("mono-sec-key", config("mono.direct_pay.private_key"))
            ->asJson()
            ->baseUrl("https://api.withmono.com")
            ->timeout(60);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }


    // public static function credit(User $user) : array
    // {
    //     $payload = [
    //         "bvn" => ""//$user->bvn
    //     ];

    //     $response = self::post("/lookup/credit-history/all", $payload);

    //     return $response->json();
    // }

    // public static function nin(string $nin) : array
    // {
    //     $payload = [
    //         "nin" => $nin
    //     ];

    //     $response = self::post("/lookup/nin", $payload);

    //     return $response->json();
    // }


    public static function createCustomer(User $user)
    {
        $payload = [
            "email"     => $user->email,
            "firstName" => $user->firstname,
            "lastName"  => $user->lastname,
            "address"   => $user->address->full_address,
            "phone"     => $user->phone->formatNational(),
            "identity"  => [
                "type"   => "bvn",
                "number" => $user->bvn
            ]
        ];

        $response = self::post("/v2/customers", $payload);

        $response->throwIf(fn (Response $response) => !$response->created());

        return $response->json("data");
    }

    public static function searchCustomer(User $user) : ?array
    {
        $query = [
            "email"    => $user->email,
            "phone"    => $user->phone->formatNational(),
            "identity" => "bvn,{$user->bvn}"
        ];

        $response = self::get("/v2/customers", $query);

        $response->throwIf(fn (Response $response) => !$response->ok());

        $data = $response->json("data", null);

        return empty($data) ? null : $data[ 0 ];
    }


    public static function createMandate(Account $account, Money $amount, Carbon $end, string $message) : ?array
    {
        $payload = [
            "customer"       => $account->user->mdpcid(),
            "type"           => "recurring-debit",
            "method"         => "mandate",
            "mandate_type"   => "emandate",
            "debit_type"     => "variable",
            "amount"         => intval($amount->getAmount()),
            "reference"      => self::mandateReference(),
            "account_number" => $account->number,
            "bank_code"      => $account->code,
            "description"    => $message,
            "start_date"     => now()->format("Y-m-d"),
            "end_date"       => $end->format("Y-m-d"),
        ];


        $response = self::post("/v3/payments/mandates", $payload);

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }



    public static function payment(Mandate $mandate, Money $amount, string $message) : ?array
    {
        $payload = [
            "amount"    => $amount->getAmount(),
            "reference" => Transaction::makeReference(),
            "narration" => $message
        ];

        $response = self::post("/v3/mandates/initiate", $payload);

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }

    public static function getPayment(string $mid, string $reference) : ?array
    {
        $response = self::get("/v3/mandates/{$mid}/debits/{$reference}");
        abort_unless($response->ok(), $response->status(), "Unable to get Transaction");

        return [
            "amount"    => self::getMoney($response->json("amount"), $response->json("currency")),
            "pid"       => $mid,
            "status"    => $response->json("pending"),
            "reference" => $response->json("reference") ?? $response->json("reference_number"),
            //"metadata"  => data_get($data, "attributes.metadata"),
            "platform"  => Platform::MONO,
        ];
    }

    public static function balance(Mandate $mandate, Money $amount) : ?array
    {
        $response = self::get("/mandates/{$mandate->mid}/balance", [ "amount" => $amount->getAmount() ]);

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("data");
    }

    public static function webhook(string $event, array $data)
    {
        switch ($event) {
            case "events.mandates.approved":
            case "events.mandates.rejected":
                self::mandateApproval($data);
                break;
            case "events.mandates.debit.success":
            case "events.mandates.debit.failed":
                self::webhookPayment($data);
                break;
        }
    }

    private static function webhookPayment(array $data)
    {
        //$mandate = Mandate::where("mid", data_get($data, "id"))->firstOrFail();
        $payload = self::getPayment(data_get($data, "id"), data_get($data, "reference"));

        $transaction = Transaction::reference($payload)->firstOrFail();
        if ($transaction) {
            if ($transaction->amount->equals($payload[ "amount" ])) {
                if (Str::similarAny($payload[ "status" ], [ "successful", "completed", "success" ])) {
                    $transaction->update([ "status" => Status::SUCCESSFUL, "verified_at" => now() ]);
                } elseif (Str::similar($payload[ "status" ], "failed")) {
                    $transaction->update([ "status" => Status::FAILED, "verified_at" => now() ]);
                } else {
                    abort(200, "Mono Payment: Status Unknown [{$payload[ "status" ]}]");
                }
            } else {
                abort(200, "Mono Payment: Amount Mismatch [{$payload[ "amount" ]} != {$transaction->amount}]");
            }
        } else {
            TransactionService::setFutureTransaction($payload);
        }
    }

    public static function mandateApproval(array $data)
    {
        $mandate = Mandate::where("mid", data_get($data, "id"))->firstOrFail();
        $mandate->update([ "approved", data_get($data, "approved") ]);
    }

    public static function mandateReference() : string
    {
        return Str::random(20);
    }
}
