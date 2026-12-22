<?php

namespace App\Kiwix;

use RuntimeException;

/** Carries a translation key that tells the administrator what went wrong. */
class DownloadFailed extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly bool $keepPartialFile = false)
    {
        parent::__construct($reason);
    }
}
