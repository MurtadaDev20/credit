<?php

namespace App\Exceptions;

use InvalidArgumentException;

/** Carries the form field at fault and an Arabic message that can be shown as is. */
class InvalidInstallmentPlanException extends InvalidArgumentException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}
