<?php

namespace App\Custom\Payments;

use Carbon;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;


class Providus
{

    private static function setup(?Closure $middleware) : Http|PendingRequest
    {

        $merchant_id  = config("providus.merchant.id");
        $merchant_key = config("providus.merchant.key");

        $request = Http::acceptJson()
            ->withBasicAuth($merchant_id, $merchant_key)
            ->asJson()
            ->baseUrl("https://test-gateway.mastercard.com/api/rest/version/79/merchant/{$merchant_id}")
            ->timeout(60);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }

    public static function get(string $endpoint, array $query = [], Closure $middleware = null) : Response
    {
        return self::setup($middleware)->get($endpoint, $query);
    }

    public static function delete(string $endpoint, array $query = [], Closure $middleware = null) : Response
    {
        return self::setup($middleware)->delete($endpoint, $query);
    }

    public static function post(string $endpoint, array $payload = [], Closure $middleware = null) : Response
    {
        return self::setup($middleware)->post($endpoint, $payload);
    }

    public static function put(string $endpoint, array $payload = [], Closure $middleware = null) : Response
    {
        return self::setup($middleware)->put($endpoint, $payload);
    }

    public static function patch(string $endpoint, array $payload = [], Closure $middleware = null) : Response
    {
        return self::setup($middleware)->patch($endpoint, $payload);
    }


    public static function tokenize(string $number, Carbon $expiry, string $cvv)
    {
        $payload = [
            "sourceOfFunds" => [
                "provided" => [
                    "card" => [
                        "expiry"       => [
                            "month" => $expiry->format("m"),
                            "year"  => $expiry->format("y"),
                        ],
                        "number"       => $number,
                        "securityCode" => $cvv
                    ]
                ],
                "type"     => "CARD"
            ],
        ];

        $response = self::post("/token", $payload);

        return $response;
    }
}