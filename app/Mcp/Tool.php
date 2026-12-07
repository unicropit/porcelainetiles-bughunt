<?php

namespace App\Mcp;

use App\Models\User;
use Closure;

/** One connector tool: its input schema, who may use it and the code that runs it. */
class Tool
{
    /**
     * @param  array<string, array>  $properties  JSON Schema of each argument
     * @param  list<string>  $required
     * @param  list<string>  $roles  team roles allowed to use it (same as the admin panel route)
     * @param  Closure(array, User): mixed  $handler
     */
    public function __construct(
        public string $name,
        public string $description,
        public array $properties,
        public array $required,
        public Closure $handler,
        public array $roles = [User::ROLE_ADMIN],
        public bool $readOnly = false,
        public bool $destructive = false,
        public bool $notifies = false,
    ) {}

    public static function read(string $name, string $description, array $properties, array $required, Closure $handler, array $roles = [User::ROLE_ADMIN, User::ROLE_SALES, User::ROLE_VIEWER]): self
    {
        return new self($name, $description, $properties, $required, $handler, $roles, readOnly: true);
    }

    public function allows(User $user): bool
    {
        return in_array($user->role, $this->roles, true);
    }

    public function definition(): array
    {
        return [
            'name' => $this->name,
            'title' => ucfirst(str_replace('_', ' ', $this->name)),
            'description' => $this->description,
            'inputSchema' => [
                'type' => 'object',
                'properties' => (object) $this->properties,
                'required' => $this->required,
                'additionalProperties' => false,
            ],
            'annotations' => [
                'readOnlyHint' => $this->readOnly,
                'destructiveHint' => $this->destructive,
                'idempotentHint' => $this->readOnly,
                'openWorldHint' => $this->notifies,
            ],
        ];
    }
}
