<?php

namespace App\Services;

/** The API said no, so nothing was placed and trying again is safe. */
class AiRefusedException extends AiException {}
