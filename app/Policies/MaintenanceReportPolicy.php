<?php

namespace App\Policies;

use App\Models\MaintenanceReport;
use App\Models\User;

class MaintenanceReportPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MaintenanceReport $report): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->canManageLab($report->room)) {
            return true;
        }

        return $report->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['mahasiswa', 'dosen']);
    }

    public function update(User $user, MaintenanceReport $report): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->canManageLab($report->room) && $report->status !== 'completed') {
            return true;
        }

        return false;
    }

    public function delete(User $user, MaintenanceReport $report): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->canManageLab($report->room)) {
            return true;
        }

        return $report->user_id === $user->id && $report->status === 'pending_verification';
    }
}
