<?php

namespace App\Http\Controllers\Auth;

use App\Models\MasterMahasiswa;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentRegistrationController
{
    /**
     * Program studi dropdown options keyed by fakultas.
     */
    private const PROGRAM_STUDI_OPTIONS = [
        'Matematika' => [
            'Matematika',
            'Matematika Terapan',
        ],
        'Bahasa Indonesia' => [
            'Bahasa dan Sastra Indonesia',
            'Pendidikan Bahasa Indonesia',
        ],
        'Informatika' => [
            'Sistem Informasi Geografis',
            'Multimedia',
            'Web Development',
            'Rekayasa Perangkat Lunak',
        ],
    ];

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'nama' => ['required', 'string', 'max:100'],
                'nim' => ['required', 'string', 'regex:/^\d{10}$/', 'max:10', 'unique:users,nim'],
                'fakultas' => ['required', 'string', 'max:50', function ($attribute, $value, $fail) {
                    if (! array_key_exists($value, self::PROGRAM_STUDI_OPTIONS)) {
                        $fail('Fakultas tidak valid. Pilih salah satu dari: '.implode(', ', array_keys(self::PROGRAM_STUDI_OPTIONS)));
                    }
                }],
                'program_studi' => ['nullable', 'string', 'max:100'],
                'phone' => ['nullable', 'string', 'max:20'],
                'password' => ['required', 'string', 'min:6', 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            if ($e->errors() && isset($e->errors()['nim'])) {
                return $this->rejectNim('NIM sudah terdaftar. Silakan gunakan NIM lain atau masuk ke akun Anda.', $request);
            }
            throw $e;
        }

        $masterMahasiswa = MasterMahasiswa::query()->where('nim', $validated['nim'])->first();

        if ($masterMahasiswa === null) {
            return $this->rejectNim('NIM tidak ditemukan pada data master mahasiswa UNCP. Periksa kembali NIM Anda.', $request);
        }

        if ($masterMahasiswa->status_mahasiswa === MasterMahasiswa::STATUS_BELUM_DIVERIFIKASI) {
            return $this->rejectNim('NIM Anda belum diverifikasi oleh admin. Silakan hubungi admin UNCP Room.', $request);
        }

        if (! $masterMahasiswa->isAktif()) {
            return $this->rejectNim('Status mahasiswa tidak aktif. Registrasi tidak dapat dilanjutkan.', $request);
        }

        if (User::query()->where('nim', $validated['nim'])->exists()) {
            return $this->rejectNim('NIM sudah digunakan akun lain. Silakan gunakan NIM lain atau masuk ke akun Anda.', $request);
        }

        // Informatika requires program_studi selection
        if ($validated['fakultas'] === 'Informatika' && empty($validated['program_studi'] ?? '')) {
            return back()
                ->withErrors(['program_studi' => 'Program studi wajib dipilih untuk fakultas Informatika.'])
                ->onlyInput(['nim', 'fakultas'])
                ->withInput($request->only(['nama', 'nim', 'fakultas']));
        }

        // Non-Informatika should not have program_studi filled (defensive guard)
        if ($validated['fakultas'] !== 'Informatika') {
            $validated['program_studi'] = null;
        }

        try {
            DB::transaction(function () use ($validated) {
                User::create([
                    'name' => $validated['nama'],
                    'email' => null,
                    'password' => Hash::make($validated['password']),
                    'role_id' => Role::where('slug', 'mahasiswa')->first()?->id ?? 3,
                    'nim' => $validated['nim'],
                    'fakultas' => $validated['fakultas'],
                    'program_studi' => $validated['program_studi'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'is_active' => true,
                    // Auto-approve: no admin intervention needed
                    'is_verified' => true,
                    'has_password' => true,
                    'must_change_password' => false,
                    'failed_login_attempts' => 0,
                ]);
            });
        } catch (QueryException $e) {
            // Duplicate NIM (race condition) — fall through to error response
            if ($this->isDuplicateKeyError($e)) {
                return $this->rejectNim('NIM sudah terdaftar. Silakan gunakan NIM lain atau masuk ke akun Anda.', $request);
            }
            throw $e;
        }

        return redirect()->route('login')
            ->with('success', 'Pendaftaran berhasil! Silakan masuk dengan NIM dan password yang telah dibuat.');
    }

    /**
     * Reject registration with a NIM-scoped validation error.
     */
    private function rejectNim(string $message, Request $request): RedirectResponse
    {
        return back()
            ->withErrors(['nim' => $message])
            ->onlyInput('nim')
            ->withInput($request->only(['nama', 'nim', 'fakultas']));
    }

    /** Check whether a QueryException is a unique-key violation on nim. */
    private function isDuplicateKeyError(QueryException $e): bool
    {
        $code = $e->getCode();

        // SQLite: "UNIQUE constraint failed" / code 23
        // MySQL: "Duplicate entry" / code 23000
        // PostgreSQL: "duplicate key value violates unique constraint" / code 23505
        return str_contains((string) $code, '23')
            || str_contains($e->getMessage(), 'UNIQUE')
            || str_contains($e->getMessage(), 'Duplicate entry');
    }
}
