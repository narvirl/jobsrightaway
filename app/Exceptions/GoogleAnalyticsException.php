<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Google Analytics reports could not be read: not set up, a bad key, or Google refused or was unreachable.
 */
class GoogleAnalyticsException extends RuntimeException {}
