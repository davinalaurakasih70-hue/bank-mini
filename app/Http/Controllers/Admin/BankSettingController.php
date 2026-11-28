<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BankSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BankSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'initialDeposit' => BankSetting::integer('initial_deposit_amount'),
            'minimumDeposit' => BankSetting::integer('minimum_deposit_amount'),
            'minimumBalance' => BankSetting::integer('minimum_balance_amount', 0),
            'dailyWithdrawalLimit' => BankSetting::integer('daily_withdrawal_limit_amount', 0),
            'reviewMonths' => BankSetting::integer('inactive_review_months', 6),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'initial_deposit_amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'minimum_deposit_amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'minimum_balance_amount' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'daily_withdrawal_limit' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'inactive_review_months' => ['required', 'integer', 'min:1', 'max:120'],
        ]);

        if ($validated['initial_deposit_amount'] < $validated['minimum_deposit_amount']) {
            return back()->withErrors([
                'initial_deposit_amount' => 'Setoran awal tidak boleh lebih kecil dari setoran minimal.',
            ])->withInput();
        }

        if ($validated['minimum_balance_amount'] > $validated['initial_deposit_amount']) {
            return back()->withErrors([
                'minimum_balance_amount' => 'Saldo minimal mengendap tidak boleh melebihi setoran awal.',
            ])->withInput();
        }

        $validated['daily_withdrawal_limit_amount'] = $validated['daily_withdrawal_limit'];
        unset($validated['daily_withdrawal_limit']);

        DB::transaction(function () use ($request, $validated): void {
            $before = BankSetting::query()->whereIn('key', array_keys($validated))
                ->pluck('value', 'key')->all();

            foreach ($validated as $key => $value) {
                BankSetting::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
            }

            ActivityLog::record($request->user(), 'pengaturan_bank_diubah', $request, after: $validated, before: $before);
        });

        return redirect()->route('admin.settings.edit')->with('success', 'Pengaturan Bank Mini berhasil disimpan.');
    }
}
