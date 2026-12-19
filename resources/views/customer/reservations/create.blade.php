<x-customer-layout title="Reservasi Meja">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div>
            <p class="text-sm text-stone-500"><a href="{{ route('reservations.index') }}" class="hover:text-espresso">Reservasi</a> / <span class="text-espresso font-medium">Buat Reservasi</span></p>
            <h1 class="text-3xl font-extrabold text-espresso mt-1">Reservasi Meja</h1>
            <p class="text-sm text-stone-600 mt-1">Pilih tanggal, jam, jumlah orang, dan nomor meja. Sistem memastikan meja tersebut muat dan jadwalnya tidak bentrok.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <form method="POST" action="{{ route('reservations.store') }}" class="lg:col-span-2 bg-white rounded-2xl p-6 shadow-sm border border-stone-200/70 space-y-5">
                @csrf

                @if ($maxGuests === 0)
                    <p class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">Belum ada meja yang bisa direservasi. Silakan hubungi kasir.</p>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="date" class="block text-sm font-semibold text-stone-700">Tanggal</label>
                        <input id="date" type="date" name="date" value="{{ old('date', today()->format('Y-m-d')) }}" min="{{ today()->format('Y-m-d') }}" max="{{ today()->addDays(30)->format('Y-m-d') }}" required
                               class="mt-1.5 w-full rounded-xl border-stone-200 bg-stone-50 text-sm focus:border-coffee-700 focus:ring-coffee-700">
                        @error('date') <p class="mt-1 text-xs text-rose-700 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="time" class="block text-sm font-semibold text-stone-700">Jam</label>
                        <input id="time" type="time" name="time" value="{{ old('time', '19:00') }}" min="18:00" max="21:00" step="900" required
                               class="mt-1.5 w-full rounded-xl border-stone-200 bg-stone-50 text-sm focus:border-coffee-700 focus:ring-coffee-700">
                        @error('time') <p class="mt-1 text-xs text-rose-700 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="guests" class="block text-sm font-semibold text-stone-700">Jumlah Orang</label>
                        <input id="guests" type="number" name="guests" value="{{ old('guests', 2) }}" min="1" max="{{ max($maxGuests, 1) }}" required
                               class="mt-1.5 w-full rounded-xl border-stone-200 bg-stone-50 text-sm focus:border-coffee-700 focus:ring-coffee-700">
                        @error('guests') <p class="mt-1 text-xs text-rose-700 font-medium">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="dining_table_id" class="block text-sm font-semibold text-stone-700">Nomor Meja</label>
                    <select id="dining_table_id" name="dining_table_id" required
                            class="mt-1.5 w-full rounded-xl border-stone-200 bg-stone-50 text-sm focus:border-coffee-700 focus:ring-coffee-700">
                        <option value="">-- Pilih nomor meja --</option>
                        @foreach ($tables as $table)
                            <option value="{{ $table->id }}" @selected(old('dining_table_id') == $table->id)>
                                Meja {{ $table->number }}{{ $table->area ? ' - ' . $table->area : '' }} ({{ $table->capacity }} kursi)
                            </option>
                        @endforeach
                    </select>
                    @error('dining_table_id') <p class="mt-1 text-xs text-rose-700 font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="contact_name" class="block text-sm font-semibold text-stone-700">Nama Pemesan</label>
                        <input id="contact_name" type="text" name="contact_name" value="{{ old('contact_name', $user->name) }}" maxlength="100" required
                               class="mt-1.5 w-full rounded-xl border-stone-200 bg-stone-50 text-sm focus:border-coffee-700 focus:ring-coffee-700">
                        @error('contact_name') <p class="mt-1 text-xs text-rose-700 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="contact_phone" class="block text-sm font-semibold text-stone-700">Nomor WhatsApp</label>
                        <input id="contact_phone" type="tel" name="contact_phone" value="{{ old('contact_phone') }}" placeholder="081234567890" inputmode="tel" required
                               class="mt-1.5 w-full rounded-xl border-stone-200 bg-stone-50 text-sm focus:border-coffee-700 focus:ring-coffee-700">
                        @error('contact_phone') <p class="mt-1 text-xs text-rose-700 font-medium">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="note" class="block text-sm font-semibold text-stone-700">Catatan <span class="font-normal text-stone-400">(opsional)</span></label>
                    <textarea id="note" name="note" rows="3" maxlength="255" placeholder="Contoh: ulang tahun, minta meja dekat jendela"
                              class="mt-1.5 w-full rounded-xl border-stone-200 bg-stone-50 text-sm focus:border-coffee-700 focus:ring-coffee-700">{{ old('note') }}</textarea>
                </div>

                <button type="submit" @disabled($maxGuests === 0) class="w-full py-3.5 rounded-xl bg-espresso hover:bg-black text-white font-semibold transition disabled:opacity-50">Kirim Reservasi</button>
            </form>

            <aside class="bg-white rounded-2xl p-6 shadow-sm border border-stone-200/70 space-y-3 text-sm text-stone-600">
                <h2 class="font-bold text-espresso text-lg">Ketentuan Reservasi</h2>
                <ul class="space-y-2 list-disc ps-5">
                    <li>JOGO buka pukul 18.00 &ndash; 23.00 WIB, jam reservasi 18.00 &ndash; 21.00 WIB.</li>
                    <li>Meja dipesan selama {{ \App\Models\Reservation::DURATION_HOURS }} jam dari jam kedatangan.</li>
                    <li>Reservasi dibuat minimal 30 menit sebelum datang, paling jauh 30 hari ke depan.</li>
                    <li>Maksimal {{ $maxGuests }} orang per reservasi.</li>
                    <li>Status berubah menjadi <b>Dikonfirmasi</b> setelah disetujui kasir.</li>
                </ul>
            </aside>
        </div>
    </div>
</x-customer-layout>
