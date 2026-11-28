<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\JadwalPiket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JadwalPiketController extends Controller
{
    public function index(): View
    {
        $sessions = JadwalPiket::query()
            ->select('sesi')
            ->selectRaw('MIN(nama_sesi) as nama_sesi')
            ->selectRaw('MIN(starts_at) as starts_at')
            ->selectRaw('MAX(ends_at) as ends_at')
            ->selectRaw("MAX(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) as masih_aktif")
            ->groupBy('sesi')->orderByDesc('starts_at')->paginate(20);

        $sessions->getCollection()->transform(function (object $session): object {
            $session->petugas = JadwalPiket::query()->with('user')
                ->where('sesi', $session->sesi)
                ->orderByRaw("CASE WHEN peran = 'penanggung_jawab' THEN 0 ELSE 1 END")
                ->get();

            return $session;
        });

        return view('admin.jadwal.index', [
            'sessions' => $sessions,
            'petugasAktif' => User::query()->where('role', 'petugas')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.jadwal.form', [
            'session' => null,
            'penanggungJawabId' => null,
            'pendampingIds' => [],
            'petugasAktif' => User::query()->where('role', 'petugas')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSchedule($request);
        $sessionKey = 'PIT-'.Str::upper((string) Str::uuid());

        $assignments = $this->saveSchedule($request, $validated, $sessionKey);

        return redirect()->route('admin.jadwal.index')->with('success', 'Jadwal piket berhasil dibuat untuk '.count($assignments).' Petugas.');
    }

    public function edit(string $sesi): View
    {
        $assignments = JadwalPiket::query()->with('user')->where('sesi', $sesi)->get();
        abort_if($assignments->isEmpty() || $assignments->every(fn (JadwalPiket $jadwal): bool => $jadwal->status !== 'aktif'), 404);
        $first = $assignments->first();

        return view('admin.jadwal.form', [
            'session' => $first,
            'penanggungJawabId' => $assignments->firstWhere('peran', 'penanggung_jawab')?->user_id,
            'pendampingIds' => $assignments->where('peran', 'pendamping')->where('status', 'aktif')->pluck('user_id')->all(),
            'petugasAktif' => User::query()->where('role', 'petugas')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, string $sesi): RedirectResponse
    {
        $validated = $this->validateSchedule($request);
        $assignments = $this->saveSchedule($request, $validated, $sesi);

        return redirect()->route('admin.jadwal.index')->with('success', 'Jadwal piket berhasil diperbarui untuk '.count($assignments).' Petugas.');
    }

    public function cancel(Request $request, string $sesi): RedirectResponse
    {
        DB::transaction(function () use ($request, $sesi): void {
            $assignments = JadwalPiket::query()->where('sesi', $sesi)->lockForUpdate()->get();
            abort_if($assignments->isEmpty(), 404);
            $before = $assignments->map(fn (JadwalPiket $jadwal): array => [
                'user_id' => $jadwal->user_id,
                'status' => $jadwal->status,
                'peran' => $jadwal->peran,
            ])->all();

            foreach ($assignments as $jadwal) {
                if ($jadwal->status === 'aktif') {
                    $jadwal->status = 'dibatalkan';
                    $jadwal->save();
                }
            }

            ActivityLog::record($request->user(), 'jadwal_piket_dibatalkan', $request, $assignments->first(), $before, [
                'sesi' => $sesi,
                'status' => 'dibatalkan',
            ]);
        });

        return redirect()->route('admin.jadwal.index')->with('success', 'Jadwal dibatalkan. Catatan jadwal dan transaksi sesi tetap tersimpan.');
    }

    /** @return array<string, mixed> */
    private function validateSchedule(Request $request): array
    {
        return $request->validate([
            'nama_sesi' => ['required', 'string', 'max:100'],
            'starts_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'ends_at' => ['required', 'date_format:Y-m-d\\TH:i', 'after:starts_at'],
            'penanggung_jawab_id' => ['required', 'integer', 'exists:users,id'],
            'pendamping_ids' => ['nullable', 'array'],
            'pendamping_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ]);
    }

    /** @param array<string, mixed> $validated
     * @return array<int, array{user_id: int, peran: string}>
     */
    private function saveSchedule(Request $request, array $validated, string $sesi): array
    {
        $startsAt = str_replace('T', ' ', $validated['starts_at']).':00';
        $endsAt = str_replace('T', ' ', $validated['ends_at']).':00';
        $penanggungJawabId = (int) $validated['penanggung_jawab_id'];
        $pendampingIds = array_map('intval', $validated['pendamping_ids'] ?? []);

        if (in_array($penanggungJawabId, $pendampingIds, true)) {
            throw ValidationException::withMessages([
                'pendamping_ids' => 'Petugas Penanggung Jawab Kas tidak boleh dipilih kembali sebagai pendamping.',
            ]);
        }

        $participants = [
            ['user_id' => $penanggungJawabId, 'peran' => 'penanggung_jawab'],
            ...array_map(fn (int $id): array => ['user_id' => $id, 'peran' => 'pendamping'], $pendampingIds),
        ];
        $participantIds = array_column($participants, 'user_id');

        return DB::transaction(function () use ($request, $validated, $sesi, $startsAt, $endsAt, $participants, $participantIds): array {
            $users = User::query()->whereIn('id', $participantIds)->orderBy('id')->lockForUpdate()->get();

            if ($users->count() !== count($participantIds) || $users->contains(fn (User $user): bool => $user->role !== 'petugas' || ! $user->is_active)) {
                throw ValidationException::withMessages([
                    'penanggung_jawab_id' => 'Semua penugasan harus memakai akun Petugas yang aktif.',
                ]);
            }

            $overlapQuery = JadwalPiket::query()->where('status', 'aktif')
                ->whereIn('user_id', $participantIds)
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt);

            if (JadwalPiket::query()->where('sesi', $sesi)->exists()) {
                $overlapQuery->where('sesi', '<>', $sesi);
            }

            if ($overlapQuery->exists()) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Salah satu Petugas sudah memiliki jadwal yang bertabrakan pada waktu tersebut.',
                ]);
            }

            $existing = JadwalPiket::query()->where('sesi', $sesi)->lockForUpdate()->get();
            $before = $existing->map(fn (JadwalPiket $jadwal): array => [
                'user_id' => $jadwal->user_id,
                'peran' => $jadwal->peran,
                'nama_sesi' => $jadwal->nama_sesi,
                'starts_at' => $jadwal->starts_at,
                'ends_at' => $jadwal->ends_at,
                'status' => $jadwal->status,
            ])->all();

            foreach ($existing as $jadwal) {
                $jadwal->status = 'dibatalkan';
                $jadwal->save();
            }

            $saved = [];

            foreach ($participants as $participant) {
                $jadwal = $existing->firstWhere('user_id', $participant['user_id']) ?? new JadwalPiket;
                $jadwal->fill([
                    'user_id' => $participant['user_id'],
                    'sesi' => $sesi,
                    'nama_sesi' => $validated['nama_sesi'],
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'peran' => $participant['peran'],
                    'status' => 'aktif',
                ])->save();
                $saved[] = $participant;
            }

            $after = JadwalPiket::query()->where('sesi', $sesi)->get()->map(fn (JadwalPiket $jadwal): array => [
                'user_id' => $jadwal->user_id,
                'peran' => $jadwal->peran,
                'nama_sesi' => $jadwal->nama_sesi,
                'starts_at' => $jadwal->starts_at,
                'ends_at' => $jadwal->ends_at,
                'status' => $jadwal->status,
            ])->all();

            ActivityLog::record($request->user(), $existing->isEmpty() ? 'jadwal_piket_dibuat' : 'jadwal_piket_diubah', $request, $existing->first(), $before, $after);

            return $saved;
        }, 3);
    }
}
