<?php

namespace App\Services;

use App\Models\DrinkSale;
use App\Models\Expense;
use App\Models\Incentive;
use App\Models\Member;
use App\Models\Trainer;
use App\Models\Transaction;
use App\Support\Fmt;

/**
 * Menggantikan sheet PENGGAJIAN + REKAP di Excel.
 *
 * Definisi (disepakati):
 *   Total Kotor  = semua pemasukan (transaksi client + penjualan minum)
 *   Total Gaji   = bagian PT dari semua transaksi + insentif
 *   Total Bersih = Total Kotor - Total Gaji - semua Pengeluaran
 */
class ReportService
{
    public function month(string $ym): array
    {
        [$start, $end] = Fmt::monthRange($ym);

        $tx      = Transaction::whereBetween('date', [$start, $end])->get();
        $drink   = (int) DrinkSale::whereBetween('date', [$start, $end])->sum('total');
        $expense = Expense::whereBetween('date', [$start, $end])->get();
        $inc     = Incentive::where('month', $ym)->pluck('amount', 'trainer_id');

        $incomeByType = [];
        $memberByType = [];
        foreach (array_keys(Transaction::TYPE_LABELS) as $type) {
            $rows = $tx->where('type', $type);
            $incomeByType[$type] = (int) $rows->sum('amount');
            $memberByType[$type] = [
                'members'      => $rows->pluck('member_id')->filter()->unique()->count(),
                'transactions' => $rows->count(),
                'amount'       => $incomeByType[$type],
            ];
        }

        $incomeTx    = (int) $tx->sum('amount');
        $incomeTotal = $incomeTx + $drink;

        $trainers = [];
        $salaryTotal = 0;
        foreach (Trainer::orderBy('name')->get() as $t) {
            $mine     = $tx->where('trainer_id', $t->id);
            $paket    = (int) $mine->filter(fn ($x) => str_starts_with($x->type, 'paket'))->sum('trainer_share');
            $harian   = (int) $mine->where('type', 'harian')->sum('trainer_share');
            $keliling = (int) $mine->where('type', 'keliling')->sum('trainer_share');
            $insentif = (int) ($inc[$t->id] ?? 0);
            $total    = $paket + $harian + $keliling + $insentif;
            // Rincian asal gaji: per sumber, berapa client (orang), berapa transaksi (kali), dan berapa gajinya
            $breakdown = [];
            foreach ([
                'paket_8'  => '8x Sesi',
                'paket_16' => '16x Sesi',
                'paket_20' => '20x Sesi',
                'harian'   => 'Member Harian (Gym + PT)',
                'keliling' => 'Tiros Keliling',
            ] as $type => $label) {
                $rows = $mine->where('type', $type);
                if ($rows->isEmpty()) {
                    continue;
                }
                $breakdown[] = [
                    'label'     => $label,
                    'clients'   => $rows->map(fn ($x) => $x->member_id ?? 'n:' . $x->client_name)->unique()->count(),
                    'transaksi' => $rows->count(),
                    'gaji'      => (int) $rows->sum('trainer_share'),
                ];
            }

            if (! $t->is_active && $total === 0) {
                continue;
            }

            $salaryTotal += $total;
            $trainers[] = [
                'trainer'      => $t,
                'paket'        => $paket,
                'harian'       => $harian,
                'keliling'     => $keliling,
                'insentif'     => $insentif,
                'total'        => $total,
                'clients'      => $mine->pluck('member_id')->filter()->unique()->count(),
                'transactions' => $mine->count(),
                'revenue'      => (int) $mine->sum('amount'),
                'breakdown'    => $breakdown,
            ];
        }

        $maintenanceFund  = (int) $tx->sum('maintenance_share');
        $electricityFund  = (int) $tx->sum('electricity_share');
        $maintenanceSpent = (int) $expense->where('category', 'perawatan')->sum('amount');
        $electricitySpent = (int) $expense->where('category', 'listrik')->sum('amount');
        $expenseTotal     = (int) $expense->sum('amount');
        $gymShare         = (int) $tx->sum('gym_share');

        return [
            'ym'                  => $ym,
            'income_by_type'      => $incomeByType,
            'income_tx'           => $incomeTx,
            'income_drink'        => $drink,
            'income_total'        => $incomeTotal,            // Total Kotor
            'trainer_share'       => (int) $tx->sum('trainer_share'),
            'gym_income'          => $gymShare + $drink,      // Pemasukan bersih gym (sebelum pengeluaran)
            'management_share'    => (int) $tx->sum('management_share'),
            'maintenance_fund'    => $maintenanceFund,
            'maintenance_spent'   => $maintenanceSpent,
            'maintenance_balance' => $maintenanceFund - $maintenanceSpent,
            'electricity_fund'    => $electricityFund,
            'electricity_spent'   => $electricitySpent,
            'electricity_balance' => $electricityFund - $electricitySpent,
            'expense_total'       => $expenseTotal,
            'trainers'            => $trainers,
            'salary_total'        => $salaryTotal,
            'net'                 => $incomeTotal - $salaryTotal - $expenseTotal, // Total Bersih
            'members'             => [
                'total'   => Member::where(fn ($q) => $q->whereNull('joined_at')->orWhere('joined_at', '<=', $end))->count(),
                'new'     => Member::whereBetween('joined_at', [$start, $end])->count(),
                'active'  => $tx->pluck('member_id')->filter()->unique()->count(), // member yang membayar bulan ini
                'by_type' => $memberByType,
            ],
        ];
    }

    /** Ringkasan 12 bulan dalam satu tahun. @return array<int,array> */
    public function year(int $year): array
    {
        $rows = [];
        for ($m = 1; $m <= 12; $m++) {
            $rows[] = $this->month(sprintf('%04d-%02d', $year, $m));
        }

        return $rows;
    }

    /** Total kotor per bulan (12 angka, Jan..Des) untuk grafik. @return int[] */
    public function incomeByMonth(int $year): array
    {
        $from = sprintf('%04d-01-01', $year);
        $to   = sprintf('%04d-12-31', $year);
        $out  = array_fill(1, 12, 0);

        foreach (Transaction::whereBetween('date', [$from, $to])->get(['date', 'amount']) as $t) {
            $out[(int) $t->date->format('n')] += (int) $t->amount;
        }
        foreach (DrinkSale::whereBetween('date', [$from, $to])->get(['date', 'total']) as $d) {
            $out[(int) $d->date->format('n')] += (int) $d->total;
        }

        return array_values($out);
    }

    /** Pemasukan per tanggal dalam satu bulan untuk grafik. @return array{labels:int[],values:int[]} */
    public function daily(string $ym): array
    {
        [$start, $end] = Fmt::monthRange($ym);
        $days   = (int) substr($end, 8, 2);
        $values = array_fill(1, $days, 0);

        foreach (Transaction::whereBetween('date', [$start, $end])->get(['date', 'amount']) as $t) {
            $values[(int) $t->date->format('j')] += (int) $t->amount;
        }
        foreach (DrinkSale::whereBetween('date', [$start, $end])->get(['date', 'total']) as $d) {
            $values[(int) $d->date->format('j')] += (int) $d->total;
        }

        return ['labels' => range(1, $days), 'values' => array_values($values)];
    }
}
