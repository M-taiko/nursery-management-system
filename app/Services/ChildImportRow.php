<?php

namespace App\Services;

/** One sheet row after it passed review: the child to create and how its guardian is settled. */
final class ChildImportRow
{
    public function __construct(
        public readonly int $sheetRow,
        public readonly array $child,
        /** An account that already holds this email, when there is one. */
        public readonly ?int $parentId,
        /** That account exists but holds no role in this nursery yet. */
        public readonly bool $parentNeedsRole,
        public readonly ?string $parentEmail,
        /** The account to create, when the email belongs to no one. Later siblings carry the email alone. */
        public readonly ?array $newParent,
    ) {}
}
