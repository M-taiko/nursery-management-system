<?php

namespace App\Auditing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Records created/updated/deleted actions to the audit log. Attach to models
 * whose changes operators must be able to trace (children, invoices, staff…).
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => AuditLogger::record('created', $model, [], $model->getAttributes()));

        static::updated(function (Model $model) {
            AuditLogger::record('updated', $model, $model->getOriginal(), $model->getChanges());
        });

        static::deleted(fn (Model $model) => AuditLogger::record('deleted', $model, $model->getOriginal(), []));
    }
}
