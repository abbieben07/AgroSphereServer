<?php
namespace App\Custom;

use Spatie\MediaLibrary\Support\UrlGenerator\UrlGenerator;

class SpatieUrlGenerator implements UrlGenerator
{

    /**
     * @return string
     */
    public function getPath(): string
    {
    }

    /**
     * @return string
     */
    public function getResponsiveImagesDirectoryUrl(): string
    {
    }

    /**
     *
     * @param DateTimeInterface $expiration
     * @param array $options
     * @return string
     */
    public function getTemporaryUrl(DateTimeInterface $expiration, array $options = []): string
    {
    }

    /**
     * @return string
     */
    public function getUrl(): string
    {
    }

    /**
     *
     * @param Spatie\MediaLibrary\Conversions\Conversion $conversion
     * @return UrlGenerator
     */
    public function setConversion(Spatie\MediaLibrary\Conversions\Conversion $conversion): UrlGenerator
    {
    }

    /**
     *
     * @param Spatie\MediaLibrary\MediaCollections\Models\Media $media
     * @return UrlGenerator
     */
    public function setMedia(Spatie\MediaLibrary\MediaCollections\Models\Media $media): UrlGenerator
    {
    }

    /**
     *
     * @param Spatie\MediaLibrary\Support\PathGenerator\PathGenerator $pathGenerator
     * @return UrlGenerator
     */
    public function setPathGenerator(Spatie\MediaLibrary\Support\PathGenerator\PathGenerator $pathGenerator): UrlGenerator
    {
    }
}