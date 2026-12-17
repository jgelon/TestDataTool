<?php

namespace App\Actions\Imports;

use RuntimeException;

/**
 * The uploaded file cannot be imported; the message is meant for the person who uploaded it.
 */
class ImportFileException extends RuntimeException {}
