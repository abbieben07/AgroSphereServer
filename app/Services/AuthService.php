<?php

namespace App\Services;

use App\Custom\Vendors\Termii;
use App\Enums\User\Role;
use App\Enums\User\Type;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService extends Service
{
    public function sendRegistrationCode(string $phone): void
    {
        $local   = app()->environment(["local", "development"]);
        $failure = "We couldn’t send the code. Please try again later.";

        if (! $local && (! config("termii.api_key") || ! config("termii.from"))) {
            throw ValidationException::withMessages(["phone" => $failure]);
        }

        if (! Cache::add("registration:sms:" . $phone, true, 60)) {
            throw ValidationException::withMessages(["phone" => "Wait one minute before requesting another code."]);
        }

        $code = (string) random_int(100000, 999999);
        try {
            $sent = Termii::sendSMS(ltrim($phone, "+"), "Your AgroSphere registration code is {$code}. It expires in 5 minutes.", "dnd", $local);
        } catch (ConnectionException) {
            $sent = false;
        }

        if (! $sent) {
            throw ValidationException::withMessages(["phone" => $failure]);
        }

        session()->put("registration", [
            "phone"    => $phone,
            "hash"     => Hash::make($code),
            "expires"  => now()->addMinutes(5)->timestamp,
            "attempts" => 0,
        ]);
    }

    public function verifyRegistrationCode(string $phone, #[\SensitiveParameter] string $code): void
    {
        $challenge = session("registration");

        if (! isset($challenge["hash"]) || $challenge["phone"] !== $phone || $challenge["expires"] <= now()->timestamp || $challenge["attempts"] >= 5) {
            throw ValidationException::withMessages(["code" => "Request a new code for this number."]);
        }

        if (! Hash::check($code, $challenge["hash"])) {
            session()->increment("registration.attempts");
            throw ValidationException::withMessages(["code" => "Incorrect code. Check your message and try again."]);
        }

        session()->put("registration", ["phone" => $phone, "verified_at" => now()]);
    }

    public function verifiedAt(string $phone): Carbon
    {
        $verifiedAt = session("registration.verified_at");

        if (! $verifiedAt || session("registration.phone") !== $phone || $verifiedAt->lte(now()->subMinutes(30))) {
            throw ValidationException::withMessages(["phone" => "Verify your phone number before creating your account."]);
        }

        return $verifiedAt;
    }

    public function register(#[\SensitiveParameter] Fluent $data, ?Carbon $verifiedAt = null): User
    {
        return DB::transaction(function () use ($data, $verifiedAt) {
            $user                    = new User;
            $user->firstname         = $data->firstname;
            $user->lastname          = $data->lastname;
            $user->email             = $data->email;
            $user->phone             = $data->phone;
            $user->phone_verified_at = $verifiedAt;
            $user->gid_type          = $data->gid_type;
            $user->gid               = $data->gid;
            $user->role              = Role::FARMER;
            $user->password          = $data->password;

            $user->save();
            app(AddressService::class)->save($user, $data->address);

            if ($data->farmer_type === Type::ORGANIZATIONAL->value) {
                $organization = new Organization;
                app(OrganizationService::class)->register($organization, $user, fluent($data->organization));
            } else {
                $user->individual()->create();
            }

            return $user;
        });
    }

    public function login(string $identifier, #[\SensitiveParameter] string $password): ?User
    {
        $query = User::query()->whereNull("suspended_at");

        if (str_starts_with($identifier, "+")) {
            $query->where("phone", $identifier)->whereNotNull("phone_verified_at");
        } else {
            $query->where("email", $identifier);
        }

        $user = $query->first();

        return $user && Hash::check($password, $user->password) ? $user : null;
    }

    public function recoverPassword(Fluent $data): void
    {
        Password::sendResetLink(["email" => strtolower($data->email), "suspended_at" => null]);
    }

    public function resetPassword(#[\SensitiveParameter] Fluent $data): void
    {
        $credentials                 = $data->all();
        $credentials["suspended_at"] = null;

        $status = Password::reset($credentials, function (User $user, string $password) {
            $user->password = $password;
            $user->setRememberToken(Str::random(60));
            $user->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(["token" => "This reset link is invalid or has expired. Request a new link."]);
        }
    }
}
