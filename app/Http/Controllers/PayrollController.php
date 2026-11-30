<?php

namespace App\Http\Controllers;

use App\Models\Incentive;
use App\Models\Trainer;
use App\Models\Transaction;
use App\Services\ReportService;
use App\Support\Fmt;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        $ym = Fmt::ym($request->query('bulan'));
        [$start, $end] = Fmt::monthRange($ym);
        
        $ptId = $request->integer('pt') ?: null;

        return view('penggajian.index', [
            'ym'      => $ym,
            'ptId'    => $ptId,
            'report'  => $reports->month($ym),
            'details' => Transaction::with('trainer')
                ->whereBetween('date', [$start, $end])
                ->where('trainer_share', '>', 0)
                ->when($ptId, fn ($q) => $q->where('trainer_id', $ptId))
                ->orderByDesc('date')->orderByDesc('id')
                ->paginate(Fmt::PER_PAGE)->withQueryString(),
            'trainers' => Trainer::where('is_active', true)->orderBy('name')->get(),
            'incentives' => Incentive::where('month', $ym)->pluck('amount', 'trainer_id'),
        ]);
    }

    public function saveIncentives(Request $request)
    {
        $v = $request->validate([
            'bulan'       => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'incentive'   => ['required', 'array'],
            'incentive.*' => ['nullable', 'integer', 'min:0'],
        ]);

        foreach ($v['incentive'] as $trainerId => $amount) {
            if (! Trainer::whereKey($trainerId)->exists()) {
                continue;
            }
            Incentive::updateOrCreate(
                ['trainer_id' => $trainerId, 'month' => $v['bulan']],
                ['amount' => (int) ($amount ?? 0)]
            );
        }

        return redirect()->route('penggajian.index', ['bulan' => $v['bulan']])
            ->with('ok', 'Insentif disimpan.');
    }
}
