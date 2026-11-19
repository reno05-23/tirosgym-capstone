<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $ym = Fmt::ym($request->query('bulan'));
        [$start, $end] = Fmt::monthRange($ym);

        $base = Expense::whereBetween('date', [$start, $end]);

        return view('pengeluaran.index', [
            'ym'     => $ym,
            'totals' => (clone $base)->toBase()->selectRaw('COUNT(*) AS n, COALESCE(SUM(amount),0) AS amount')->first(),
            'rows'   => $base->orderByDesc('date')->orderByDesc('id')->paginate(Fmt::PER_PAGE)->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Expense::create($data);

        return redirect()->route('pengeluaran.index', ['bulan' => substr($data['date'], 0, 7)])
            ->with('ok', 'Pengeluaran ditambahkan.');
    }

    public function edit(Expense $expense)
    {
        return view('pengeluaran.edit', ['expense' => $expense, 'ym' => $expense->date->format('Y-m')]);
    }

    public function update(Request $request, Expense $expense)
    {
        $data = $this->validated($request);
        $expense->update($data);

        return redirect()->route('pengeluaran.index', ['bulan' => substr($data['date'], 0, 7)])
            ->with('ok', 'Pengeluaran diperbarui.');
    }

    public function destroy(Expense $expense)
    {
        $ym = $expense->date->format('Y-m');
        $expense->delete();

        return redirect()->route('pengeluaran.index', ['bulan' => $ym])->with('ok', 'Data dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'date'        => ['required', 'date'],
            'description' => ['required', 'string', 'max:150'],
            'amount'      => ['required', 'integer', 'min:1'],
            'category'    => ['required', Rule::in(array_keys(Expense::CATEGORIES))],
        ]);
    }
}
