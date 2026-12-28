<?php

namespace App\Services;

/** What an import wrote: children, guardian accounts created, and children joined to accounts that already existed. */
final class ChildImportResult
{
    public function __construct(
        public readonly int $children,
        public readonly int $parentsCreated,
        public readonly int $childrenLinkedToExistingParent,
    ) {}
}
