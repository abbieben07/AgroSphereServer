<?php

namespace App\Custom\Mail;

use App\Custom\Vendor;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Closure;

class Engage extends Vendor
{
    private static $url = "https://api.engage.so/v1";

    public static function base() : Http|PendingRequest
    {
        return Http::withBasicAuth(config("engage.public"), config("engage.private"));
    }

    public static function setup(?Closure $middleware) : Http|PendingRequest
    {
        $request = Http::withBasicAuth(config("engage.public"), config("engage.private"))
            ->baseUrl(self::$url)
            ->acceptJson()
            ->asJson()
            ->timeout(60);

        if ($middleware) {
            $request = $request->withMiddleware($middleware);
        }

        return $request;
    }

    public static function createUser(User $user) : array
    {
        $payload = [
            "id"         => $user->engageUid(),
            "first_name" => $user->firstname,
            "last_name"  => $user->lastname,
            "number"     => "+{$user->phone->formatE164()}",
            "email"      => $user->email,
            "created_at" => $user->created_at,
            "lists"      => [ config("engage.list") ],
            "meta"       => [
                "env"       => app()->environment(),
                "age"       => $user->birthday_at?->age ?? "N/A",
                "birthday"  => $user->birthday_at ?? "N/A",
                "gender"    => $user->gender ?? "N/A",
                "address"   => $user->address?->full_address ?? "N/A",
                "state"     => $user->address?->state ?? "N/A",
                "suspended" => $user->isSuspended() ? "Yes" : "No"
            ]
        ];

        $response = self::post("/users", $payload);

        abort_unless($response->ok(), 403, "Engage Error: {$response->json("message")}");

        return $response->json();
    }

    public static function updateUser(User $user) : array
    {
        $payload = [
            "id"         => $user->engageUid(),
            "first_name" => $user->firstname,
            "last_name"  => $user->lastname,
            "number"     => "+{$user->phone->formatE164()}",
            "email"      => $user->email,
            "created_at" => $user->created_at,
            "lists"      => [ config("engage.list") ],
            "meta"       => [
                "env"       => app()->environment(),
                "age"       => $user->birthday_at?->age ?? "N/A",
                "birthday"  => $user->birthday_at ?? "N/A",
                "gender"    => $user->gender ?? "N/A",
                "address"   => $user->address?->full_address ?? "N/A",
                "state"     => $user->address?->state ?? "N/A",
                "suspended" => $user->isSuspended() ? "Yes" : "No"
            ]
        ];

        $response = self::put("/users/{$user->engageUid()}", $payload);

        abort_unless($response->ok(), 403, "Engage Error: {$response->json("message")}");

        return $response->json();
    }
}