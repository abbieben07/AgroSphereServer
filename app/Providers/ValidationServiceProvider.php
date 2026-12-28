<?php

namespace App\Providers;

use App\Rules\BankCode;
use App\Rules\BankNumber;
use App\Rules\BVNVerificationRule;
use App\Rules\CurrentPasscodeRule;
use App\Rules\EmailDomainRule;
use App\Rules\GIDVerificationRule;
use App\Rules\RecaptchaRule;
use App\Rules\RequiredWhen;
use App\Rules\ValidFilepathOnDefaultDisk;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class ValidationServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        Password::defaults(function () {
            $rule = Password::min(8);

            return $this->app->environment("production", "staging") ? $rule->letters()->mixedCase()->numbers()->symbols()->uncompromised() : $rule;
        });

        Validator::extend(RecaptchaRule::handle(), RecaptchaRule::class);
        // $validator->extend(BankCode::handle(), BankCode::class);
        // $validator->extend(BankNumber::handle(), BankNumber::class);
        // $validator->extend(BVNVerificationRule::handle(), BVNVerificationRule::class);
        // $validator->extend(GIDVerificationRule::handle(), GIDVerificationRule::class);
        // $validator->extend(CurrentPasscodeRule::handle(), CurrentPasscodeRule::class);

        Validator::extend("filepath", ValidFilepathOnDefaultDisk::class);
        Validator::extend("required_when", RequiredWhen::class);
        Validator::extend(EmailDomainRule::handle(), EmailDomainRule::class);
    }
}
