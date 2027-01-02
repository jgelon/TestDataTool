<?php

declare(strict_types=1);

namespace JGelon\TestDataTool;

/** An object you have claimed: its values are visible, and it stays yours until you release it. */
final class ClaimedObject
{
    private bool $released = false;

    /**
     * @param  array<string, mixed>  $object  the object as the API returns it
     */
    public function __construct(private readonly ObjectsApi $objects, public readonly array $object) {}

    public function id(): int
    {
        return (int) $this->object['id'];
    }

    public function displayName(): string
    {
        return (string) ($this->object['display_name'] ?? '');
    }

    /**
     * The values by property name.
     *
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return $this->object['data'] ?? [];
    }

    /** One value, or the default when the property has none. */
    public function get(string $property, mixed $default = null): mixed
    {
        return $this->values()[$property] ?? $default;
    }

    /** Gives the object back so others can claim it. Safe to call twice. */
    public function release(): void
    {
        if ($this->released) {
            return;
        }

        $this->objects->release($this->id());
        $this->released = true;
    }
}
