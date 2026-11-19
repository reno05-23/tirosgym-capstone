<?php

namespace App\Http\Controllers;

use App\Models\Trainer;
use App\Services\ReportService;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TrainerController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        $ym     = Fmt::ym($request->query('bulan'));
        $report = $reports->month($ym);

        $stats = [];
        foreach ($report['trainers'] as $row) {
            $stats[$row['trainer']->id] = $row;
        }

        return view('pt.index', [
            'ym'       => $ym,
            'trainers' => Trainer::withCount('members')->orderByDesc('is_active')->orderBy('name')->get(),
            'stats'    => $stats,
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'name'  => ['required', 'string', 'max:50', 'unique:trainers,name'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        Trainer::create(['name' => trim($v['name']), 'phone' => $v['phone'] ?? null, 'is_active' => true]);

        return redirect()->route('pt.index')->with('ok', 'PT ' . trim($v['name']) . ' ditambahkan.');
    }

    public function edit(Trainer $trainer)
    {
        return view('pt.edit', ['trainer' => $trainer]);
    }

    public function update(Request $request, Trainer $trainer)
    {
        $v = $request->validate([
            'name'  => ['required', 'string', 'max:50', Rule::unique('trainers', 'name')->ignore($trainer->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $trainer->update(['name' => trim($v['name']), 'phone' => $v['phone'] ?? null]);

        return redirect()->route('pt.index')->with('ok', 'Data PT diperbarui.');
    }

    public function toggle(Trainer $trainer)
    {
        $trainer->update(['is_active' => ! $trainer->is_active]);

        return redirect()->route('pt.index')
            ->with('ok', $trainer->is_active ? $trainer->name . ' diaktifkan.' : $trainer->name . ' dinonaktifkan. Riwayat gajinya tetap tersimpan.');
    }
}
