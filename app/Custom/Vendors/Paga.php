<?php

namespace App\Custom\Vendors;

use App\Custom\Vendor;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Closure;
use App\Models\User;
use Illuminate\Support\Str;
use App\Models\Wallet;

class Paga extends Vendor
{

    public static function setup(?Closure $middleware) : Http|PendingRequest
    {
        $public  = config("paga.api.public");
        $secret  = config("paga.api.secret");
        $request = Http::acceptJson()
            ->withBasicAuth($public, $secret)
            ->asJson()
            ->baseUrl(config("paga.url"))
            ->timeout(60);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }


    public static function reference() : string
    {
        return "STA|" . env_prefix() . "|" . Str::randomInt(12);
    }


    public static function balance(Wallet $wallet)
    {
        $request = Http::acceptJson()
            ->asJson()
            ->withHeaders([
                "principal"   => "",
                "credentials" => "",
            ]);

        $payload = [ "referenceNumber" => $wallet->pid ];

        $response = $request->post("https://www.mypaga.com/paga-webservices/business-rest/secured/accountBalance", $payload);

    }
    public static function createAccount(User $user) : array
    {
        $payload = [
            "referenceNumber"               => "",
            "phoneNumber"                   => $user->phone->formatE164(),
            "accountNumber"                 => "",
            "firstName"                     => $user->firstname,
            "lastName"                      => $user->lastname,
            "financialIdentificationNumber" => $user->bvn,
            "email"                         => $user->email,
            "accountReference"              => self::reference(),
        ];

        $response = self::post("/registerPersistentPaymentAccount", $payload);


        abort_unless($response->json("statusCode") == 0, 403, "Paga Failed, {$response->json("statusMessage")}");

        return $response->json();

    }
}