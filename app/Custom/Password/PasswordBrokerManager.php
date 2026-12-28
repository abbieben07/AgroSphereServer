<?php

namespace App\Custom\Password;

use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Auth\Passwords\PasswordBrokerManager as BasePasswordBrokerManager;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PasswordBrokerManager extends BasePasswordBrokerManager
{

    protected function resolve($name): PasswordBroker
    {
        $config = $this->getConfig($name);
        if (!$config) {
            throw new InvalidArgumentException("Password resetter [{$name}] is not defined.");
        }

        return new PasswordBroker(
            $this->createTokenRepository($config),
            $this->app["auth"]->createUserProvider($config["provider"])
        );
    }


    protected function createTokenRepository(array $config): TokenRepository
    {
        $key = $this->app["config"]["app.key"];

        if (Str::startsWith($key, "base64:")) {
            $key = base64_decode(substr($key, 7));
        }

        $connection = $config["connection"] ?? null;

        return new TokenRepository(
            $this->app["db"]->connection($connection),
            $this->app["hash"],
            $config["table"],
            $key,
            $config["expire"],
            $config["throttle"] ?? 0
        );
    }
}
