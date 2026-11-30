<?php

namespace App\Http\Controllers;

use App\Models\Nasabah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NasabahPortalController extends Controller
{
    /**
     * Menampilkan riwayat mutasi transaksi milik nasabah yang sedang login.
     * Lengkap dengan nama Penjaga/Petugas Teller yang melayaninya.
     */
    public function mutasi(Request $request): View
    {
        $user = Auth::user();

        // Ambil data nasabah berdasarkan NIS user login
        $nasabah = Nasabah::with(['rekenings'])->where('nis', $user->nis)->firstOrFail();
        $rekening = $nasabah->rekenings()->first();

        // Ambil riwayat transaksi rekening ini beserta info petugas (user) yang melayani
        $transaksis = $rekening
            ? $rekening->transaksis()->with('user')->latest()->paginate(15)
            : collect();

        return view('nasabah-portal.mutasi', compact('user', 'nasabah', 'rekening', 'transaksis'));
    }

    /**
     * Menampilkan profil lengkap nasabah dan info rekeningnya.
     */
    public function profil(): View
    {
        $user = Auth::user();
        $nasabah = Nasabah::with('rekenings')->where('nis', $user->nis)->firstOrFail();
        $rekening = $nasabah->rekenings()->first();

        return view('nasabah-portal.profil', compact('user', 'nasabah', 'rekening'));
    }
}