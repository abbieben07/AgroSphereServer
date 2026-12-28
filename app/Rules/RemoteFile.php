<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

class RemoteFile implements ValidationRule
{
    public function __construct(private int $max_size = 10485760)
    {
        //
    }

    public function message(): string
    {
        return "The :attribute must be an accessible image or PDF file.";
    }
    /**
     * @inheritDoc
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (app()->environment("local")) return;

        if (Str::startsWith($value, "code_")) return;

        // Check if the URL is accessible
        $response = Http::withOptions([ "allows_redirect" => true ])->get($value);

        if ($response->failed()) {
            $fail("The :attribute must be an accessible file.");
        }

        // Get the content type
        $contentType = $response->header("Content-Type");

        // Check if the content type is an image or a PDF
        $validTypes = [
            "application/pdf",
            "image/jpg",
            "image/jpeg",
            "image/png",
            "image/gif",
            "image/bmp",
            "image/webp",
        ];

        if (!in_array($contentType, $validTypes)) {
            $fail("The :attribute must be an image or a PDF file.");
        }

        $size = $response->header("Content-Length");
        if ($size && (int) $size > $this->max_size) {
            $max = Number::fileSize($this->max_size);
            $fail("The :attribute exceeds the maximum allowed size of {$max} MB.");
        }
    }
}