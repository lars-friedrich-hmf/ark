<?php

namespace App\Ai;

/**
 * Some models write their deliberation into the answer, wrapped in <think>…</think>.
 * Readers get the answer only. Text arrives in arbitrary pieces, so a tag may be split.
 */
final class ThinkingFilter
{
    private const OPEN = '<think>';

    private const CLOSE = '</think>';

    private string $pending = '';

    private bool $thinking = false;

    public function push(string $piece): string
    {
        $this->pending .= $piece;
        $out = '';

        while ($this->pending !== '') {
            $tag = $this->thinking ? self::CLOSE : self::OPEN;
            $at = strpos($this->pending, $tag);

            if ($at !== false) {
                $out .= $this->thinking ? '' : substr($this->pending, 0, $at);
                $this->pending = substr($this->pending, $at + strlen($tag));
                $this->thinking = ! $this->thinking;

                continue;
            }

            // Keep back an ending that could be the beginning of the tag.
            $keep = 0;
            for ($length = min(strlen($tag) - 1, strlen($this->pending)); $length > 0; $length--) {
                if (str_ends_with($this->pending, substr($tag, 0, $length))) {
                    $keep = $length;
                    break;
                }
            }

            $out .= $this->thinking ? '' : substr($this->pending, 0, strlen($this->pending) - $keep);
            $this->pending = $keep > 0 ? substr($this->pending, -$keep) : '';
            break;
        }

        return $out;
    }

    public function finish(): string
    {
        $rest = $this->thinking ? '' : $this->pending;
        $this->pending = '';

        return $rest;
    }
}
