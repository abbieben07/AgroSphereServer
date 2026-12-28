<?php

namespace App\Custom\Vendors;

use App\Custom\Vendor;
use App\Models\User;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class MonoConnect extends Vendor
{
    public static function setup(?Closure $middleware) : Http|PendingRequest
    {
        $request = Http::acceptJson()
            ->withHeader("mono-sec-key", config("mono.connect.private_key"))
            ->asJson()
            ->baseUrl("https://api.withmono.com")
            ->timeout(60);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }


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

    public static function getAccountID(string $code) : string
    {
        $payload = [
            "code" => $code
        ];

        $response = self::post("/account/auth", $payload);

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json("id");
    }

    public static function createAccountStatement(string $id) : array
    {
        $query = [
            "output" => "pdf",
            "period" => "last6months"
        ];

        $response = self::get("/accounts/{$id}/statement", $query);

        $response->throwIf(fn (Response $response) => !$response->created());

        return $response->json();
    }

    public static function pollAccountStatement(string $id, string $jid) : array
    {

        $response = self::get("/accounts/{$id}/statement/jobs/{$jid}");

        $response->throwIf(fn (Response $response) => !$response->ok());

        return $response->json();
    }

    public static function webhook(string $event, array $data)
    {
        // switch ($event) {
        //     case "events.mandates.approved":
        //     case "events.mandates.rejected":
        //         self::mandateApproval($data);
        //         break;
        //     case "events.mandates.debit.success":
        //     case "events.mandates.debit.failed":
        //         self::webhookPayment($data);
        //         break;
        // }
    }

}
