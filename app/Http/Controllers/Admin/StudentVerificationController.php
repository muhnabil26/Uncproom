<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentVerificationController
{
    public function index(): View
    {
        $pendingUsers = User::pendingVerification()
            ->with('role')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $rejectedUsers = User::rejected()
            ->with('role')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.student-verifications.index', compact('pendingUsers', 'rejectedUsers'));
    }

    public function approve(User $user): RedirectResponse
    {
        // Authorization check
        $userModel = Auth::user();
        if (! $userModel->hasRole('admin')) {
            abort(403, 'Unauthorized action.');
        }

        // Only approve pending students
        if ($user->role?->slug !== 'mahasiswa') {
            abort(403, 'Hanya akun mahasiswa yang dapat diverifikasi.');
        }

        // Only approve pending users
        if ($user->is_verified !== null) {
            return redirect()->back()
                ->with('error', 'Akun ini sudah memiliki status verifikasi.');
        }

        // Generate secure temporary password
        $tempPassword = Str::random(16);
        $hashedPassword = \Hash::make($tempPassword);

        DB::transaction(function () use ($user, $hashedPassword) {
            $user->update([
                'is_verified' => true,
                'has_password' => true,
                'must_change_password' => true,
                'verified_at' => now(),
                'approved_by' => Auth::id(),
                'password' => $hashedPassword,
            ]);
        });

        return redirect()->back()
            ->with('approval_success', true)
            ->with('temp_password', $tempPassword)
            ->with('student_name', $user->name)
            ->with('student_nim', $user->nim);
    }

    public function reject(User $user, Request $request): RedirectResponse
    {
        // Authorization check
        $userModel = Auth::user();
        if (! $userModel->hasRole('admin')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        // Only reject pending students
        if ($user->role?->slug !== 'mahasiswa') {
            abort(403, 'Hanya akun mahasiswa yang dapat ditolak.');
        }

        DB::transaction(function () use ($user, $request) {
            $user->update([
                'is_verified' => false,
                'rejection_reason' => $request->input('reason'),
            ]);
        });

        return redirect()->back()
            ->with('status', 'rejected');
    }
}
