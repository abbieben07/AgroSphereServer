<?php

namespace App\Custom\Password;

use Illuminate\Auth\Passwords\DatabaseTokenRepository;

class TokenRepository extends DatabaseTokenRepository
{
    public function createNewToken()
    {
        $token = "";
        for ($i = 0; $i < 8; $i++) {
            $token .= random_int(0, 9);
        }
        return $token;
    }
}