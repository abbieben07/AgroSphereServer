<?php

return [
    "key"     => env("RECAPTCHA_KEY"),
    "secret"  => env("RECAPTCHA_SECRET"),
    "enabled" => env("RECAPTCHA_ENABLED", false),
    "project" => env("RECAPTCHA_PROJECT"),
];
