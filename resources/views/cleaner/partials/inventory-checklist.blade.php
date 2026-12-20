<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div>
        <h2 class="text-lg font-bold text-slate-900">Persiapan bahan & peralatan</h2>
        <p class="mt-1 text-sm text-slate-500">Daftar standar ditetapkan Admin dan tidak dapat diubah dari akun Cleaner.</p>
    </div>
    <div class="mt-4 space-y-3">
        @forelse ($assignment->materialUsages as $usage)
            @php
                $itemName = $usage->item_name_snapshot;
                $itemKind = $usage->material_id ? 'Bahan' : 'Peralatan';
                $isClosed = in_array($assignment->status, ['selesai', 'dibatalkan'], true) || in_array($usage->status, ['approved', 'rejected'], true);
            @endphp
            <div class="rounded-xl border border-slate-200 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-orange-600">{{ $itemKind }}</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $itemName }}</p>
                        <p class="text-xs text-slate-500">Dibutuhkan: {{ $usage->quantity_required }} {{ $usage->item_unit_snapshot }}</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ ucfirst(str_replace('_', ' ', $usage->status)) }}</span>
                </div>
                @if ($isClosed)
                    @if ($usage->admin_response)
                        <p class="mt-3 text-sm text-slate-600">Tindak lanjut Admin: {{ $usage->admin_response }}</p>
                    @endif
                @else
                    <form method="POST" action="{{ route('cleaner.tasks.inventory.update', [$assignment, $usage]) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                        @csrf
                        @method('PATCH')
                        <label class="text-sm font-semibold text-slate-700">
                            Status persiapan
                            <select name="status" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                                @foreach (['pending' => 'Belum dicek', 'prepared' => 'Sudah disiapkan', 'missing' => 'Bahan habis/tidak tersedia', 'damaged' => 'Peralatan rusak', 'needs_extra' => 'Butuh tambahan'] as $value => $label)
                                    <option value="{{ $value }}" @selected($usage->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-sm font-semibold text-slate-700">
                            Jumlah disiapkan
                            <input name="quantity_prepared" type="number" min="0" max="1000" required value="{{ $usage->quantity_prepared }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                        </label>
                        <label class="text-sm font-semibold text-slate-700 sm:col-span-2">
                            Catatan kekurangan/kerusakan
                            <textarea name="notes" rows="2" maxlength="1000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal" placeholder="Wajib diisi jika kekurangan atau rusak">{{ $usage->notes }}</textarea>
                        </label>
                        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white hover:bg-slate-700 sm:col-span-2">Simpan checklist</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">Admin belum menetapkan bahan atau peralatan standar untuk layanan ini.</p>
        @endforelse
    </div>
</section>
