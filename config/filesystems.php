<?php

use League\Flysystem\GoogleCloudStorage\UniformBucketLevelAccessVisibility;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    "default" => env("FILESYSTEM_DISK", "local"),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    "disks" => [

        "local" => [
            "driver" => "local",
            "root"   => storage_path("app"),
            "throw"  => false,
        ],

        "public" => [
            "driver"     => "local",
            "root"       => storage_path("app/public"),
            "url"        => env("APP_URL") . "/storage",
            "visibility" => "public",
            "throw"      => false,
        ],

        "s3" => [
            "driver"                  => "s3",
            "key"                     => env("AWS_ACCESS_KEY_ID"),
            "secret"                  => env("AWS_SECRET_ACCESS_KEY"),
            "region"                  => env("AWS_DEFAULT_REGION", "us-east-1"),
            "bucket"                  => env("AWS_BUCKET"),
            "url"                     => env("AWS_URL"),
            "endpoint"                => env("AWS_ENDPOINT"),
            "use_path_style_endpoint" => env("AWS_USE_PATH_STYLE_ENDPOINT", false),
            "throw"                   => false,
        ],
        "minio" => [
            "driver"                  => "s3",
            "key"                     => env("MINIO_ACCESS_KEY"),
            "secret"                  => env("MINIO_SECRET_KEY"),
            "region"                  => env("MINIO_REGION", "us-east-1"),
            "bucket"                  => env("MINIO_BUCKET"),
            "url"                     => env("MINIO_URL"),
            "endpoint"                => env("MINIO_ENDPOINT"),
            "use_path_style_endpoint" => env("MINIO_USE_PATH_STYLE_ENDPOINT", true),
            "throw"                   => false,
        ],
        "backup" => [
            // "driver"       => "google",
            // "clientId"     => env("GOOGLE_DRIVE_CLIENT_ID"),
            // "clientSecret" => env("GOOGLE_DRIVE_CLIENT_SECRET"),
            // "accessToken"  => env("GOOGLE_DRIVE_ACCESS_TOKEN"), // optional
            // "refreshToken" => env("GOOGLE_DRIVE_REFRESH_TOKEN"),
            // "folder"       => env("GOOGLE_DRIVE_FOLDER"),

            "driver"             => "gcs",
            "key_file_path"      => storage_path("google/gcs.backup.json"),
            "project_id"         => env("BACKUP_CLOUD_PROJECT_ID"),
            "bucket"             => env("BACKUP_CLOUD_STORAGE_BUCKET"),
            "visibility"         => null,
            // "visibility_handler" => UniformBucketLevelAccessVisibility::class,
        ],

        "google" => [
            "driver"             => "gcs",
            "key_file_path"      => storage_path("google/gcs.json"),
            "project_id"         => env("GOOGLE_CLOUD_PROJECT_ID"),
            "bucket"             => env("GOOGLE_CLOUD_STORAGE_BUCKET"),
            "visibility"         => null,
            "visibility_handler" => UniformBucketLevelAccessVisibility::class,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    "links" => [
        public_path("storage") => storage_path("app/public"),
    ],

];
