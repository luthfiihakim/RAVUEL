<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    private const HIDDEN = ['updated_at', 'created_at', 'password', 'remember_token'];

    public static function enabled(): bool
    {
        return ! app()->runningInConsole() || app()->runningUnitTests();
    }

    public static function model(string $action, Model $model, array $old, array $new): void
    {
        if (! self::enabled()) {
            return;
        }

        $old = self::clean($old);
        $new = self::clean($new);

        if ($action === 'updated' && $new === []) {
            return;
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }

    public static function event(string $action, ?int $userId, array $details = []): void
    {
        if (! self::enabled()) {
            return;
        }

        AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'new_values' => self::clean($details) ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }

    private static function clean(array $values): array
    {
        return array_diff_key($values, array_flip(self::HIDDEN));
    }
}
