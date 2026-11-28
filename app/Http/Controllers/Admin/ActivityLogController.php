<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $start = $filters['tanggal_mulai'] ?? null;
        $end = $filters['tanggal_selesai'] ?? null;

        if ($start !== null && $end !== null && $start > $end) {
            return back()->withErrors(['tanggal_selesai' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.']);
        }

        $search = trim($filters['search'] ?? '');
        $logs = ActivityLog::query()->with('user')
            ->when($filters['user_id'] ?? null, fn (Builder $query, int $userId) => $query->where('user_id', $userId))
            ->when($start !== null, fn (Builder $query) => $query->where('created_at', '>=', CarbonImmutable::parse($start, 'Asia/Jakarta')->startOfDay()->utc()))
            ->when($end !== null, fn (Builder $query) => $query->where('created_at', '<=', CarbonImmutable::parse($end, 'Asia/Jakarta')->endOfDay()->utc()))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('activity', 'like', "%{$search}%")
                        ->orWhere('subject_type', 'like', "%{$search}%")
                        ->orWhere('subject_id', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%"));
                });
            })
            ->latest('created_at')->paginate(25)->withQueryString();

        return view('admin.aktivitas.index', [
            'logs' => $logs,
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'nis', 'role']),
            'search' => $search,
            'userId' => $filters['user_id'] ?? '',
            'tanggalMulai' => $start ?? '',
            'tanggalSelesai' => $end ?? '',
        ]);
    }

    public function show(ActivityLog $activityLog): View
    {
        $activityLog->load('user');

        return view('admin.aktivitas.show', compact('activityLog'));
    }
}
