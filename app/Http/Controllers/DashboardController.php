<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\ReportService;
use App\Support\Fmt;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        $ym = Fmt::ym($request->query('bulan'));
        [$start, $end] = Fmt::monthRange($ym);
        $year = (int) substr($ym, 0, 4);

        return view('dashboard', [
            'ym'         => $ym,
            'year'       => $year,
            'report'     => $reports->month($ym),
            'prev'       => $reports->month(Fmt::addMonths($ym, -1)),
            'yearIncome' => $reports->incomeByMonth($year),
            'daily'      => $reports->daily($ym),
            'recent'     => Transaction::with('trainer')
                ->whereBetween('date', [$start, $end])
                ->orderByDesc('date')->orderByDesc('id')
                ->limit(7)->get(),
        ]);
    }
}
