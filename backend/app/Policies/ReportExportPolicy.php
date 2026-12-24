<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\ReportExport;
use App\Models\User;

class ReportExportPolicy
{
    public function download(User $user, ReportExport $report): bool
    {
        return $user->can($report->type->requiredPermission()->value)
            && ($report->user_id === $user->id || $user->hasRole(Role::SuperAdmin->value));
    }
}
