<?php

declare(strict_types=1);

namespace App\Domain\Task\ValueObjects;

use App\Domain\Task\Exceptions\InvalidTaskTitle;

/**
 * A task title: trimmed, not empty, at most 200 characters.
 */
final readonly class TaskTitle
{
    public const MAX_LENGTH = 200;

    private function __construct(public string $value) {}

    public static function fromString(string $value): self
    {
        $value = trim($value);

        if ($value === '') {
            throw InvalidTaskTitle::empty();
        }

        if (mb_strlen($value) > self::MAX_LENGTH) {
            throw InvalidTaskTitle::tooLong(self::MAX_LENGTH);
        }

        return new self($value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
