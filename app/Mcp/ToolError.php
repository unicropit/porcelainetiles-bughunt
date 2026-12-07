<?php

namespace App\Mcp;

use RuntimeException;

/** A tool call the admin panel refused (validation, permissions, not found). Shown to the assistant, not logged as a crash. */
class ToolError extends RuntimeException
{
    /** @param  array<string, array<int, string>>  $errors  field => messages, as the admin form would show them */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
