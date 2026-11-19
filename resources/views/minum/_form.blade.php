@php
    $isEdit  = isset($sale) && $sale;
    $formId  = 'fm-' . ($isEdit ? $sale->id : 'new');
    $curItem = old('item_name', $isEdit ? $sale->item_name : array_key_first($prices));
    $curPrice = $isEdit && $sale->item_name === $curItem ? $sale->price : ($prices[$curItem] ?? 0);
    $options = $prices;
    if ($isEdit && ! isset($options[$sale->item_name])) {
        $options[$sale->item_name] = (int) $sale->price; // barang lama sebelum ada dropdown
    }
@endphp
<form id="{{ $formId }}" method="post"
      action="{{ $isEdit ? route('minum.update', $sale->id) : route('minum.store') }}"
      data-prices='@json($options)'>
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label" for="{{ $formId }}-date">Tanggal</label>
            <input id="{{ $formId }}-date" type="date" name="date" class="form-control form-control-sm" required
                   value="{{ old('date', $isEdit ? $sale->date->format('Y-m-d') : now()->format('Y-m-d')) }}">
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label" for="{{ $formId }}-item_name">Ukuran air minum</label>
            <select id="{{ $formId }}-item_name" name="item_name" class="form-select form-select-sm" required>
                @foreach ($options as $name => $price)
                    <option value="{{ $name }}" @selected($curItem === $name)>{{ $name }} ({{ \App\Support\Fmt::rp($price) }})</option>
                @endforeach
            </select>
            @error('item_name') <div class="auth-err">{{ $message }}</div> @enderror
        </div>
        <div class="col-4 col-md-2">
            <label class="form-label" for="{{ $formId }}-qty">Jumlah</label>
            <input id="{{ $formId }}-qty" type="number" name="qty" min="1" max="10000" class="form-control form-control-sm" required
                   value="{{ old('qty', $isEdit ? $sale->qty : 1) }}">
        </div>
        <div class="col-4 col-md-2">
            <label class="form-label" for="{{ $formId }}-price">Harga satuan</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text">Rp</span>
                <input id="{{ $formId }}-price" type="number" class="form-control" value="{{ $curPrice }}" readonly tabindex="-1"
                       title="Harga mengikuti tarif. Ubah lewat Atur tarif.">
            </div>
        </div>
        <div class="col-12 col-md-auto">
            <button class="btn btn-ink btn-sm px-4">{{ $isEdit ? 'Simpan perubahan' : 'Simpan' }}</button>
            @if ($isEdit)
                <a href="{{ route('minum.index', ['bulan' => $ym]) }}" class="btn btn-soft btn-sm px-3">Batal</a>
            @endif
        </div>
    </div>
</form>

<script>
(function () {
    var f = document.getElementById(@json($formId));
    var prices = JSON.parse(f.dataset.prices || '{}');
    var item = f.querySelector('[name=item_name]');
    var price = f.querySelector('#' + @json($formId . '-price'));
    // Harga satuan hanya tampilan; harga sebenarnya diambil server dari tarif.
    item.addEventListener('change', function () {
        if (prices[item.value] !== undefined) price.value = prices[item.value];
    });
})();
</script>
