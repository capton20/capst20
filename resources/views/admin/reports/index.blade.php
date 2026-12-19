<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
            <div>
                <p class="text-xs text-stone-500">Admin Dashboard / <span class="text-coffee-700 font-semibold">Laporan</span></p>
                <h2 class="font-bold text-2xl text-stone-900 leading-tight mt-1">Laporan Penjualan, Pembayaran &amp; Reservasi</h2>
                <p class="text-sm text-stone-600 mt-1">Periode {{ $from->format('d/m/Y') }} &ndash; {{ $to->format('d/m/Y') }}</p>
            </div>
            <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="from" class="block text-xs font-semibold text-stone-600 mb-1">Dari</label>
                    <input id="from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="bg-white border border-stone-200 text-sm rounded-lg p-2 focus:ring-coffee-700 focus:border-coffee-700">
                </div>
                <div>
                    <label for="to" class="block text-xs font-semibold text-stone-600 mb-1">Sampai</label>
                    <input id="to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="bg-white border border-stone-200 text-sm rounded-lg p-2 focus:ring-coffee-700 focus:border-coffee-700">
                </div>
                <button type="submit" class="px-4 py-2 bg-espresso text-white text-sm font-semibold rounded-lg hover:bg-black">Terapkan</button>
                <div class="flex gap-1 text-xs">
                    <a href="{{ route('admin.reports.index', ['from' => today()->format('Y-m-d'), 'to' => today()->format('Y-m-d')]) }}" class="px-2.5 py-2 rounded-lg bg-stone-100 hover:bg-stone-200">Hari ini</a>
                    <a href="{{ route('admin.reports.index', ['from' => today()->subDays(6)->format('Y-m-d'), 'to' => today()->format('Y-m-d')]) }}" class="px-2.5 py-2 rounded-lg bg-stone-100 hover:bg-stone-200">7 hari</a>
                    <a href="{{ route('admin.reports.index') }}" class="px-2.5 py-2 rounded-lg bg-stone-100 hover:bg-stone-200">Bulan ini</a>
                </div>
            </form>
        </div>
    </x-slot>

    @php
        $rp = fn ($v) => 'Rp ' . number_format($v, 0, ',', '.');
        $maxDaily = max($chart->max('amount'), 1);
    @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Ringkasan utama -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl p-5 border border-stone-200/80 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Omzet (lunas)</p>
                    <p class="mt-2 text-2xl font-extrabold text-stone-900 tabular-nums">{{ $rp($revenue) }}</p>
                    <p class="text-xs text-stone-500">dari {{ $byMethod->sum('total') }} pembayaran berhasil</p>
                </div>
                <div class="bg-white rounded-xl p-5 border border-stone-200/80 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Jumlah Pesanan</p>
                    <p class="mt-2 text-2xl font-extrabold text-stone-900">{{ $sales['orders'] }}</p>
                    <p class="text-xs text-stone-500">{{ $sales['dine_in'] }} dine-in &bull; {{ $sales['takeaway'] }} takeaway &bull; {{ $sales['cancelled'] }} batal</p>
                </div>
                <div class="bg-white rounded-xl p-5 border border-stone-200/80 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Rata-rata per Pesanan</p>
                    <p class="mt-2 text-2xl font-extrabold text-stone-900 tabular-nums">{{ $rp($sales['orders'] ? $sales['value'] / $sales['orders'] : 0) }}</p>
                    <p class="text-xs text-stone-500">nilai pesanan {{ $rp($sales['value']) }}</p>
                </div>
                <div class="bg-white rounded-xl p-5 border border-stone-200/80 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Reservasi</p>
                    <p class="mt-2 text-2xl font-extrabold text-stone-900">{{ $reservations->sum('total') }}</p>
                    <p class="text-xs text-stone-500">{{ $reservations['dikonfirmasi']->total ?? 0 }} dikonfirmasi &bull; {{ $reservations['dikonfirmasi']->guests ?? 0 }} tamu</p>
                </div>
            </div>

            <!-- Grafik omzet harian -->
            <section class="bg-white rounded-xl p-6 border border-stone-200/80 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-stone-900">Omzet Harian</h3>
                    <span class="text-xs text-stone-500">Tertinggi {{ $rp($chart->max('amount')) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <div class="flex items-end gap-1.5 h-48 border-b border-stone-200" style="min-width: {{ $chart->count() * 28 }}px" role="img" aria-label="Grafik omzet harian">
                        @foreach ($chart as $point)
                            <div class="flex-1 h-full flex flex-col justify-end items-center group relative">
                                <div class="w-full rounded-t {{ $point['amount'] > 0 ? 'bg-coffee-600 group-hover:bg-coffee-800' : 'bg-stone-100' }}"
                                     style="height: {{ $point['amount'] > 0 ? max(4, $point['amount'] / $maxDaily * 100) : 2 }}%"></div>
                                <span class="pointer-events-none absolute -top-7 hidden group-hover:block whitespace-nowrap rounded bg-espresso text-white text-[11px] px-2 py-0.5">{{ $point['date']->format('d/m') }}: {{ $rp($point['amount']) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex gap-1.5 mt-1" style="min-width: {{ $chart->count() * 28 }}px">
                        @foreach ($chart as $point)
                            <span class="flex-1 text-center text-[10px] text-stone-500 tabular-nums">{{ $chart->count() <= 14 || $loop->first || $loop->last || $point['date']->day % 5 === 0 ? $point['date']->format('d/m') : '' }}</span>
                        @endforeach
                    </div>
                </div>
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                <!-- Menu terlaris -->
                <section class="bg-white rounded-xl border border-stone-200/80 shadow-sm overflow-hidden">
                    <h3 class="font-bold text-stone-900 p-5 border-b border-stone-100">Menu Terlaris</h3>
                    <ol class="divide-y divide-stone-100">
                        @forelse ($topMenus as $menu)
                            <li class="p-4 flex items-center justify-between gap-3">
                                <span class="flex items-center gap-3 min-w-0">
                                    <span class="w-7 h-7 shrink-0 rounded-full bg-stone-100 text-xs font-bold flex items-center justify-center">{{ $loop->iteration }}</span>
                                    <span class="font-semibold text-sm text-stone-900 truncate">{{ $menu->menu_name }}</span>
                                </span>
                                <span class="text-right text-sm tabular-nums">
                                    <span class="block font-bold">{{ $menu->qty }} terjual</span>
                                    <span class="block text-xs text-stone-500">{{ $rp($menu->amount) }}</span>
                                </span>
                            </li>
                        @empty
                            <li class="p-6 text-sm text-stone-500 text-center">Belum ada penjualan.</li>
                        @endforelse
                    </ol>
                </section>

                <!-- Pembayaran -->
                <section class="bg-white rounded-xl border border-stone-200/80 shadow-sm p-5 space-y-4">
                    <h3 class="font-bold text-stone-900">Pembayaran</h3>
                    @foreach (['tunai' => 'Tunai', 'online' => 'Online (Midtrans)'] as $key => $label)
                        @php $share = $revenue > 0 ? ($byMethod[$key]->amount ?? 0) / $revenue * 100 : 0; @endphp
                        <div>
                            <div class="flex justify-between text-sm">
                                <span class="font-semibold">{{ $label }}</span>
                                <span class="tabular-nums">{{ $rp($byMethod[$key]->amount ?? 0) }}</span>
                            </div>
                            <div class="h-2 rounded-full bg-stone-100 mt-1.5"><div class="h-2 rounded-full bg-coffee-600" style="width: {{ $share }}%"></div></div>
                            <p class="text-xs text-stone-500 mt-1">{{ $byMethod[$key]->total ?? 0 }} transaksi &bull; {{ number_format($share, 0) }}%</p>
                        </div>
                    @endforeach
                    <div class="border-t border-stone-100 pt-4 grid grid-cols-2 gap-2">
                        @foreach (\App\Models\Payment::STATUSES as $key => $label)
                            <div class="flex items-center justify-between rounded-lg bg-stone-50 px-3 py-2">
                                <x-payment-status :status="$key" />
                                <span class="font-bold text-sm">{{ $paymentStatus[$key] ?? 0 }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>

                <!-- Reservasi -->
                <section class="bg-white rounded-xl border border-stone-200/80 shadow-sm p-5 space-y-3">
                    <h3 class="font-bold text-stone-900">Reservasi</h3>
                    @foreach (\App\Models\Reservation::STATUSES as $key => $label)
                        <div class="flex items-center justify-between rounded-lg bg-stone-50 px-3 py-2.5">
                            <x-reservation-status :status="$key" />
                            <span class="text-sm"><b>{{ $reservations[$key]->total ?? 0 }}</b> <span class="text-stone-500">&bull; {{ $reservations[$key]->guests ?? 0 }} tamu</span></span>
                        </div>
                    @endforeach
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
