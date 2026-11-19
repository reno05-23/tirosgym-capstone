<?php

namespace App\Http\Controllers;

use App\Models\DrinkSale;
use App\Models\Setting;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DrinkSaleController extends Controller
{
    public function index(Request $request)
    {
        $ym = Fmt::ym($request->query('bulan'));
        [$start, $end] = Fmt::monthRange($ym);

        $base   = DrinkSale::whereBetween('date', [$start, $end]);
        $totals = (clone $base)->toBase()->selectRaw('COUNT(*) AS n, COALESCE(SUM(qty),0) AS qty, COALESCE(SUM(total),0) AS total')->first();

        return view('minum.index', [
            'ym'    => $ym,
            'rows'  => $base->orderByDesc('date')->orderByDesc('id')->paginate(Fmt::PER_PAGE)->withQueryString(),
            'totals' => $totals,
            'prices' => $this->prices(),
            'rates'  => Setting::values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        DrinkSale::create($data);

        return redirect()->route('minum.index', ['bulan' => substr($data['date'], 0, 7)])
            ->with('ok', 'Penjualan ditambahkan.');
    }

    public function edit(DrinkSale $sale)
    {
        return view('minum.edit', ['sale' => $sale, 'ym' => $sale->date->format('Y-m'), 'prices' => $this->prices()]);
    }

    public function update(Request $request, DrinkSale $sale)
    {
        $data = $this->validated($request, $sale);
        $sale->update($data);

        return redirect()->route('minum.index', ['bulan' => substr($data['date'], 0, 7)])
            ->with('ok', 'Penjualan diperbarui.');
    }

    public function destroy(DrinkSale $sale)
    {
        $ym = $sale->date->format('Y-m');
        $sale->delete();

        return redirect()->route('minum.index', ['bulan' => $ym])->with('ok', 'Data dihapus.');
    }

    /** Harga per barang dari tarif saat ini: ['Air minum kecil' => 3000, ...] */
    private function prices(): array
    {
        $rates = Setting::values();

        return array_map(fn ($key) => (int) $rates[$key], DrinkSale::ITEMS);
    }

    /**
     * Harga tidak diisi user: diambil dari tarif (Atur tarif). Saat edit barang yang sama,
     * harga lama dipertahankan supaya data bulan lalu tidak berubah ketika tarif naik.
     */
    private function validated(Request $request, ?DrinkSale $existing): array
    {
        $prices  = $this->prices();
        $allowed = array_keys($prices);
        if ($existing) {
            $allowed[] = $existing->item_name; // barang lama (data sebelum dropdown) tetap boleh disimpan
        }

        $v = $request->validate([
            'date'      => ['required', 'date'],
            'item_name' => ['required', Rule::in($allowed)],
            'qty'       => ['required', 'integer', 'min:1', 'max:10000'],
        ], ['item_name.in' => 'Pilih ukuran air minum dari daftar.']);

        if ($existing && $existing->item_name === $v['item_name']) {
            $price    = (int) $existing->price;
            $category = $existing->category;
        } else {
            $price    = $prices[$v['item_name']];
            $category = DrinkSale::CATEGORY;
        }

        return [
            'date'      => $v['date'],
            'item_name' => $v['item_name'],
            'category'  => $category,
            'qty'       => (int) $v['qty'],
            'price'     => $price,
            'total'     => (int) $v['qty'] * $price,
        ];
    }
}
