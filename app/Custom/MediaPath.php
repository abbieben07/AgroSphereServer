<?php

namespace App\Custom;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

class MediaPath implements PathGenerator
{
    public function getPath(Media $media) : string
    {
        // Implement your logic to generate the path for the media
        return "media/{$media->model_type}_{$media->id}/";
    }

    public function getPathForConversions(Media $media) : string
    {
        // Implement your logic to generate the path for conversions
        return "media/{$media->model_type}_{$media->id}/";
    }

    public function getPathForResponsiveImages(Media $media) : string
    {
        // Implement your logic to generate the path for responsive images
        return 'path/to/responsive-images/' . $media->id;
    }
}
