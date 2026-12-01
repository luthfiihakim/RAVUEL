<?php

namespace App\Models\Concerns;

use App\Support\AuditLogger;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            AuditLogger::model('created', $model, [], $model->getAttributes());
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            $old = [];

            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getRawOriginal($key);
            }

            AuditLogger::model('updated', $model, $old, $changes);
        });

        static::deleted(function ($model) {
            AuditLogger::model('deleted', $model, $model->getAttributes(), []);
        });
    }
}
