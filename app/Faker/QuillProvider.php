<?php

namespace App\Faker;

use Faker\Provider\Base;

class QuillProvider extends Base
{
    /**
     * @param  string|array<int|string, string>|null  $content
     * @return array{ops: list<array{insert: string, attributes?: array<string, bool|int|string>}>}
     */
    public function quillDelta(string|array|null $content = null, int $paragraphs = 3): array
    {
        $lines = $this->lines($content, $paragraphs);
        $ops   = [];

        foreach ($lines as $index => $line) {
            if ($index === 0 && count($lines) > 1) {
                $ops[] = ["insert" => $line, "attributes" => ["bold" => true]];
            } else {
                $ops[] = ["insert" => $line];
            }

            $ops[] = ["insert" => "\n"];
        }

        return ["ops" => $ops];
    }

    /**
     * @param  string|array<int|string, string>|null  $content
     * @return list<string>
     */
    private function lines(string|array|null $content, int $paragraphs): array
    {
        if ($content === null) {
            return $this->generator->paragraphs(max(1, $paragraphs));
        }

        if (is_string($content)) {
            return array_values(array_filter(
                preg_split("/\R+/", trim($content)) ?: [],
                fn (string $line): bool => $line !== "",
            ));
        }

        return array_values(array_filter(
            array_map(fn (string $line): string => trim($line), $content),
            fn (string $line): bool => $line !== "",
        ));
    }
}
