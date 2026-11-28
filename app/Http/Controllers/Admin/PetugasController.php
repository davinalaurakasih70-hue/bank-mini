<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\JadwalPiket;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PetugasController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim($validated['search'] ?? '');
        $petugas = User::query()->where('role', 'petugas')
            ->withCount('transaksis')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('kelas', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.petugas.index', compact('petugas', 'search'));
    }

    public function create(): View
    {
        return view('admin.petugas.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nis' => ['required', 'string', 'max:255', 'unique:users,nis', 'unique:users,username'],
            'kelas' => ['required', 'string', 'max:30'],
        ]);
        $passwordAwal = Str::random(16);

        $petugas = DB::transaction(function () use ($request, $validated, $passwordAwal): User {
            $petugas = User::create([
                'name' => trim($validated['name']),
                'username' => trim($validated['nis']),
                'nis' => trim($validated['nis']),
                'kelas' => trim($validated['kelas']),
                'role' => 'petugas',
                'is_active' => true,
                'must_change_password' => true,
                'password' => $passwordAwal,
            ]);

            ActivityLog::record($request->user(), 'petugas_dibuat', $request, $petugas, after: [
                'name' => $petugas->name,
                'nis' => $petugas->nis,
                'kelas' => $petugas->kelas,
            ]);

            return $petugas;
        });

        return redirect()->route('admin.petugas.show', $petugas)
            ->with('generatedCredentials', ['name' => $petugas->name, 'username' => $petugas->username, 'password' => $passwordAwal]);
    }

    public function show(User $petugas): View
    {
        abort_unless($petugas->role === 'petugas', 404);

        return view('admin.petugas.show', [
            'petugas' => $petugas,
            'activities' => ActivityLog::query()->where('user_id', $petugas->id)
                ->latest('created_at')->paginate(20)->withQueryString(),
            'jadwals' => $petugas->jadwalPikets()->latest('starts_at')->paginate(10, ['*'], 'jadwal_page'),
        ]);
    }

    public function edit(User $petugas): View
    {
        abort_unless($petugas->role === 'petugas', 404);

        return view('admin.petugas.edit', compact('petugas'));
    }

    public function update(Request $request, User $petugas): RedirectResponse
    {
        abort_unless($petugas->role === 'petugas', 404);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nis' => ['required', 'string', 'max:255', Rule::unique('users', 'nis')->ignore($petugas->id), Rule::unique('users', 'username')->ignore($petugas->id)],
            'kelas' => ['required', 'string', 'max:30'],
        ]);
        $before = $petugas->only(['name', 'nis', 'username', 'kelas']);
        $petugas->fill([
            'name' => trim($validated['name']),
            'nis' => trim($validated['nis']),
            'username' => trim($validated['nis']),
            'kelas' => trim($validated['kelas']),
        ])->save();
        ActivityLog::record($request->user(), 'petugas_diedit', $request, $petugas, $before, $petugas->only(array_keys($before)));

        return redirect()->route('admin.petugas.show', $petugas)->with('success', 'Data Petugas berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $petugas): RedirectResponse
    {
        abort_unless($petugas->role === 'petugas', 404);
        $passwordAwal = Str::random(16);
        $petugas->password = $passwordAwal;
        $petugas->must_change_password = true;
        $petugas->save();

        ActivityLog::record($request->user(), 'password_petugas_direset', $request, $petugas, after: [
            'must_change_password' => true,
        ]);

        return redirect()->route('admin.petugas.show', $petugas)
            ->with('generatedCredentials', ['name' => $petugas->name, 'username' => $petugas->username, 'password' => $passwordAwal]);
    }

    public function updateStatus(Request $request, User $petugas): RedirectResponse
    {
        abort_unless($petugas->role === 'petugas', 404);
        $validated = $request->validate(['status' => ['required', 'in:aktif,nonaktif']]);
        $active = $validated['status'] === 'aktif';

        DB::transaction(function () use ($request, $petugas, $active): void {
            $petugasTerkunci = User::query()->lockForUpdate()->findOrFail($petugas->id);
            $before = ['is_active' => $petugasTerkunci->is_active];
            $petugasTerkunci->is_active = $active;
            $petugasTerkunci->save();

            if (! $active) {
                $jadwals = JadwalPiket::query()->where('user_id', $petugasTerkunci->id)
                    ->where('status', 'aktif')->lockForUpdate()->get();

                foreach ($jadwals as $jadwal) {
                    $jadwalBefore = $jadwal->only(['status', 'peran', 'starts_at', 'ends_at']);
                    $jadwal->status = 'dibatalkan';
                    $jadwal->save();
                    ActivityLog::record($request->user(), 'jadwal_petugas_dibatalkan_akun_nonaktif', $request, $jadwal, $jadwalBefore, $jadwal->only(array_keys($jadwalBefore)));
                }
            }

            ActivityLog::record($request->user(), $active ? 'petugas_diaktifkan' : 'petugas_dinonaktifkan', $request, $petugasTerkunci, $before, ['is_active' => $active]);
        });

        return redirect()->route('admin.petugas.show', $petugas)->with('success', 'Status akun Petugas berhasil diperbarui.');
    }

    public function importForm(): View
    {
        return view('admin.petugas.import');
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate(['file' => ['required', 'file', 'max:5120']]);
        $file = $validated['file'];

        if (! in_array(strtolower($file->getClientOriginalExtension()), ['csv', 'txt'], true)) {
            return back()->withErrors(['file' => 'Gunakan berkas CSV atau TXT dengan kolom Nama, NIS, dan Kelas.']);
        }

        $handle = fopen($file->getRealPath(), 'rb');

        if ($handle === false) {
            return back()->withErrors(['file' => 'Berkas tidak dapat dibaca.']);
        }

        $successCount = 0;
        $failures = [];
        $credentials = [];
        $seenNis = [];
        $line = 0;

        try {
            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                $line++;
                $row = array_pad($row, 3, '');
                $name = trim((string) $row[0]);
                $nis = trim((string) $row[1]);
                $kelas = trim((string) $row[2]);

                if ($line === 1 && Str::lower(str_replace("\xef\xbb\xbf", '', $name)) === 'nama') {
                    continue;
                }

                if ($name === '' || $nis === '' || $kelas === '') {
                    $failures[] = ['baris' => $line, 'nis' => $nis, 'alasan' => 'Nama, NIS, dan Kelas wajib diisi.'];

                    continue;
                }

                if (mb_strlen($name) > 255 || mb_strlen($nis) > 255 || mb_strlen($kelas) > 30) {
                    $failures[] = ['baris' => $line, 'nis' => $nis, 'alasan' => 'Panjang salah satu nilai melebihi batas kolom.'];

                    continue;
                }

                if (isset($seenNis[$nis]) || User::query()->where('nis', $nis)->orWhere('username', $nis)->exists()) {
                    $failures[] = ['baris' => $line, 'nis' => $nis, 'alasan' => 'NIS sudah memiliki akun atau berulang di berkas.'];

                    continue;
                }
                $seenNis[$nis] = true;
                $passwordAwal = Str::random(16);

                try {
                    DB::transaction(function () use ($request, $name, $nis, $kelas, $passwordAwal, &$credentials): void {
                        $petugas = User::create([
                            'name' => $name,
                            'username' => $nis,
                            'nis' => $nis,
                            'kelas' => $kelas,
                            'role' => 'petugas',
                            'is_active' => true,
                            'must_change_password' => true,
                            'password' => $passwordAwal,
                        ]);
                        ActivityLog::record($request->user(), 'petugas_diimpor', $request, $petugas, after: [
                            'name' => $name,
                            'nis' => $nis,
                            'kelas' => $kelas,
                        ]);
                        $credentials[] = ['name' => $name, 'username' => $nis, 'password' => $passwordAwal];
                    });
                    $successCount++;
                } catch (QueryException) {
                    $failures[] = ['baris' => $line, 'nis' => $nis, 'alasan' => 'NIS atau username telah digunakan oleh akun lain.'];
                }
            }
        } finally {
            fclose($handle);
        }

        return redirect()->route('admin.petugas.index')->with('importResult', [
            'berhasil' => $successCount,
            'gagal' => count($failures),
            'failures' => $failures,
            'credentials' => $credentials,
        ]);
    }
}
