<?php

namespace App\Custom\Payments;

use App\Enums\Transaction\Platform;
use App\Enums\Transaction\Status;
use App\Models\Card;
use App\Models\Transaction;
use App\Models\User;
use Cknow\Money\Money;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Money\Money as BaseMoney;

class Paystack
{
    public static string $url = "https://api.paystack.co";

    private static function setup(?Closure $middleware) : Http|PendingRequest
    {
        $request = Http::acceptJson()
            ->withToken(config("paystack.key.secret"))
            ->asJson()
            ->baseUrl(self::$url);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }

    private static function post(string $url, array $payload = [], ?Closure $middleware = null) : ?array
    {
        return self::setup($middleware)->post($url, $payload)->json();
    }

    private static function get(string $url, array $query = [], ?Closure $middleware = null) : ?array
    {
        return self::setup($middleware)->get($url, $query)->json();
    }


    public static function getPayment(string $reference) : ?array
    {
        $response = self::get("/transactions/verify/{$reference}");
        report_unless($response["status"], "Paystack Error: {$response["message"]}");

        if (! isset($response["data"])) {
            return null;
        }

        return [
            "id"        => $response["data"]["id"],
            "reference" => $response["data"]["reference"],
            "currency"  => $response["data"]["currency"],
            "amount"    => self::amount($response["data"]["amount"]),
            "status"    => $response["data"]["status"],
        ];
    }

    public static function getTransaction(string $reference) : array
    {
        $response = self::get("/transaction/verify/{$reference}");
        abort_if($response["status"], 400, "Failed to fetch transaction");

        return $response["data"];
    }

    public static function createCard(User $user, array $data) : array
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
            "reference"     => Payment::reference(),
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
        abort_unless($response["status"] == "success", 500, $response["message"]); //"Failed to Charge Card");

        return $response["data"];

    }

    public static function validateCard($data) : array
    {
        $data = [
            "otp"     => $data["otp"],
            "flw_ref" => $data["reference"],
        ];

        $response = self::post("/validate-charge", $data);
        abort_unless($response["status"] == "success", 400, "Failed to Validate Card");

        return $response["data"];
    }

    public static function tokenizeCard(Card $card, string $reference)
    {
        $data = self::getTransaction($reference);
        abort_unless(isset($data["authorization"]["authorization_code"]) and $data["authorization"]["reusable"], 400, "Failed to Tokenize card");

        $card->update([ "token" => $data["authorization"]["authorization_code"] ]);
    }

    public static function chargeCard(Card $card, Money|BaseMoney $money) : array
    {
        $data = [
            "authorization_code" => $card->token,
            "currency"           => $money->getCurrency()->getCode(),
            "amount"             => $money->getAmount(),
            "reference"          => Payment::reference(),
            "email"              => $card->user->email,
            "queue"              => true,
            "channels"           => [ "card" ]
        ];

        $response = self::post("/tokenized-charges", $data);
        abort_unless($response["status"] == "success", 400, "Failed to Charge Card");

        return $response["data"];
    }


    public static function webhook(string $event, array $data, array $meta = [])
    {
        $currency = currency($data["currency"]);
        $amount   = money_parse(self::amount($data["amount"]), $currency);
        if ($event === "charge.success") {
            $payload = [
                "reference" => $data["reference"],
                "pid"       => $data["id"],
                "platform"  => Platform::PAYSTACK,
            ];

            /** @var Transaction $transaction */
            $transaction = Transaction::reference($payload)->firstOrFail();
            if ($transaction->amount->equals($amount)) {
                if ($data["status"] === "success") {
                    $transaction->status = Status::SUCCESSFUL;
                } elseif ($data["status"] === "failed") {
                    $transaction->status = Status::FAILED;
                } else {
                    abort(500, "Flutterwave Payment Status Unknown");
                }
            } else {
                abort(500, "Flutterwave Payment Amount Unknown");
            }
            $transaction->verify();
        } else if ($event === "transfer.success") {
            $payload = [
                "reference" => $data["reference"],
                "pid"       => $data["id"],
                "platform"  => Platform::PAYSTACK,
            ];

            /** @var Transaction $transaction */
            $transaction = Transaction::reference($payload)->firstOrFail();
            if ($transaction->amount->equals($amount)) {
                if ($data["status"] === "success") {
                    $transaction->status = Status::SUCCESSFUL;
                } elseif ($data["status"] === "failed") {
                    $transaction->status = Status::FAILED;
                } else {
                    abort(500, "Flutterwave Payment Status Unknown");
                }
            } else {
                abort(500, "Flutterwave Payment Amount Unknown");
            }
            $transaction->verify();
        } else {
            abort(419, "Paystack Event Unknown");
        }
    }

    public static function amount($amount) : float|int
    {
        return is_float($amount) ? $amount : $amount * 100;
    }
}