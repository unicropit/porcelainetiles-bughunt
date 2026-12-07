<?php

namespace App\Mcp;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/** Shared helpers for the tool groups in App\Mcp\Tools. */
abstract class ToolGroup
{
    public const ALL = [User::ROLE_ADMIN, User::ROLE_SALES, User::ROLE_VIEWER];

    public const SALES = [User::ROLE_ADMIN, User::ROLE_SALES];

    /** @return list<Tool> */
    abstract public static function tools(): array;

    /**
     * Finds a record by id, or by one of the given unique columns (slug, reference…).
     *
     * @template T of Model
     *
     * @param  class-string<T>  $class
     * @return T
     */
    protected static function find(string $class, mixed $ref, array $columns = [], array $with = []): Model
    {
        $label = strtolower(preg_replace('/(?<!^)[A-Z]/', ' $0', class_basename($class)));
        if ($ref === null || $ref === '') {
            throw new ToolError("Say which {$label} (id).");
        }

        $query = $class::query()->with($with);
        $model = is_numeric($ref) ? (clone $query)->find((int) $ref) : null;
        foreach ($columns as $column) {
            $model ??= (clone $query)->where($column, (string) $ref)->first();
        }

        return $model ?? throw new ToolError("No {$label} found for “{$ref}”. Use the list tool to find the id.");
    }

    /** Runs the admin panel action; see AdminCall. */
    protected static function call(User $user, string $controller, string $method, array $input = [], array $parameters = [], string $httpMethod = 'POST'): array
    {
        return AdminCall::run($user, $controller, $method, $input, $parameters, $httpMethod);
    }

    /** Current form values with the sent arguments on top, so update tools only change what was sent. */
    protected static function merge(array $current, array $args, array $keys): array
    {
        return array_merge($current, Arr::only($args, $keys));
    }

    /** Replaces file arguments (links / base64) with uploads. */
    protected static function files(array $input, array $keys): array
    {
        foreach ($keys as $key) {
            if (! empty($input[$key]) && is_string($input[$key])) {
                $input[$key] = Files::upload($input[$key], $key);
            } elseif (array_key_exists($key, $input) && empty($input[$key])) {
                unset($input[$key]);
            }
        }

        return $input;
    }

    /** Result of a write: the panel's message plus whatever the tool adds. */
    protected static function done(array $result, array $extra = []): array
    {
        return array_filter(['ok' => true, 'message' => $result['message'] ?? null, 'warnings' => $result['warnings'] ?? null], fn ($v) => $v !== null) + Present::plain($extra);
    }

    /** Id of the record a create action added (the newest one after $before). */
    protected static function created(string $class, int $before): ?Model
    {
        return $class::query()->where('id', '>', $before)->orderByDesc('id')->first();
    }

    protected static function maxId(string $class): int
    {
        return (int) $class::query()->max('id');
    }
}
