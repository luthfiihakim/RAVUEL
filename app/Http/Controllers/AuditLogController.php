<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', AuditLog::class);

        $filters = $request->validate([
            'entity' => ['nullable', Rule::in([...array_keys(AuditLog::ENTITIES), 'auth'])],
            'action' => ['nullable', 'string', 'max:50'],
            'user_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $logs = AuditLog::query()
            ->with('user')
            ->when($filters['entity'] ?? null, function ($q, $entity) {
                $entity === 'auth'
                    ? $q->whereNull('auditable_type')
                    : $q->where('auditable_type', AuditLog::ENTITIES[$entity]);
            })
            ->when($filters['action'] ?? null, fn ($q, $value) => $q->where('action', $value))
            ->when($filters['user_id'] ?? null, fn ($q, $value) => $q->where('user_id', $value))
            ->when($filters['date_from'] ?? null, fn ($q, $value) => $q->where('created_at', '>=', \Illuminate\Support\Carbon::parse($value)->startOfDay()))
            ->when($filters['date_to'] ?? null, fn ($q, $value) => $q->where('created_at', '<=', \Illuminate\Support\Carbon::parse($value)->endOfDay()))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'filters' => $filters,
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
