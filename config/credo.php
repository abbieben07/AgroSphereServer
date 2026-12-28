<?php

return [
    "api" => [
        "key"    => env("CREDO_API_KEY"),
        "secret" => env("CREDO_SECRET_KEY"),
    ],
    "code" => env("CREDO_BUSINESS_CODE"),
    "url"  => env("CREDO_API_URL"),
];
