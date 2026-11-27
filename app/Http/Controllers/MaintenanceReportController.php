<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMaintenanceReportRequest;
use App\Http\Requests\UpdateMaintenanceReportRequest;
use App\Models\Building;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceCategory;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceStatusHistory;
use App\Models\Room;
use App\Models\User;
use App\Notifications\MaintenanceReportNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MaintenanceReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $query = MaintenanceReport::with(['category', 'building', 'room', 'reporter', 'assignedUser'])
            ->latest();

        if ($user->hasRole('admin')) {
            // Admin sees all reports
        } else {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->byStatus($request->status);
        }
        if ($request->filled('priority')) {
            $query->byPriority($request->priority);
        }
        if ($request->filled('category_id')) {
            $query->byCategoryId($request->category_id);
        }
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        $reports = $query->paginate(15)->withQueryString();
        $categories = MaintenanceCategory::active()->orderBy('name')->get();

        return view('maintenance-reports.index', compact('reports', 'categories'));
    }

    public function create(): View
    {
        Gate::authorize('create', MaintenanceReport::class);

        $buildings = Building::with(['rooms' => fn ($q) => $q->where('is_active', true)->orderBy('name')->get()])
            ->orderBy('name')
            ->get();
        $rooms = Room::where('is_active', true)->orderBy('name')->get();
        $categories = MaintenanceCategory::active()->orderBy('name')->get();

        return view('maintenance-reports.create', compact('buildings', 'rooms', 'categories'));
    }

    public function store(StoreMaintenanceReportRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $report = MaintenanceReport::createAtomic(array_merge($validated, [
            'user_id' => $user->id,
        ]));

        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $path = $photo->store('maintenance-photos', 'public');
                MaintenanceAttachment::create([
                    'maintenance_report_id' => $report->id,
                    'type' => 'damage_photo',
                    'file_name' => $photo->getClientOriginalName(),
                    'file_path' => $path,
                    'file_size' => $photo->getSize(),
                    'mime_type' => $photo->getMimeType(),
                    'uploaded_by' => $user->id,
                ]);
            }
        }

        $report->refresh();

        // Notify admins
        $actorName = $user->name;
        User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))
            ->each(function (User $admin) use ($report, $actorName): void {
                $admin->notify((new MaintenanceReportNotification(
                    $report,
                    'created',
                    'Laporan Kerusakan Dibuat',
                    "{$actorName} membuat laporan baru: {$report->title} di {$report->room->name}.",
                    $actorName,
                ))->afterCommit());
            });

        session()->flash('success', 'Laporan kerusakan berhasil dikirim.');

        return redirect()->route('maintenance-reports.show', $report);
    }

    public function show(MaintenanceReport $maintenance_report): View
    {
        Gate::authorize('view', $maintenance_report);

        $maintenance_report->load([
            'category', 'building', 'room', 'reporter', 'assignedUser',
            'attachments' => fn ($q) => $q->orderByDesc('created_at'),
            'statusHistories' => fn ($q) => $q->with('user')->orderByDesc('created_at'),
        ]);

        return view('maintenance-reports.show', compact('maintenance_report'));
    }

    public function update(UpdateMaintenanceReportRequest $request, MaintenanceReport $maintenance_report): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $oldStatus = $maintenance_report->status;
        $newStatus = $validated['status'];

        $changes = [];
        if (isset($validated['priority']) && $validated['priority'] !== $maintenance_report->priority) {
            $changes[] = "Prioritas diubah ke {$validated['priority']}.";
        }
        if (isset($validated['assigned_to']) && $validated['assigned_to'] !== $maintenance_report->assigned_to) {
            $changes[] = 'Petugas penanggung jawab diubah.';
        }
        if ($validated['rejection_reason'] ?? null) {
            $changes[] = "Alasan penolakan: {$validated['rejection_reason']}";
        }
        if ($validated['resolution_notes'] ?? null) {
            $changes[] = "Catatan hasil: {$validated['resolution_notes']}";
        }

        $maintenance_report->update([
            'status' => $newStatus,
            'priority' => $validated['priority'] ?? $maintenance_report->priority,
            'assigned_to' => $validated['assigned_to'] ?? $maintenance_report->assigned_to,
            'rejection_reason' => $validated['rejection_reason'] ?? null,
            'resolution_notes' => $validated['resolution_notes'] ?? null,
            'resolved_at' => $newStatus === 'completed' ? now() : null,
        ]);

        MaintenanceStatusHistory::create([
            'maintenance_report_id' => $maintenance_report->id,
            'user_id' => $user->id,
            'from_status' => $oldStatus,
            'to_status' => $newStatus,
            'note' => implode("\n", $changes),
        ]);

        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $path = $photo->store('maintenance-photos', 'public');
                MaintenanceAttachment::create([
                    'maintenance_report_id' => $maintenance_report->id,
                    'type' => 'repair_documentation',
                    'file_name' => $photo->getClientOriginalName(),
                    'file_path' => $path,
                    'file_size' => $photo->getSize(),
                    'mime_type' => $photo->getMimeType(),
                    'uploaded_by' => $user->id,
                ]);
            }
        }

        $maintenance_report->refresh();
        $this->dispatchNotifications($maintenance_report, $user, $oldStatus, $newStatus);

        session()->flash('success', 'Laporan berhasil diperbarui.');

        return redirect()->route('maintenance-reports.show', $maintenance_report);
    }

    public function destroy(MaintenanceReport $maintenance_report): RedirectResponse
    {
        Gate::authorize('delete', $maintenance_report);

        $maintenance_report->attachments()->each(function (MaintenanceAttachment $attachment): void {
            Storage::disk('public')->delete($attachment->file_path);
        });
        $maintenance_report->delete();

        session()->flash('success', 'Laporan berhasil dihapus.');

        return redirect()->route('maintenance-reports.index');
    }

    private function dispatchNotifications(MaintenanceReport $report, User $actor, string $oldStatus, string $newStatus): void
    {
        $actions = [
            'verified' => ['action_type' => 'verified', 'title' => 'Laporan Terverifikasi', 'msg' => "Laporan {$report->report_number} Anda telah diverifikasi."],
            'rejected' => ['action_type' => 'rejected', 'title' => 'Laporan Ditolak', 'msg' => "Laporan {$report->report_number} Anda ditolak: {$report->rejection_reason}"],
            'being_inspected' => ['action_type' => 'inspected', 'title' => 'Sedang Diperiksa', 'msg' => "Laporan {$report->report_number} sedang diperiksa petugas."],
            'awaiting_repair' => ['action_type' => 'awaiting_repair', 'title' => 'Menunggu Perbaikan', 'msg' => "Laporan {$report->report_number} siap untuk diperbaiki."],
            'being_repaired' => ['action_type' => 'repaired', 'title' => 'Sedang Diperbaiki', 'msg' => "Laporan {$report->report_number} sedang dalam proses perbaikan."],
            'completed' => ['action_type' => 'completed', 'title' => 'Perbaikan Selesai', 'msg' => "Laporan {$report->report_number} telah selesai diperbaiki."],
        ];

        $notif = $actions[$newStatus] ?? null;
        if (! $notif) {
            return;
        }

        // Notify reporter (if not same person)
        if ($report->user_id !== $actor->id && $report->reporter) {
            $report->reporter->notify(
                (new MaintenanceReportNotification(
                    $report,
                    $notif['action_type'],
                    $notif['title'],
                    $notif['msg'],
                    $actor->name,
                ))->afterCommit()
            );
        }

        // Notify assigned petugas
        if ($report->assigned_to && $report->assigned_to !== $actor->id) {
            $assignedUser = User::find($report->assigned_to);
            if ($assignedUser && in_array($newStatus, ['being_inspected', 'awaiting_repair', 'being_repaired', 'completed'])) {
                $assignedUser->notify(
                    (new MaintenanceReportNotification(
                        $report,
                        $notif['action_type'],
                        $notif['title'],
                        $notif['msg'],
                        $actor->name,
                    ))->afterCommit()
                );
            }
        }

        // Notify all admins
        User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))
            ->where('id', '!=', $actor->id)
            ->each(function (User $admin) use ($report, $notif, $actor): void {
                $admin->notify(
                    (new MaintenanceReportNotification(
                        $report,
                        $notif['action_type'],
                        $notif['title'],
                        $notif['msg'],
                        $actor->name,
                    ))->afterCommit()
                );
            });
    }
}
