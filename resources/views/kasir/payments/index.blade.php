<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs text-stone-500">Kasir POS / Transaksi / <span class="text-coffee-700 font-semibold">Riwayat Pembayaran</span></p>
            <h2 class="font-bold text-2xl text-stone-900 leading-tight mt-1">Riwayat Transaksi Pembayaran</h2>
            <p class="text-sm text-stone-600 mt-1">Telusuri pembayaran tunai dan online beserta statusnya.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Ringkasan per status -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach (\App\Models\Payment::STATUSES as $key => $label)
                    <div class="bg-white rounded-xl p-5 border border-stone-200/80 shadow-sm">
                        <x-payment-status :status="$key" />
                        <p class="mt-2"><span class="text-3xl font-extrabold text-stone-900">{{ $summary[$key]->total ?? 0 }}</span> <span class="text-sm text-stone-600">transaksi</span></p>
                        <p class="text-xs text-stone-500 tabular-nums">Rp {{ number_format($summary[$key]->amount ?? 0, 0, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>

            <!-- Filter -->
            <form method="GET" action="{{ route('kasir.payments.index') }}" class="bg-white p-4 rounded-xl border border-stone-200/80 shadow-sm grid grid-cols-2 md:grid-cols-5 gap-3 items-end">
                <div>
                    <label for="from" class="block text-xs font-semibold text-stone-600 mb-1">Dari tanggal</label>
                    <input id="from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="w-full bg-stone-50 border border-stone-200 text-sm rounded-lg p-2.5 focus:ring-coffee-700 focus:border-coffee-700">
                </div>
                <div>
                    <label for="to" class="block text-xs font-semibold text-stone-600 mb-1">Sampai tanggal</label>
                    <input id="to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="w-full bg-stone-50 border border-stone-200 text-sm rounded-lg p-2.5 focus:ring-coffee-700 focus:border-coffee-700">
                </div>
                <div>
                    <label for="status" class="block text-xs font-semibold text-stone-600 mb-1">Status</label>
                    <select id="status" name="status" class="w-full bg-stone-50 border border-stone-200 text-sm rounded-lg p-2.5 focus:ring-coffee-700 focus:border-coffee-700">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\Payment::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="method" class="block text-xs font-semibold text-stone-600 mb-1">Metode</label>
                    <select id="method" name="method" class="w-full bg-stone-50 border border-stone-200 text-sm rounded-lg p-2.5 focus:ring-coffee-700 focus:border-coffee-700">
                        <option value="">Semua metode</option>
                        <option value="tunai" @selected(request('method') === 'tunai')>Tunai</option>
                        <option value="online" @selected(request('method') === 'online')>Online</option>
                    </select>
                </div>
                <button type="submit" class="col-span-2 md:col-span-1 px-5 py-2.5 bg-espresso text-white text-sm font-semibold rounded-lg hover:bg-black transition">Tampilkan</button>
            </form>

            <!-- Tabel -->
            <div class="bg-white rounded-xl border border-stone-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-stone-500 uppercase bg-stone-50 border-b border-stone-200/80">
                            <tr>
                                <th class="px-6 py-4">Waktu</th>
                                <th class="px-6 py-4">Pesanan</th>
                                <th class="px-6 py-4">Pelanggan</th>
                                <th class="px-6 py-4">Metode</th>
                                <th class="px-6 py-4 text-end">Nominal</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4 text-end">Struk</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse ($payments as $payment)
                                <tr class="hover:bg-stone-50/70">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        {{ $payment->created_at->format('d/m/Y H:i') }}
                                        @if ($payment->paid_at)
                                            <span class="block text-xs text-stone-500">Lunas {{ $payment->paid_at->format('H:i') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('kasir.orders.index', ['order' => $payment->order_id, 'status' => $payment->order->status]) }}" class="font-semibold text-coffee-700 hover:text-coffee-900">{{ $payment->order->code }}</a>
                                        @if ($payment->reference)
                                            <span class="block text-xs text-stone-500">{{ $payment->reference }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">{{ $payment->order->user->name ?? '-' }}</td>
                                    <td class="px-6 py-4">
                                        {{ $payment->channel_label }}
                                        @if ($payment->cashier)
                                            <span class="block text-xs text-stone-500">oleh {{ $payment->cashier->name }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-end font-semibold tabular-nums">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                    <td class="px-6 py-4"><x-payment-status :status="$payment->status" /></td>
                                    <td class="px-6 py-4 text-end">
                                        @if ($payment->status === 'berhasil')
                                            <a href="{{ route('kasir.orders.receipt', $payment->order_id) }}" class="text-xs font-semibold text-coffee-700 hover:text-coffee-900">Cetak</a>
                                        @else
                                            <span class="text-xs text-stone-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-stone-500">Belum ada transaksi pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($payments->hasPages())
                    <div class="p-4 border-t border-stone-200/80 bg-stone-50">{{ $payments->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
