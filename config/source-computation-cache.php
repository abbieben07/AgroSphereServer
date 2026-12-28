<?php

return [
    "enabled"      => env("SOURCE_COMPUTATION_CACHE_ENABLED", true),
    "minutes"      => env("SOURCE_COMPUTATION_CACHE_MINUTES", 43200),
    "lock_seconds" => (int) env("SOURCE_COMPUTATION_LOCK_SECONDS", 600),
    "wait_seconds" => (int) env("SOURCE_COMPUTATION_WAIT_SECONDS", 10),
];
