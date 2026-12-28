<?php

namespace App\Custom;

use Aws\Rekognition\RekognitionClient;

class Vision
{

    private function setup()
    {
        return new RekognitionClient([
            "version" => "latest"
        ]);
    }


    public function compare()
    {
        $client = self::setup();

        $client->compareFaces([]);
    }
}