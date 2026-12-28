<?php

namespace App\Custom;

use Cknow\Money\Money;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;


class Vendor
{
    public static function setup(?Closure $middleware) : Http|PendingRequest
    {
        $request = Http::acceptJson()
            ->asJson()
            ->timeout(60);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }

    public static function get(string $endpoint, array $query = [], Closure $middleware = null) : Response
    {
        return static::setup($middleware)->get($endpoint, $query);
    }

    public static function delete(string $endpoint, array $query = [], Closure $middleware = null) : Response
    {
        return static::setup($middleware)->delete($endpoint, $query);
    }

    public static function post(string $endpoint, array $payload = [], Closure $middleware = null) : Response
    {
        return static::setup($middleware)->post($endpoint, $payload);
    }

    public static function put(string $endpoint, array $payload = [], Closure $middleware = null) : Response
    {
        return static::setup($middleware)->put($endpoint, $payload);
    }

    public static function patch(string $endpoint, array $payload = [], Closure $middleware = null) : Response
    {
        return self::setup($middleware)->patch($endpoint, $payload);
    }

    public static function getMoney(int|float|string|Money $amount, string $currency = "NGN") : Money
    {
        if ($amount instanceof Money) {
            return $amount;
        } else {
            return money_parse($amount, $currency);
        }
    }
}
