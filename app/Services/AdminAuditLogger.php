<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AdminAuditLogger
{
    public function log(
        string $action,
        ?Model $target = null,
        array $beforeState = [],
        array $afterState = [],
        array $metadata = []
    ): AdminAuditLog {
        $actor = Auth::user();

        return AdminAuditLog::query()->create([
            'actor_user_id' => $actor?->id,
            'actor_email' => $actor?->email,
            'action' => $action,
            'target_type' => $target ? $target::class : null,
            'target_id' => $target ? (string) $target->getKey() : null,
            'target_label' => $this->resolveTargetLabel($target),
            'before_state' => $beforeState === [] ? null : $beforeState,
            'after_state' => $afterState === [] ? null : $afterState,
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }

    private function resolveTargetLabel(?Model $target): ?string
    {
        if (! $target) {
            return null;
        }

        foreach (['name', 'email', 'submission_id', 'title'] as $field) {
            $value = $target->getAttribute($field);
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return null;
    }
}
