<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Audit
{
    public static function record(string $action, Model $subject, array $changes = []): void
    {
        $log = new AuditLog;
        $log->user_id = Auth::id();
        $log->action = $action;
        $log->subject_type = class_basename($subject);
        $log->subject_id = $subject->getKey();
        $log->changes = $changes ?: null;
        $log->ip_address = request()->ip();
        $log->save();
    }
}
