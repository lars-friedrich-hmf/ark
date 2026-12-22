<?php

namespace App\Kiwix;

use RuntimeException;

/** Kiwix is not configured, not reachable, too slow or answered with something unusable. */
class KiwixUnavailable extends RuntimeException {}
