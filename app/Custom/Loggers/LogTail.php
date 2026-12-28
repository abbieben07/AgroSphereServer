<?php

namespace App\Custom\Loggers;

use Logtail\Monolog\LogtailHandler;
use Monolog\Logger;

class LogTail
{
    public function __invoke()
    {
        $logger = new Logger(config("logging.channels.logtail.source"));
        $logger->pushHandler(new LogtailHandler(config("logging.channels.logtail.key")));

        return $logger;
    }
}