@extends('layouts.cleaner')

@section('title', 'Detail Tugas · KostCare')

@section('content')
@php
    $order = $assignment->order;
    $address = $order?->mahasiswa_address;
    $mapsUrl = $address ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($address) : null;
@endphp
<section class="space-y-5">
    @if (session('success'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <a href="{{ route('cleaner.tasks.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-orange-600">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke daftar tugas
    </a>

    <div class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:p-6">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-orange-600">Detail penugasan</p>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-900">{{ $order?->order_number }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $order?->service?->name }}</p>
        </div>
        @include('cleaner.partials.status-badge', ['status' => $assignment->status])
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-slate-900">Informasi pelanggan & jadwal</h2>
                <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Nama pelanggan</dt><dd class="mt-1 font-semibold text-slate-800">{{ $order?->mahasiswa_name }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Nomor telepon</dt><dd class="mt-1 font-semibold text-slate-800"><a href="tel:{{ $order?->mahasiswa_phone }}" class="hover:text-orange-600">{{ $order?->mahasiswa_phone }}</a></dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Tanggal</dt><dd class="mt-1 font-semibold text-slate-800">{{ $order?->booking_date?->format('d M Y') }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Waktu</dt><dd class="mt-1 font-semibold text-slate-800">{{ $order?->booking_time }}</dd></div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase text-slate-400">Alamat</dt>
                        <dd class="mt-1 flex flex-col gap-2 font-semibold text-slate-800 sm:flex-row sm:items-center sm:justify-between">
                            <span>{{ $address }}</span>
                            @if ($mapsUrl)
                                <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex shrink-0 items-center gap-2 text-sm font-bold text-orange-600 hover:text-orange-700">
                                    <i class="fa-solid fa-map-location-dot"></i> Buka Maps
                                </a>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-slate-900">Catatan pengerjaan</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Catatan pelanggan</p>
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $order?->notes ?: 'Tidak ada catatan.' }}</p>
                        @if ($order?->aroma)
                            <p class="mt-3 text-sm text-slate-600"><span class="font-semibold">Aroma:</span> {{ $order->aroma }}</p>
                        @endif
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Catatan Admin</p>
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $assignment->notes ?: 'Tidak ada catatan.' }}</p>
                    </div>
                </div>
            </section>

            @include('cleaner.partials.inventory-checklist', ['assignment' => $assignment])

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Dokumentasi pekerjaan</h2>
                        <p class="mt-1 text-sm text-slate-500">Foto disimpan privat. Foto kondisi sebelum wajib sebelum mulai; foto sesudah wajib sebelum menyelesaikan tugas.</p>
                    </div>
                    @if ($assignment->status === 'menunggu')
                        <form method="POST" action="{{ route('cleaner.tasks.photos.store', $assignment) }}" enctype="multipart/form-data" class="flex flex-col gap-2 sm:flex-row">
                            @csrf
                            <input type="hidden" name="photo_type" value="before">
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required class="w-full text-xs text-slate-600 sm:max-w-52">
                            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-bold text-white hover:bg-slate-700">Unggah foto sebelum</button>
                        </form>
                    @elseif ($assignment->status === 'dikerjakan')
                        <form method="POST" action="{{ route('cleaner.tasks.photos.store', $assignment) }}" enctype="multipart/form-data" class="flex flex-col gap-2 sm:flex-row">
                            @csrf
                            <input type="hidden" name="photo_type" value="after">
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required class="w-full text-xs text-slate-600 sm:max-w-52">
                            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-bold text-white hover:bg-slate-700">Unggah foto sesudah</button>
                        </form>
                    @endif
                </div>
                <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @forelse ($assignment->photos as $photo)
                        <a href="{{ route('cleaner.tasks.photos.show', [$assignment, $photo]) }}" target="_blank" rel="noopener noreferrer" class="overflow-hidden rounded-xl border border-slate-200">
                            <img src="{{ route('cleaner.tasks.photos.show', [$assignment, $photo]) }}" alt="Dokumentasi {{ $photo->photo_type }}" class="h-36 w-full object-cover">
                            <span class="block px-3 py-2 text-xs font-semibold text-slate-600">{{ $photo->photo_type === 'before' ? 'Sebelum' : 'Sesudah' }} · {{ $photo->uploaded_at->format('d M H:i') }}</span>
                        </a>
                    @empty
                        <p class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500 sm:col-span-3">Belum ada dokumentasi foto.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="space-y-5">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Aksi tugas</h2>
                <p class="mt-1 text-sm text-slate-500">Perubahan status dicatat pada riwayat pekerjaan.</p>
                @if ($assignment->status === 'menunggu')
                    @if ($assignment->photos->contains('photo_type', 'before'))
                        <form method="POST" action="{{ route('cleaner.tasks.status', $assignment) }}" class="mt-5">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="dikerjakan">
                            <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-3 font-bold text-white hover:bg-blue-700">
                                <i class="fa-solid fa-play mr-2"></i>Mulai pekerjaan
                            </button>
                        </form>
                    @else
                        <p class="mt-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">Unggah foto kondisi sebelum untuk membuka aksi mulai pekerjaan.</p>
                    @endif
                @elseif ($assignment->status === 'dikerjakan')
                    @if ($assignment->photos->contains('photo_type', 'after'))
                        <form method="POST" action="{{ route('cleaner.tasks.status', $assignment) }}" class="mt-5 space-y-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="selesai">
                            <label for="completion_notes" class="block text-sm font-semibold text-slate-700">Catatan penyelesaian (opsional)</label>
                            <textarea id="completion_notes" name="notes" rows="3" maxlength="1000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                            <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-bold text-white hover:bg-emerald-700">
                                <i class="fa-solid fa-circle-check mr-2"></i>Tandai selesai
                            </button>
                        </form>
                    @else
                        <p class="mt-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">Unggah foto kondisi sesudah untuk menyelesaikan pekerjaan.</p>
                    @endif
                @else
                    <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm font-medium text-slate-600">Tidak ada tindakan status yang tersedia.</p>
                @endif
                <div class="mt-5 border-t border-slate-100 pt-4 text-sm">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Ditugaskan</p>
                    <p class="mt-1 font-semibold text-slate-700">{{ $assignment->assigned_at?->format('d M Y, H:i') }}</p>
                </div>
            </section>

            @if (in_array($assignment->status, ['menunggu', 'dikerjakan'], true))
                <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
                    <h2 class="text-lg font-bold text-slate-900">Lapor Kendala</h2>
                    <p class="mt-1 text-sm text-slate-600">Pesanan tidak akan dibatalkan otomatis. Admin akan menindaklanjuti laporan Anda.</p>
                    <form method="POST" action="{{ route('cleaner.tasks.issues.store', $assignment) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                        @csrf
                        <label for="issue_type" class="block text-sm font-semibold text-slate-700">Kategori kendala</label>
                        <select id="issue_type" name="issue_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih kategori</option>
                            <option value="pelanggan_tidak_di_lokasi">Pelanggan tidak berada di lokasi</option>
                            <option value="pelanggan_tidak_dapat_dihubungi">Pelanggan tidak dapat dihubungi</option>
                            <option value="lokasi_tidak_dapat_diakses">Lokasi tidak dapat diakses</option>
                            <option value="bahan_tidak_tersedia">Bahan kebersihan tidak tersedia</option>
                            <option value="peralatan_rusak_atau_tidak_tersedia">Peralatan rusak atau tidak tersedia</option>
                            <option value="kondisi_lokasi_tidak_sesuai">Kondisi lokasi tidak sesuai pesanan</option>
                            <option value="lainnya">Kendala lainnya</option>
                        </select>
                        <label for="issue_description" class="block text-sm font-semibold text-slate-700">Deskripsi</label>
                        <textarea id="issue_description" name="description" rows="3" maxlength="3000" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Jelaskan kendala yang terjadi"></textarea>
                        <label for="issue_evidence" class="block text-sm font-semibold text-slate-700">Foto bukti (opsional)</label>
                        <input id="issue_evidence" type="file" name="evidence" accept="image/jpeg,image/png,image/webp" class="w-full text-xs text-slate-600">
                        <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-3 font-bold text-white hover:bg-amber-700">Kirim laporan kendala</button>
                    </form>
                </section>
            @endif

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Riwayat status</h2>
                <ol class="mt-4 space-y-4">
                    @forelse ($assignment->statusHistory->sortByDesc('changed_at') as $history)
                        <li class="relative border-l-2 border-orange-100 pl-4">
                            <span class="absolute -left-[5px] top-1 h-2 w-2 rounded-full bg-orange-500"></span>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                @include('cleaner.partials.status-badge', ['status' => $history->status])
                                <time class="text-xs text-slate-400">{{ $history->changed_at->format('d M Y, H:i') }}</time>
                            </div>
                            @if ($history->notes)
                                <p class="mt-1 text-xs text-slate-500">{{ $history->notes }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada riwayat status.</li>
                    @endforelse
                </ol>
            </section>
        </aside>
    </div>
</section>
@endsection
