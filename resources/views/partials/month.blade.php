@use('App\Support\Fmt')
<form method="get" class="month-pill no-print" aria-label="Pilih bulan">
    @foreach (request()->except(['bulan', 'page']) as $k => $v)
        @if (is_scalar($v))
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endif
    @endforeach
    <a class="nav-btn" title="Bulan sebelumnya" aria-label="Bulan sebelumnya"
       href="{{ request()->fullUrlWithQuery(['bulan' => Fmt::addMonths($ym, -1), 'page' => null]) }}"><i class="bi bi-chevron-left"></i></a>
    <input type="month" name="bulan" value="{{ $ym }}" onchange="this.form.submit()" aria-label="Bulan">
    <a class="nav-btn" title="Bulan berikutnya" aria-label="Bulan berikutnya"
       href="{{ request()->fullUrlWithQuery(['bulan' => Fmt::addMonths($ym, 1), 'page' => null]) }}"><i class="bi bi-chevron-right"></i></a>
</form>
