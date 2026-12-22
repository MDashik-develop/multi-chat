<?php

namespace App\Channels;

use RuntimeException;

/** A failure whose message is safe and useful to show to staff. */
class ChannelException extends RuntimeException {}
