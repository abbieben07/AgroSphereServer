<?php

return [
    "key" => [
        "public"     => env("FLW_PUBLIC_KEY"),
        "secret"     => env("FLW_SECRET_KEY"),
        "encryption" => env("FLW_ENCRYPTION_KEY"),
        "hash"       => env("FLW_SECRET_HASH"),
    ],
];
