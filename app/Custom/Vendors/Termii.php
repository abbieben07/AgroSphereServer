<?php

namespace App\Custom\Vendors;

use App\Custom\Vendor;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Termii extends Vendor
{
    public static string $url = "https://api.ng.termii.com/api";

    public static function setup(?Closure $middleware = null): Http|PendingRequest
    {
        $request = Http::baseUrl(static::$url)
            ->asJson()
            ->acceptJson();

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }

    public static function defaults(): array
    {
        return [
            "from"    => config("termii.from"),
            "api_key" => config("termii.api_key"),
        ];
    }

    public static function sendSMS(string $phone, string $message, string $channel = "dnd", bool $dev = false): bool
    {
        if ($dev) {
            Log::info("Sending SMS to {$phone} with message: {$message}");

            return true;
        }

        $payload = [
            "to"      => $phone,
            "sms"     => $message,
            "type"    => "plain",
            "channel" => $channel,
            ...self::defaults(),
        ];

        $response = self::setup()->connectTimeout(3)->timeout(10)->post("/sms/send", $payload);

        return $response->successful() && $response->json("code") === "ok";
    }

    public static function sendVoice(string $phone, string $code, bool $dev = false): void
    {
        if ($dev) {
            Log::info("Sending Code to {$phone} with Voice: {$code}");

            return;
        }

        $payload = [
            "phone_number" => $phone,
            "code"         => $code,
            ...self::defaults(),
        ];

        $response = self::post("/sms/otp/call", $payload);

        $response->throwIf(fn (Response $response) => $response->json("code") !== "success");
    }

    public static function getSMS(string $otp): string
    {
        return "Your Stacs confirmation code is {$otp}. Valid for 3 mins.\nIf you didn’t make this request, send a mail to reachus@stacs.co";
    }
}
