<?php

namespace App\Custom\Vendors;

use App\Custom\Payments\Payment;
use App\Custom\Vendor;
use App\Enums\Transaction\Type;
use App\Models\Account;
use App\Models\Card;
use App\Models\User;
use Carbon\Carbon;
use Cknow\Money\Money;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Money\Money as BaseMoney;

class Monnify extends Vendor
{
    const ACCESS_TOKEN = "monnify_access_token";

    public string $url = "";

    public static function auth() : ?string
    {
        $api    = config("monnify.api_key");
        $secret = config("monnify.secret_key");
        $url    = config("monnify.url");

        $result = Http::withBasicAuth($api, $secret)->post("{$url}/api/v1/auth/login")->json();

        if (!isset($result[ "responseMessage" ]) or $result[ "responseMessage" ] !== "success") {
            return null;
        }

        $data = $result[ "responseBody" ];
        Cache::set(self::ACCESS_TOKEN, $data[ "accessToken" ], $data[ "expiresIn" ]);

        return $data[ "accessToken" ];
    }

    public static function setup(?Closure $middleware) : Http|PendingRequest
    {
        $request = Http::acceptJson()
            ->withToken(Cache::get(self::ACCESS_TOKEN, self::auth()))
            ->asJson()
            ->baseUrl(config("monnify.url"))
            ->timeout(60);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }


    public static function transfer(User $user, Account $account, Money|BaseMoney $money) : array
    {
        $data = [
            "amount"                   => $money->getAmount() / 100,
            "destinationBankCode"      => $account->bank,
            "destinationAccountNumber" => $account->number,
            "narration"                => "Stacs Payment",
            "currency"                 => $money->getCurrency(),
            "reference"                => Payment::reference(Type::CREDIT),
            "sourceAccountNumber"      => config("monnify.wallet"),
            "destinationAccountName"   => $user->fullname,
        ];

        $reply = self::post("/api/v2/disbursements/single", $data);
        throw_unless(isset($reply[ "responseMessage" ]) and $reply[ "responseMessage" ] == "success", "Failed to transfer money from Monnify");
        //abort_unless($reply["responseMessage"] == "success", 400, "Failed to transfer money from Monnify");

        return [
            "id"        => $reply[ "responseBody" ][ "reference" ],
            "reference" => $reply[ "responseBody" ][ "reference" ],
            "currency"  => $reply[ "responseBody" ][ "currency" ],
            "amount"    => is_float($reply[ "responseBody" ][ "amount" ]) ? $reply[ "responseBody" ][ "amount" ] : $reply[ "responseBody" ][ "amount" ] * 100,
            "status"    => $reply[ "responseBody" ][ "status" ],
        ];
    }

    public static function getTransfer(string $reference) : ?array
    {
        $data   = [ "reference" => $reference ];
        $result = self::get("/api/v2/disbursements/single/summary", $data);
        if (!isset($result[ "responseBody" ])) {
            return null;
        }

        return [
            "id"        => $result[ "responseBody" ][ "reference" ],
            "reference" => $result[ "responseBody" ][ "reference" ],
            "currency"  => $result[ "responseBody" ][ "currency" ],
            "amount"    => is_float($result[ "responseBody" ][ "amount" ]) ? $result[ "responseBody" ][ "amount" ] : $result[ "responseBody" ][ "amount" ] * 100,
            "status"    => $result[ "responseBody" ][ "status" ],
        ];
    }

    public static function getPayment(string $id) : ?array
    {
        return null;
    }

    public static function bvn(User $user, string $bvn) : int
    {
        $payload = [
            "name"        => $user->fullname,
            "bvn"         => $bvn,
            "dateOfBirth" => $user->birthday_at->format("d-M-Y"),
            "mobileNo"    => Str::of($user->phone->formatNational())->remove(" "),
        ];

        $result = self::post("/api/v1/vas/bvn-details-match", $payload);
        abort_unless(isset($result[ "requestSuccessful" ]), 400, "BVN Server not Reachable");
        abort_if(!$result[ "requestSuccessful" ], 400, "BVN Validation Failed");

        $data = $result[ "responseBody" ];

        $x = 0;
        $x += static::status($data[ "name" ][ "matchStatus" ]) * 15;
        $x += static::status($data[ "mobileNo" ]) * 10;
        $x += static::status($data[ "dateOfBirth" ]) * 25;

        return $x;
    }

    public static function getTransaction(string $reference) : array
    {
        $response = self::get("/api/v2/transactions/{$reference}");
        abort_unless($response[ "requestSuccessful" ], 400, "Transaction not found");

        return $response[ "responseBody" ];
    }

    /**
     * Method status
     *
     * @param $data $data [explicite description]
     */
    public static function status($data) : int
    {
        return match ($data) {
            "FULL_MATCH"    => 2,
            "PARTIAL_MATCH" => 1,
            "NO_MATCH"      => 0
        };
    }

    public static function createCharge(User $user)
    {
        $payload = [
            "amount"             => 20,
            "currencyCode"       => "NGN",
            "customerName"       => $user->fullname,
            "customerEmail"      => $user->email,
            "paymentReference"   => Payment::reference(),
            "paymentDescription" => "Stacs Card Integration",
            "contractCode"       => config("monnify.contract"),
            "paymentMethods"     => [ "CARD" ],
        ];

        $response = self::post("/api/v1/merchant/transactions/init-transaction", $payload);
        abort_unless($response[ "responseCode" ] == "0", 400, "Failed to Create Charge");

        return $response[ "responseBody" ];
    }

    public static function initiateCard(array $data, string $reference)
    {
        $expiry  = Carbon::createFromFormat("m/y", $data[ "expiry" ]);
        $payload = [
            "transactionReference" => $reference,
            "collectionChannel"    => "API_NOTIFICATION",
            "card"                 => [
                "number"      => $data[ "number" ],
                "expiryMonth" => $expiry->format("m"),
                "expiryYear"  => $expiry->format("Y"),
                "cvv"         => $data[ "cvv" ],
                "pin"         => $data[ "pin" ],
            ],
            "deviceInformation"    => [
                "httpBrowserLanguage"          => "en-US",
                "httpBrowserJavaEnabled"       => false,
                "httpBrowserJavaScriptEnabled" => true,
                "httpBrowserColorDepth"        => 24,
                "httpBrowserScreenHeight"      => 1203,
                "httpBrowserScreenWidth"       => 2138,
                "httpBrowserTimeDifference"    => "",
                "userAgentBrowserValue"        => request()->userAgent(),
            ],
        ];

        $response = self::post("/api/v1/merchant/cards/charge", $payload);
        abort_unless($response[ "responseCode" ] == "0", 400, "Failed to Charge Card");

        return $response[ "responseBody" ];
    }

    public static function validateCard(array $data)
    {
        $data = [
            "transactionReference" => $data[ "reference" ],
            "collectionChannel"    => "API_NOTIFICATION",
            "tokenId"              => $data[ "token" ],
            "token"                => $data[ "otp" ],
        ];

        $response = self::post("/api/v1/merchant/cards/otp/authorize", $data);
        abort_unless($response[ "responseCode" ] == "0", 400, "Failed to validate card");

        return $response[ "responseBody" ];
    }

    public static function tokenizeCard(Card $card, string $reference)
    {
        $result = self::getTransaction($reference);

        abort_unless(isset($result[ "cardDetails" ][ "cardToken" ]), 400, "Failed to Tokenize card");

        $card->update([ "token" => $result[ "cardDetails" ][ "cardToken" ] ]);
    }
}
