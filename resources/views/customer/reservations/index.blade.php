<x-customer-layout title="Reservasi Saya">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div>
                <p class="text-sm text-stone-500">Layanan Mandiri / <span class="text-espresso font-medium">Reservasi</span></p>
                <h1 class="text-3xl font-extrabold text-espresso mt-1">Reservasi Saya</h1>
            </div>
            <a href="{{ route('reservations.create') }}" class="inline-flex items-center justify-center px-5 py-3 rounded-xl bg-espresso hover:bg-black text-white text-sm font-semibold">+ Buat Reservasi</a>
        </div>

        @forelse ($reservations as $reservation)
            <article class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-stone-200/70 flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="shrink-0 w-20 rounded-xl bg-stone-100 text-center py-3">
                    <span class="block text-xs font-semibold uppercase text-coffee-700">{{ $reservation->reserved_at->locale('id')->translatedFormat('M') }}</span>
                    <span class="block text-3xl font-extrabold text-espresso leading-none">{{ $reservation->reserved_at->format('d') }}</span>
                    <span class="block text-xs text-stone-500 mt-1">{{ $reservation->reserved_at->format('H:i') }}</span>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-reservation-status :status="$reservation->status" />
                        @if ($reservation->diningTable)
                            <span class="px-2.5 py-0.5 rounded-full bg-espresso text-white text-xs font-semibold">Meja {{ $reservation->diningTable->number }}</span>
                        @endif
                    </div>
                    <p class="mt-2 font-bold text-espresso">{{ $reservation->reserved_at->locale('id')->translatedFormat('l, d F Y') }} &bull; {{ $reservation->guests }} orang</p>
                    <p class="text-sm text-stone-600">a.n. {{ $reservation->contact_name }} ({{ $reservation->contact_phone }})</p>
                    @if ($reservation->note)
                        <p class="text-xs text-stone-500 mt-1">Catatan: {{ $reservation->note }}</p>
                    @endif
                    @if ($reservation->status_reason)
                        <p class="text-sm text-rose-800 mt-2">Alasan: {{ $reservation->status_reason }}</p>
                    @endif
                </div>
            </article>
        @empty
            <div class="bg-white rounded-2xl p-12 text-center shadow-sm border border-stone-200/70">
                <p class="text-stone-500 mb-5">Anda belum punya reservasi.</p>
                <a href="{{ route('reservations.create') }}" class="inline-block px-6 py-3 rounded-xl bg-espresso hover:bg-black text-white font-semibold">Buat Reservasi</a>
            </div>
        @endforelse
    </div>
</x-customer-layout>
