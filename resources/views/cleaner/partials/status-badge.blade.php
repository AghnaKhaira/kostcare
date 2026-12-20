@php
    $colors = [
        'menunggu' => 'bg-amber-100 text-amber-800 ring-amber-200',
        'dikerjakan' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'selesai' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'dibatalkan' => 'bg-red-100 text-red-800 ring-red-200',
    ];
    $labels = [
        'menunggu' => 'Diterima',
        'dikerjakan' => 'Sedang dikerjakan',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];
@endphp
<span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset {{ $colors[$status] ?? 'bg-slate-100 text-slate-700 ring-slate-200' }}">
    {{ $labels[$status] ?? $status }}
</span>
