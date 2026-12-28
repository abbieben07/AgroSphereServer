<?php

namespace App\Custom;

use Aws\CloudWatchLogs\CloudWatchLogsClient;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;

class CloudWatch
{
    /**
     * Create a custom Monolog instance.
     *
     * @return \Monolog\Logger
     */
    public function __invoke(array $config)
    {
        $sdk = new CloudWatchLogsClient([
            "region"  => $config["region"],
            "version" => "latest",
        ]);

        $handler = new StreamHandler("php://stdout", Logger::DEBUG);
        $handler->setFormatter(new LineFormatter(null, null, true, true));

        $logger = new Logger($config["name"]);
        $logger->pushHandler($handler);
        $logger->pushProcessor(function ($record) {
            $record["datetime"] = $record["datetime"]->format("Y-m-d H:i:s");

            return $record;
        });

        return $logger;
    }
}