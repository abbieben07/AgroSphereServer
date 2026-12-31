<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService extends Service
{
    public function register(Fluent $data)
    {
        $user            = new User;
        $user->firstname = $data->firstname;
        $user->lastname  = $data->lastname;
        $user->email     = $data->email;
        $user->phone     = $data->phone;
        $user->password  = $data->password;

        $user->save();
    }

    public function login(Fluent $data): User
    {
        $user = User::where("email", strtolower($data->email))->first();

        if (! $user || ! Hash::check($data->password, $user->password)) {
            throw ValidationException::withMessages([
                "email" => ["The email or password is incorrect"],
            ]);
        }

        return $user;
    }

    public function access(User $user, string $channel, string $device, ?bool $remember)
    {
        if ($channel === "mobile") {
            return $user->createToken($device)->plainTextToken;
        } else {
            return auth()->guard("web")->login($user, $remember ?? false);
        }
    }

    public function sendEmailVerificationCode(): void
    {
        $code    = app()->isLocal() ? "123456" : Str::token();
        $hashed  = Hash::make($code);

        DB::table("email_verifications")->upsert([
            "email"      => $this->user->email,
            "code"       => $hashed,
            "expired_at" => now()->addMinutes(30),
        ], ["email"]);

        // TODO: Send Email
    }

    public function markEmailAsVerified(string $code): ?User
    {
        $data = DB::table("email_verifications")->where(["email" => $this->user->email])->first();

        abort_if(is_null($data), 404, "The email address supplied is not valid");
        abort_unless(Hash::check($code, $data->code), 406, "The verification code supplied is not valid");
        abort_unless(now()->lessThan($data->expired_at), 406, "The verification code supplied has expired");

        DB::table("email_verifications")->where("email", $this->user->email)->update(["verified_at" => now()]);

        // DB::table("phone_verifications")->where("phone", $phone)->delete();

        /** @var User */
        $this->user->update(["email_verified_at" => now()]);

        return $this->user;
    }

    public function sendPhoneVerificationCode(): void
    {
        $code    = app()->isLocal() ? "123456" : Str::token();
        $hashed  = Hash::make($code);

        DB::table("phone_verifications")->upsert([
            "phone"      => $this->user->phone,
            "code"       => $hashed,
            "expired_at" => now()->addMinutes(30),
        ], ["phone"]);

        // TODO: Send SMS
    }

    public function markPhoneAsVerified(string $code): ?User
    {
        $data = DB::table("phone_verifications")->where(["phone" => $this->user->phone])->first();

        abort_if(is_null($data), 404, "The phone number supplied is not valid");
        abort_unless(Hash::check($code, $data->code), 406, "The verification code supplied is not valid");
        abort_unless(now()->lessThan($data->expired_at), 406, "The verification code supplied has expired");

        DB::table("phone_verifications")->where("phone", $this->user->phone)->update(["verified_at" => now()]);

        // DB::table("phone_verifications")->where("phone", $phone)->delete();

        /** @var User */
        $this->user->update(["phone_verified_at" => now()]);

        return $this->user;
    }
}
