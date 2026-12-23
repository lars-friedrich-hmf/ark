<?php

namespace App\Ai;

/** One piece of released content that is handed to the model, and shown to the reader as evidence. */
final readonly class Passage
{
    public function __construct(
        public int $number,
        public string $title,
        public string $sourceTitle,
        public string $url,
        public string $text,
    ) {}
}
