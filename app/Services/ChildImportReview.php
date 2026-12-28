<?php

namespace App\Services;

/** What the review of an uploaded sheet found: the rows fit to import, and every problem by sheet row. */
final class ChildImportReview
{
    /** @param array<int, ChildImportRow> $rows @param array<int, array<string, string>> $errors sheet row => column header => message */
    public function __construct(
        public readonly array $rows,
        public readonly array $errors,
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function errorCount(): int
    {
        return array_sum(array_map('count', $this->errors));
    }
}
