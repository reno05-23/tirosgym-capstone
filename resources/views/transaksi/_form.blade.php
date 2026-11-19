@php
    $isEdit   = isset($tx) && $tx;
    $formId   = 'f-' . ($isEdit ? $tx->id : 'new');
    $firstType = array_key_first($cfg['types']);
    $curType  = old('type', $isEdit ? $tx->type : $firstType);
    $defaultAmount = $prices[$curType] ?? null;
    $curAmount = old('amount', $isEdit ? $tx->amount : $defaultAmount);
    $curVariant = old('variant', $isEdit ? ($tx->variant ?? 'gym') : 'gym');
    $curQty = (int) old('qty', $isEdit ? ($tx->qty ?? 1) : 1);
    $curTrainer = old('trainer_id', $isEdit ? $tx->trainer_id : null);
    $curMethod = old('payment_method', $isEdit ? $tx->payment_method : 'cash');
    $curDate = old('date', $isEdit ? $tx->date->format('Y-m-d') : now()->format('Y-m-d'));
    $curMember = old('member_choice', $isEdit ? $tx->member_id : '');
@endphp

<form id="{{ $formId }}" method="post"
      action="{{ $isEdit ? route('transaksi.update', [$group, $tx->id]) : route('transaksi.store', $group) }}"
      data-prices='@json($prices)'
      data-members='@json($memberOptions ?? [])'
      data-member-id="{{ $isEdit ? $tx->member_id : '' }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif
    <input type="hidden" name="member_choice" value="{{ $curMember }}">

    <div class="row g-3 align-items-end">
        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label" for="{{ $formId }}-date">Tanggal</label>
            <input id="{{ $formId }}-date" type="date" name="date" class="form-control form-control-sm" value="{{ $curDate }}" required>
        </div>

        <div class="col-12 col-md-5 col-xl-2">
            <label class="form-label" for="{{ $formId }}-name">Nama client</label>
            <input id="{{ $formId }}-name" type="text" name="client_name" list="member-list" class="form-control form-control-sm"
                   maxlength="100" required autocomplete="off" value="{{ old('client_name', $isEdit ? $tx->client_name : '') }}">
            @if (isset($memberNames))
                <datalist id="member-list">
                    @foreach ($memberNames as $n)
                        <option value="{{ $n }}"></option>
                    @endforeach
                </datalist>
            @endif
        </div>

        <div class="col-12 member-pick" hidden role="group" aria-label="Nama ini sudah terdaftar"></div>

        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label" for="{{ $formId }}-phone">No. HP (opsional)</label>
            <input id="{{ $formId }}-phone" type="tel" name="phone" class="form-control form-control-sm" maxlength="30" inputmode="tel"
                   autocomplete="off" value="{{ old('phone', $isEdit ? ($tx->member->phone ?? '') : '') }}">
        </div>

        @if (count($cfg['types']) > 1)
            <div class="col-6 col-md-4 col-xl-2">
                <label class="form-label" for="{{ $formId }}-type">Paket</label>
                <select id="{{ $formId }}-type" name="type" class="form-select form-select-sm">
                    @foreach ($cfg['types'] as $key => $label)
                        <option value="{{ $key }}" @selected($curType === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @else
            <input type="hidden" name="type" value="{{ $firstType }}">
        @endif

        @if ($group === 'harian')
            <div class="col-6 col-md-4 col-xl-3">
                <label class="form-label" for="{{ $formId }}-variant">Jenis</label>
                <select id="{{ $formId }}-variant" name="variant" class="form-select form-select-sm">
                    <option value="gym" @selected($curVariant === 'gym')>Gym saja ({{ \App\Support\Fmt::rp($prices['harian_gym']) }})</option>
                    <option value="gym_pt" @selected($curVariant === 'gym_pt')>Gym + PT ({{ \App\Support\Fmt::rp($prices['harian_pt']) }})</option>
                </select>
            </div>
            <div class="col-6 col-md-4 col-xl-3">
                <label class="form-label" for="{{ $formId }}-qty">Jumlah orang</label>
                <div class="input-group input-group-sm">
                    <input id="{{ $formId }}-qty" type="number" name="qty" class="form-control" min="1" max="50" step="1" value="{{ $curQty }}" style="max-width: 90px; flex: 0 0 90px">
                    <span class="input-group-text flex-fill" id="{{ $formId }}-qty-total"></span>
                </div>
            </div>
        @else
            <div class="col-6 col-md-4 col-xl-2">
                <label class="form-label" for="{{ $formId }}-amount">Nominal pembayaran</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">Rp</span>
                    <input id="{{ $formId }}-amount" type="number" name="amount" class="form-control" min="1" max="100000000" step="1" value="{{ $curAmount }}"
                           @if ($defaultAmount !== null) readonly tabindex="-1" title="Nominal mengikuti tarif. Ubah lewat Atur tarif." @else required @endif>
                </div>
            </div>
        @endif

        @if ($group === 'bulanan')
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label" for="{{ $formId }}-period">Periode</label>
                <input id="{{ $formId }}-period" type="month" name="period" class="form-control form-control-sm" required
                       value="{{ old('period', $isEdit ? $tx->period : ($ym ?? now()->format('Y-m'))) }}">
            </div>
        @endif

        @if ($cfg['trainer'] !== 'none')
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label" for="{{ $formId }}-trainer">PT{{ $cfg['trainer'] === 'optional' ? ' (jika Gym + PT)' : '' }}</label>
                <select id="{{ $formId }}-trainer" name="trainer_id" class="form-select form-select-sm" @if ($cfg['trainer'] === 'required') required @endif>
                    <option value="">Pilih PT</option>
                    @foreach ($trainers as $t)
                        <option value="{{ $t->id }}" @selected((string) $curTrainer === (string) $t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="col-6 col-md-3 col-xl-2">
            <label class="form-label" for="{{ $formId }}-method">Metode bayar</label>
            <select id="{{ $formId }}-method" name="payment_method" class="form-select form-select-sm">
                <option value="cash" @selected($curMethod === 'cash')>Cash</option>
                <option value="transfer" @selected($curMethod === 'transfer')>Transfer</option>
            </select>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <label class="form-label" for="{{ $formId }}-note">Keterangan (opsional)</label>
            <input id="{{ $formId }}-note" type="text" name="note" class="form-control form-control-sm" maxlength="255"
                   value="{{ old('note', $isEdit ? $tx->note : '') }}">
        </div>

        <div class="col-12 col-xl-auto d-flex gap-2">
            <button class="btn btn-ink btn-sm px-4">{{ $isEdit ? 'Simpan perubahan' : 'Simpan pembayaran' }}</button>
            @if ($isEdit)
                <a href="{{ route('transaksi.index', ['group' => $group, 'bulan' => $ym]) }}" class="btn btn-soft btn-sm px-3">Batal</a>
            @endif
        </div>
    </div>
    @unless ($isEdit)
        <div class="form-text mt-2">Nama yang belum terdaftar otomatis masuk ke Data Member.</div>
    @endunless
</form>

<script>
(function () {
    var f = document.getElementById(@json($formId));
    if (!f) return;
    var prices = JSON.parse(f.dataset.prices || '{}');
    var type = f.querySelector('[name=type]');
    var amount = f.querySelector('[name=amount]');
    var variant = f.querySelector('[name=variant]');
    var trainer = f.querySelector('[name=trainer_id]');
    var qty = f.querySelector('[name=qty]');
    var qtyTotal = document.getElementById(@json($formId . '-qty-total'));

    // Nama sudah terdaftar -> pengguna wajib memilih: member yang sama atau orang lain (nama kembar)
    var nameIn = f.querySelector('[name=client_name]');
    var choice = f.querySelector('[name=member_choice]');
    var panel = f.querySelector('.member-pick');
    var members = [];
    try { members = JSON.parse(f.dataset.members || '[]'); } catch (e) {}
    var currentId = f.dataset.memberId ? parseInt(f.dataset.memberId, 10) : null;
    var picked = choice ? choice.value : '';
    var norm = function (s) { return (s || '').replace(/\s+/g, ' ').trim().toLowerCase(); };

    var hint = null;
    function setOther(on) {
        if (hint) hint.hidden = !on;
        // Pilih "orang lain" -> form tidak bisa disimpan sampai nama dibuat unik
        if (nameIn) nameIn.setCustomValidity(on ? 'Nama ini sudah dipakai member lain. Tambahkan pembeda pada nama.' : '');
    }

    function option(value, title, detail, checked) {
        var label = document.createElement('label');
        label.className = 'opt';
        var r = document.createElement('input');
        r.type = 'radio'; r.name = 'mc-' + f.id; r.value = value; r.required = true; r.checked = checked;
        r.addEventListener('change', function () {
            picked = value;
            choice.value = value === 'other' ? '' : value;
            setOther(value === 'other');
        });
        var box = document.createElement('span');
        var t = document.createElement('span'); t.className = 'fw-semibold'; t.textContent = title;
        box.appendChild(t);
        if (detail) { var d = document.createElement('span'); d.className = 'opt-detail'; d.textContent = detail; box.appendChild(d); }
        label.appendChild(r); label.appendChild(box);
        return label;
    }

    function renderMatches() {
        if (!nameIn || !choice || !panel) return;
        var q = norm(nameIn.value);
        var hits = q ? members.filter(function (m) { return norm(m.name) === q; }) : [];
        panel.textContent = '';
        nameIn.setCustomValidity('');

        if (!hits.length) { panel.hidden = true; choice.value = ''; picked = ''; return; }
        // Edit transaksi dengan nama yang sama & hanya satu member -> tidak perlu bertanya
        if (currentId && hits.length === 1 && hits[0].id === currentId) {
            panel.hidden = true; choice.value = String(currentId); picked = choice.value; return;
        }

        var ids = hits.map(function (m) { return String(m.id); });
        if (picked !== 'other' && ids.indexOf(picked) === -1) picked = '';
        choice.value = (picked === 'other') ? '' : picked;

        var head = document.createElement('div');
        head.className = 'member-pick-title';
        head.textContent = 'Nama "' + hits[0].name + '" sudah terdaftar. Ini siapa?';
        panel.appendChild(head);

        hits.forEach(function (m) {
            var parts = [m.phone || 'tanpa No. HP'];
            if (m.trainer) parts.push('PT ' + m.trainer);
            parts.push(m.last ? 'bayar terakhir ' + m.last : 'belum pernah bayar');
            panel.appendChild(option(String(m.id), hits.length > 1 ? 'Member lama #' + m.id : 'Member yang sama', parts.join(' · '), picked === String(m.id)));
        });
        panel.appendChild(option('other', 'Bukan dia, orang lain', 'Nama member harus unik, jadi tambahkan pembeda pada nama', picked === 'other'));

        hint = document.createElement('div');
        hint.className = 'member-pick-hint';
        hint.textContent = 'Ubah nama client menjadi unik, misalnya "' + hits[0].name + ' B." atau "' + hits[0].name + ' (Bekasi)", lalu simpan.';
        hint.hidden = picked !== 'other';
        panel.appendChild(hint);
        setOther(picked === 'other');
        panel.hidden = false;
    }
    if (nameIn) { nameIn.addEventListener('input', renderMatches); renderMatches(); }

    // Pilih paket -> nominal terisi otomatis dari tarif. Kolom terkunci kalau jenis itu punya tarif.
    if (type && amount) {
        type.addEventListener('change', function () {
            var p = prices[type.value];
            if (p !== undefined && p !== null) { amount.value = p; amount.readOnly = true; amount.required = false; }
            else { amount.readOnly = false; amount.required = true; }
        });
    }
    // Harian "Gym saja" tidak butuh PT
    if (variant && trainer) {
        var toggle = function () {
            trainer.disabled = (variant.value === 'gym');
            trainer.required = (variant.value === 'gym_pt');
            if (trainer.disabled) trainer.value = '';
            if (qty) {
                // Rombongan hanya untuk Gym saja
                qty.disabled = (variant.value === 'gym_pt');
                if (qty.disabled) qty.value = 1;
                var unit = variant.value === 'gym_pt' ? prices.harian_pt : prices.harian_gym;
                var n = parseInt(qty.value || 1, 10) || 1;
                if (qtyTotal) qtyTotal.textContent = (qty.disabled || n < 1) ? '' : '= Rp' + (n * unit).toLocaleString('id-ID');
            }
        };
        if (qty) qty.addEventListener('input', toggle);
        variant.addEventListener('change', toggle);
        toggle();
    }
})();
</script>
