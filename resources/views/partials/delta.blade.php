{{-- Perubahan dibanding bulan lalu. Param: $cur, $prev, $good = 'up' | 'down' | 'none' --}}
@php
    $good = $good ?? 'up';
    if ((int) $cur === 0 && (int) $prev !== 0) {
        $text = 'belum ada data bulan ini'; $cls = 'flat'; $icon = ''; $prev = 0;
    } elseif ((int) $prev === 0) {
        $dir = 'flat'; $text = (int) $cur === 0 ? 'belum ada data' : 'bulan lalu belum ada data'; $cls = 'flat'; $icon = '';
    } else {
        $pct = (($cur - $prev) / $prev) * 100;
        $up = $pct > 0.05; $down = $pct < -0.05;
        $icon = $up ? 'bi-arrow-up-right' : ($down ? 'bi-arrow-down-right' : 'bi-dash');
        $cls = (! $up && ! $down) || $good === 'none' ? 'flat' : ((($up && $good === 'up') || ($down && $good === 'down')) ? 'good' : 'bad');
        $text = number_format(abs($pct), 1, ',', '.') . '%';
    }
@endphp
<span class="delta {{ $cls }}">@if ($icon)<i class="bi {{ $icon }}"></i>@endif {{ $text }}</span>
@if ((int) $prev !== 0) <span>dari bulan lalu</span> @endif
