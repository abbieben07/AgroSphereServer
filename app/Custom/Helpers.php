<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Fluent;

if (! function_exists("access")) {
    function access(mixed $container, string $data): string
    {
        return isset($container[$data]) ? $container[$data] : "N/A";
    }
}

if (! function_exists("display")) {
    function display(array $values): string
    {
        $result = "";
        foreach ($values as $value) {
            if ($value instanceof Carbon or $value instanceof DateTime) {
                $result .= "{$value->format(DATE_RFC822)}\n";
            } else {
                $result .= "{$value}\n";
            }
        }

        return $result;
    }
}

if (! function_exists("fluent")) {
    function fluent(array $data): Fluent
    {
        return new Fluent($data);
    }
}

if (! function_exists("is_not_null")) {
    function is_not_null(mixed $value): bool
    {
        return ! is_null($value);
    }
}

if (! function_exists("env_prefix")) {
    function env_prefix(): string
    {
        return match (app()->environment()) {
            "development" => "deve",
            "staging"     => "stag",
            "production"  => "prod",
            default       => "stacs"
        };
    }
}

if (! function_exists("api_route")) {
    function api_route(string $path): string
    {
        $spa = config("app.frontend_url");

        return "{$spa}{$path}";
    }
}
