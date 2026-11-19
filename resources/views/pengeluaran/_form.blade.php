@php $isEdit = isset($expense) && $expense; @endphp
<form method="post" action="{{ $isEdit ? route('pengeluaran.update', $expense->id) : route('pengeluaran.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label" for="exp-date">Tanggal</label>
            <input id="exp-date" type="date" name="date" class="form-control form-control-sm" required
                   value="{{ old('date', $isEdit ? $expense->date->format('Y-m-d') : now()->format('Y-m-d')) }}">
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label" for="exp-description">Keterangan</label>
            <input id="exp-description" type="text" name="description" class="form-control form-control-sm" required maxlength="150"
                   value="{{ old('description', $isEdit ? $expense->description : '') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="exp-amount">Nominal</label>
            <input id="exp-amount" type="number" name="amount" min="1" class="form-control form-control-sm" required
                   value="{{ old('amount', $isEdit ? $expense->amount : '') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="exp-category">Kategori</label>
            @php $cur = old('category', $isEdit ? $expense->category : 'umum'); @endphp
            <select id="exp-category" name="category" class="form-select form-select-sm">
                @foreach (\App\Models\Expense::CATEGORIES as $key => $label)
                    <option value="{{ $key }}" @selected($cur === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-auto">
            <button class="btn btn-ink btn-sm px-4">{{ $isEdit ? 'Simpan perubahan' : 'Simpan' }}</button>
            @if ($isEdit)
                <a href="{{ route('pengeluaran.index', ['bulan' => $ym]) }}" class="btn btn-soft btn-sm px-3">Batal</a>
            @endif
        </div>
    </div>
</form>
