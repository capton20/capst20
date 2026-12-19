@props(['status'])

@php
    $colors = [
        'menunggu' => 'bg-amber-100 text-amber-900',
        'dikonfirmasi' => 'bg-emerald-100 text-emerald-800',
        'ditolak' => 'bg-rose-100 text-rose-800',
        'dibatalkan' => 'bg-stone-200 text-stone-700',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap ' . ($colors[$status] ?? 'bg-stone-100 text-stone-700')]) }}>
    {{ \App\Models\Reservation::STATUSES[$status] ?? ucfirst($status) }}
</span>
