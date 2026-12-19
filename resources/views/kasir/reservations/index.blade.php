<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs text-stone-500">Kasir POS / Meja &amp; Reservasi / <span class="text-coffee-700 font-semibold">Kelola Reservasi</span></p>
            <h2 class="font-bold text-2xl text-stone-900 leading-tight mt-1">Kelola Reservasi</h2>
            <p class="text-sm text-stone-600 mt-1">Konfirmasi, tolak, atau batalkan reservasi pelanggan agar jadwal meja tetap rapi.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach (\App\Models\Reservation::STATUSES as $key => $label)
                    <a href="{{ route('kasir.reservations.index', array_filter(['status' => $key, 'date' => request('date')])) }}"
                       class="bg-white rounded-xl p-5 border shadow-sm transition {{ request('status') === $key ? 'border-coffee-700 ring-2 ring-coffee-200' : 'border-stone-200/80 hover:border-stone-300' }}">
                        <x-reservation-status :status="$key" />
                        <p class="mt-2"><span class="text-3xl font-extrabold text-stone-900">{{ $counts[$key] ?? 0 }}</span> <span class="text-sm text-stone-600">mulai hari ini</span></p>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('kasir.reservations.index') }}" class="bg-white p-4 rounded-xl border border-stone-200/80 shadow-sm flex flex-col sm:flex-row gap-3 sm:items-end">
                <div>
                    <label for="date" class="block text-xs font-semibold text-stone-600 mb-1">Tanggal</label>
                    <input id="date" type="date" name="date" value="{{ $date?->format('Y-m-d') }}" class="bg-stone-50 border border-stone-200 text-sm rounded-lg p-2.5 focus:ring-coffee-700 focus:border-coffee-700">
                </div>
                <div>
                    <label for="status" class="block text-xs font-semibold text-stone-600 mb-1">Status</label>
                    <select id="status" name="status" class="bg-stone-50 border border-stone-200 text-sm rounded-lg p-2.5 focus:ring-coffee-700 focus:border-coffee-700">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\Reservation::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-5 py-2.5 bg-espresso text-white text-sm font-semibold rounded-lg hover:bg-black transition">Tampilkan</button>
                @if (request()->hasAny(['date', 'status']))
                    <a href="{{ route('kasir.reservations.index') }}" class="px-4 py-2.5 bg-stone-100 text-stone-700 text-sm font-medium rounded-lg hover:bg-stone-200">Reset</a>
                @endif
                <p class="sm:ms-auto text-xs text-stone-500">{{ $date ? 'Menampilkan ' . $date->format('d/m/Y') : 'Menampilkan hari ini & yang akan datang' }}</p>
            </form>

            <div class="space-y-3">
                @forelse ($reservations as $reservation)
                    <article x-data="{ open: false }" class="bg-white rounded-xl p-5 border border-stone-200/80 shadow-sm">
                        <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                            <div class="shrink-0 w-20 rounded-lg bg-stone-100 text-center py-2">
                                <span class="block text-xs text-stone-500">{{ $reservation->reserved_at->format('d/m') }}</span>
                                <span class="block text-xl font-extrabold text-stone-900">{{ $reservation->reserved_at->format('H:i') }}</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-bold text-stone-900">{{ $reservation->contact_name }}</p>
                                    <x-reservation-status :status="$reservation->status" />
                                </div>
                                <p class="text-sm text-stone-600">
                                    {{ $reservation->guests }} orang &bull; Meja {{ $reservation->diningTable->number ?? '-' }}{{ $reservation->diningTable?->area ? ' (' . $reservation->diningTable->area . ')' : '' }}
                                    &bull; WA <span class="select-all">{{ $reservation->contact_phone }}</span>
                                </p>
                                @if ($reservation->note)
                                    <p class="text-xs text-stone-500 mt-1">Catatan: {{ $reservation->note }}</p>
                                @endif
                                @if ($reservation->status_reason)
                                    <p class="text-xs text-rose-700 mt-1">Alasan: {{ $reservation->status_reason }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @if ($reservation->status === 'menunggu')
                                    <form method="POST" action="{{ route('kasir.reservations.status', $reservation) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="dikonfirmasi">
                                        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold">Konfirmasi</button>
                                    </form>
                                @endif
                                @if (in_array($reservation->status, \App\Models\Reservation::ACTIVE, true))
                                    <button type="button" @click="open = !open" :aria-expanded="open" class="px-4 py-2 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-sm font-semibold">
                                        {{ $reservation->status === 'menunggu' ? 'Tolak / Batalkan' : 'Batalkan' }}
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if (in_array($reservation->status, \App\Models\Reservation::ACTIVE, true))
                            <form x-show="open" x-cloak method="POST" action="{{ route('kasir.reservations.status', $reservation) }}" class="mt-4 rounded-lg bg-rose-50 border border-rose-100 p-4 flex flex-col sm:flex-row gap-2">
                                @csrf
                                @method('PATCH')
                                <label for="status-{{ $reservation->id }}" class="sr-only">Tindakan</label>
                                <select id="status-{{ $reservation->id }}" name="status" class="bg-white border border-rose-200 text-sm rounded-lg p-2.5">
                                    @if ($reservation->status === 'menunggu')
                                        <option value="ditolak">Tolak</option>
                                    @endif
                                    <option value="dibatalkan">Batalkan</option>
                                </select>
                                <label for="reason-{{ $reservation->id }}" class="sr-only">Alasan</label>
                                <input id="reason-{{ $reservation->id }}" type="text" name="status_reason" maxlength="255" required placeholder="Alasan (dikirim ke pelanggan)"
                                       class="flex-1 bg-white border border-rose-200 text-sm rounded-lg p-2.5 focus:ring-rose-500 focus:border-rose-500">
                                <button type="submit" class="px-4 py-2.5 rounded-lg bg-rose-700 hover:bg-rose-800 text-white text-sm font-semibold">Simpan</button>
                            </form>
                        @endif
                    </article>
                @empty
                    <div class="bg-white rounded-xl p-12 border border-stone-200/80 text-center text-stone-500">Tidak ada reservasi pada filter ini.</div>
                @endforelse
            </div>

            @if ($reservations->hasPages())
                <div>{{ $reservations->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
