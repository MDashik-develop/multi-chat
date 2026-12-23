<?php

namespace App\Services;

use RuntimeException;

/** A failure whose message is safe and useful to show to an admin. */
class AiException extends RuntimeException {}
