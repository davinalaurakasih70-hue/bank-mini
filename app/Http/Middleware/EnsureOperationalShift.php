<?php

namespace App\Http\Middleware;

use App\Models\JadwalPiket;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOperationalShift
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->isAdmin()) {
            return $next($request);
        }

        $nowJakarta = now('Asia/Jakarta')->format('Y-m-d H:i:s');
        $jadwal = JadwalPiket::query()
            ->where('user_id', $user?->id)
            ->activeAt($nowJakarta)
            ->first();

        if ($jadwal === null) {
            return redirect()->route('dashboard')->withErrors([
                'jadwal' => 'Anda sedang tidak memiliki jadwal piket aktif. Saat ini Anda hanya dapat melihat Dashboard.',
            ]);
        }

        $request->attributes->set('jadwal_piket_aktif', $jadwal);

        return $next($request);
    }
}
