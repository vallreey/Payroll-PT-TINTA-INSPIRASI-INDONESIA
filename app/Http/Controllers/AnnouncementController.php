<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canManage = $user->hasPermission('announcements.manage');
        $announcements = Announcement::query()
            ->visibleTo($user)
            ->with(['creator.employee', 'department', 'departments'])
            ->latest()
            ->paginate(10);
        $departments = $canManage
            ? Department::query()->orderBy('nama_departemen')->get()
            : collect();

        $canManageRoles = $user->role === 'super_admin';

        return view('announcements.index', compact('announcements', 'canManage', 'canManageRoles', 'departments'));
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('announcements.manage'), 403);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:10000'],
            'target' => ['required', Rule::in(['all', 'department'])],
            'department_ids' => ['nullable', 'required_if:target,department', 'array', 'min:1'],
            'department_ids.*' => ['required', 'integer', 'distinct', 'exists:tbl_departemen,id_departemen'],
        ], [
            'department_ids.required_if' => 'Pilih minimal satu divisi untuk pengumuman ini.',
            'department_ids.array' => 'Pilihan divisi tidak valid.',
            'department_ids.min' => 'Pilih minimal satu divisi untuk pengumuman ini.',
            'department_ids.*.distinct' => 'Divisi yang sama tidak boleh dipilih lebih dari satu kali.',
            'department_ids.*.exists' => 'Salah satu divisi yang dipilih tidak lagi tersedia.',
        ]);
        $departmentIds = $data['target'] === 'department'
            ? array_values(array_unique(array_map('intval', $data['department_ids'])))
            : [];
        $primaryDepartmentId = $departmentIds[0] ?? null;

        DB::transaction(function () use ($data, $departmentIds, $primaryDepartmentId, $request, $notifications): void {
            $announcement = Announcement::create([
                'judul' => trim($data['judul']),
                'isi' => trim($data['isi']),
                'target' => $data['target'],
                'id_departemen' => $primaryDepartmentId,
                'dibuat_oleh' => $request->user()->id_pengguna,
            ]);
            $announcement->departments()->sync($departmentIds);

            $recipients = Employee::query()
                ->where('status', 'aktif')
                ->whereHas('user', fn ($query) => $query
                    ->where('status', 'aktif')
                    ->where('status_persetujuan', 'approved'))
                ->when($departmentIds !== [], fn ($query) => $query->whereIn('id_departemen', $departmentIds))
                ->with('user')
                ->get()
                ->pluck('user')
                ->filter(fn (?User $user) => $user !== null);

            $notifications->send(
                $recipients,
                'Pengumuman: '.$announcement->judul,
                $announcement->isi,
                'pengumuman',
                route('announcements.show', $announcement, false),
            );
        });

        return redirect()->route('announcements.index')->with('success', 'Pengumuman berhasil diterbitkan.');
    }

    public function show(Request $request, Announcement $announcement): View
    {
        $visibleAnnouncement = Announcement::query()
            ->visibleTo($request->user())
            ->with(['creator.employee', 'department', 'departments'])
            ->whereKey($announcement->getKey())
            ->firstOrFail();

        return view('announcements.show', compact('visibleAnnouncement'));
    }
}
