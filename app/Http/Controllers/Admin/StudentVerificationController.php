<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentVerificationController
{
    /**
     * Defense-in-depth: verifikasi mahasiswa hanya untuk admin global,
     * meskipun middleware route pernah terlewat.
     */
    private function authorizeGlobalAdmin(): void
    {
        abort_unless(Auth::user()?->isGlobalAdmin() ?? false, 403, 'Unauthorized action.');
    }

    public function index(): View
    {
        $this->authorizeGlobalAdmin();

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
        $this->authorizeGlobalAdmin();

        // Only approve pending students
        if ($user->role?->slug !== 'mahasiswa') {
            abort(403, 'Hanya akun mahasiswa yang dapat diverifikasi.');
        }

        // Only approve pending users
        if ($user->is_verified !== null) {
            return redirect()->back()
                ->with('error', 'Akun ini sudah memiliki status verifikasi.');
        }

        // Preserve the password created during registration. Approval only changes
        // the verification status and never generates or overwrites credentials.
        DB::transaction(function () use ($user) {
            $user->update([
                'is_verified' => true,
                'verified_at' => now(),
                'approved_by' => Auth::id(),
            ]);
        });

        return redirect()->back()
            ->with('approval_success', true)
            ->with('student_name', $user->name)
            ->with('student_nim', $user->nim);
    }

    public function reject(User $user, Request $request): RedirectResponse
    {
        $this->authorizeGlobalAdmin();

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
