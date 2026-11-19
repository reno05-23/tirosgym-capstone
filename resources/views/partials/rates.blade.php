{{-- Tarif & bagi hasil untuk satu menu. Param: $group, $rates --}}
@php
    $spec = [
        'paket' => [
            'Harga paket' => [['price_paket_8', 'Paket 8x', 'Rp'], ['price_paket_16', 'Paket 16x', 'Rp'], ['price_paket_20', 'Paket 20x', 'Rp']],
            'Bagi hasil'  => [['paket_trainer_pct', 'PT', '%'], ['paket_maintenance_pct', 'Perawatan alat', '%'], ['paket_electricity_pct', 'Listrik', '%']],
        ],
        'bulanan' => [
            'Harga'      => [['price_bulanan', 'Regular bulanan', 'Rp']],
            'Bagi hasil' => [['bulanan_maintenance_pct', 'Perawatan alat', '%'], ['bulanan_electricity_pct', 'Listrik', '%']],
        ],
        'harian' => [
            'Harga'      => [['price_harian_gym', 'Gym saja', 'Rp'], ['price_harian_pt', 'Gym + PT', 'Rp']],
            'Bagi hasil' => [['harian_pt_fee', 'Bagian PT (Gym + PT)', 'Rp'], ['harian_maintenance_pct', 'Perawatan alat', '%'], ['harian_electricity_pct', 'Listrik', '%']],
        ],
        'keliling' => [
            'Bagi hasil' => [['keliling_trainer_pct', 'PT', '%']],
        ],
        'minum' => [
            'Harga air minum' => [['price_minum_kecil', 'Ukuran kecil', 'Rp'], ['price_minum_besar', 'Ukuran besar', 'Rp']],
        ],
    ];
    $remainLabel = [
        'paket'    => 'Sisa untuk gym',
        'bulanan'  => 'Sisa untuk gym',
        'harian'   => 'Sisa untuk gym (dari bagian di luar PT)',
        'keliling' => 'Sisa untuk Tiros Management',
    ][$group] ?? '';
    $keys    = \App\Http\Controllers\RateController::KEYS[$group];
    $pctKeys = array_values(array_filter($keys, fn ($k) => str_ends_with($k, '_pct')));
    $sum     = array_sum(array_map(fn ($k) => (int) old($k, $rates[$k]), $pctKeys));
@endphp

<div id="rates" class="collapse {{ $errors->hasAny($keys) ? 'show' : '' }} mb-3 no-print">
    <form method="post" action="{{ route('tarif.update', $group) }}" class="rates-panel">
        @csrf
        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
            <div>
                <div style="font-family: var(--font-display); font-weight: 600; font-size: 17px">Tarif dan bagi hasil</div>
                <div class="panel-sub">Perubahan hanya berlaku untuk data baru atau yang diedit; data lama tidak berubah.</div>
            </div>
            <button type="button" class="icon-btn" data-bs-toggle="collapse" data-bs-target="#rates" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="row g-4">
            @foreach ($spec[$group] as $title => $fields)
                <div class="col-md-6">
                    <div class="sect">{{ $title }}</div>
                    <div class="row g-2">
                        @foreach ($fields as [$key, $label, $unit])
                            <div class="{{ count($fields) === 3 ? 'col-6 col-lg-4' : 'col-6' }}">
                                <label class="form-label" for="rate-{{ $key }}">{{ $label }}</label>
                                <div class="input-group input-group-sm">
                                    @if ($unit === 'Rp') <span class="input-group-text">Rp</span> @endif
                                    <input id="rate-{{ $key }}" type="number" min="0" step="1" name="{{ $key }}" required class="form-control"
                                           value="{{ old($key, $rates[$key]) }}" @if ($unit === '%') data-pct max="100" @endif>
                                    @if ($unit === '%') <span class="input-group-text">%</span> @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if ($title === 'Bagi hasil')
                        <div class="kv mt-3"><span class="k">{{ $remainLabel }}</span><span class="v" id="rate-remain">{{ 100 - $sum }}%</span></div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-3"><button class="btn btn-ink btn-sm px-4">Simpan tarif</button></div>
    </form>
</div>

<script>
(function () {
    var box = document.getElementById('rates');
    var out = document.getElementById('rate-remain');
    if (!box || !out) return;
    var inputs = box.querySelectorAll('[data-pct]');
    var update = function () {
        var s = 0;
        inputs.forEach(function (i) { s += parseInt(i.value || 0, 10) || 0; });
        out.textContent = (100 - s) + '%';
        out.style.color = s > 100 ? 'var(--bad)' : '';
    };
    inputs.forEach(function (i) { i.addEventListener('input', update); });
})();
</script>
