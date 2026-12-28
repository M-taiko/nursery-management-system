<?php

namespace App\Services;

use App\Models\Child;

/** A child as just saved, with the guardian account typed in beside it, when one was. */
readonly class SavedChild
{
    public function __construct(
        public Child $child,
        public ?GuardianAccount $guardian,
    ) {}
}
