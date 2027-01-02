<?php

declare(strict_types=1);

namespace JGelon\TestDataTool;

/** `claim(...)->next()` found no free object that matches. */
final class NoFreeObjectException extends TestDataToolException
{
    public function __construct(string $message = 'No free object matches.')
    {
        parent::__construct($message, 404);
    }
}
