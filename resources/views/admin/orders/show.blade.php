@extends('layouts.admin')

@section('title', 'Detail Pesanan · KostCare')

@section('content')
<main class="container mx-auto space-y-6 px-4 py-8">
    <a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-purple-700 hover:text-purple-900">← Kembali ke daftar pesanan</a>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="rounded-xl bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-purple-700">{{ $order->order_number }}</p>
                <h1 class="mt-1 text-3xl font-bold text-gray-900">Detail Pesanan</h1>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-bold text-slate-700">{{ $order->status_label }}</span>
        </div>
        @if ($order->status === 'perlu_dijadwalkan_ulang')
            <p class="mt-4 rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900">Tidak ada Cleaner yang tersedia pada jadwal ini. Pesanan menunggu pelanggan memilih tanggal dan waktu baru; setelah dikirim, pesanan kembali menunggu verifikasi.</p>
        @endif
        <dl class="mt-6 grid gap-5 sm:grid-cols-2">
            <div><dt class="text-xs font-semibold uppercase text-gray-500">Pelanggan</dt><dd class="mt-1 font-semibold text-gray-900">{{ $order->mahasiswa_name }}</dd><dd class="text-sm text-gray-600">{{ $order->mahasiswa_phone }}</dd>@if($order->user?->email)<dd class="text-sm text-gray-600">{{ $order->user->email }}</dd>@endif</div>
            <div><dt class="text-xs font-semibold uppercase text-gray-500">Layanan</dt><dd class="mt-1 font-semibold text-gray-900">{{ $order->service?->name }}</dd><dd class="text-sm text-gray-600">Rp {{ number_format($order->service_price_snapshot ?? $order->service?->price ?? 0, 0, ',', '.') }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-gray-500">Jadwal</dt><dd class="mt-1 text-gray-900">{{ $order->booking_date?->format('d M Y') }} · {{ substr((string) $order->booking_time, 0, 5) }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-gray-500">Alamat</dt><dd class="mt-1 text-gray-900">{{ $order->mahasiswa_address }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase text-gray-500">Catatan</dt><dd class="mt-1 text-gray-900">{{ $order->notes ?: 'Tidak ada catatan.' }}</dd></div>
        </dl>
    </section>

    <section class="grid gap-6 lg:grid-cols-2">
        <div class="space-y-4 rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-gray-900">Tindakan pesanan</h2>
            @if ($order->status === 'pending')
                <form method="POST" action="{{ route('admin.orders.validate', $order) }}">
                    @csrf
                    <button class="w-full rounded-lg bg-blue-700 px-4 py-2 font-bold text-white hover:bg-blue-800">Validasi pesanan</button>
                </form>
            @endif
            @if (! in_array($order->status, ['selesai', 'dibatalkan'], true))
                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
                    @csrf
                    <button class="w-full rounded-lg border border-red-200 px-4 py-2 font-bold text-red-700 hover:bg-red-50">Batalkan pesanan</button>
                </form>
            @endif
            <div class="border-t pt-4">
                <h3 class="font-semibold text-gray-800">Penugasan Cleaner</h3>
                @forelse ($order->cleanerAssignments as $assignment)
                    <div class="mt-3 rounded-lg bg-gray-50 p-4">
                        <p class="text-sm font-semibold text-gray-900">{{ $assignment->cleaner?->name }} · {{ $assignment->status_label }}</p>
                        <p class="text-xs text-gray-500">Ditugaskan {{ $assignment->assigned_at?->format('d M Y H:i') }}</p>
                        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($assignment->photos as $photo)
                                @php($photoUrl = route('admin.orders.photos.show', [$order, $assignment, $photo]))
                                <a href="{{ $photoUrl }}" target="_blank" rel="noopener noreferrer" class="overflow-hidden rounded-lg border border-gray-200">
                                    <img src="{{ $photoUrl }}" alt="Foto {{ $photo->photo_type === 'before' ? 'sebelum' : 'sesudah' }} pekerjaan" class="h-32 w-full object-cover">
                                    <span class="block px-2 py-1 text-xs text-gray-600">{{ $photo->photo_type === 'before' ? 'Sebelum' : 'Sesudah' }}</span>
                                </a>
                            @endforeach
                        </div>
                        @if ($order->status === 'dikonfirmasi' && in_array($assignment->status, ['assigned', 'menunggu'], true))
                            <form method="POST" action="{{ route('admin.assignments.update', $assignment) }}" class="mt-3 space-y-2 border-t pt-3">
                                @csrf
                                @method('PATCH')
                                <label class="block text-xs font-semibold text-gray-700">Ganti Cleaner
                                    <select name="cleaner_id" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        @foreach ($availableCleaners as $cleaner)
                                            <option value="{{ $cleaner->id }}" @selected($cleaner->id === $assignment->cleaner_id)>{{ $cleaner->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-xs font-semibold text-gray-700">Catatan
                                    <textarea name="notes" rows="2" maxlength="1000" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ $assignment->notes }}</textarea>
                                </label>
                                <button class="rounded-lg bg-slate-800 px-3 py-2 text-xs font-bold text-white">Simpan petugas</button>
                            </form>
                            <form method="POST" action="{{ route('admin.assignments.destroy', $assignment) }}" class="mt-2" onsubmit="return confirm('Lepas penugasan ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-700 hover:bg-red-50">Lepas penugasan</button>
                            </form>
                        @elseif (in_array($assignment->status, ['menunggu', 'assigned'], true))
                            <p class="mt-2 text-xs text-gray-500">Penugasan hanya dapat diubah sebelum pekerjaan dimulai dan saat pesanan berstatus dikonfirmasi.</p>
                        @endif
                    </div>
                @empty
                    <p class="mt-2 text-sm text-gray-500">Belum ada Cleaner yang ditugaskan.</p>
                @endforelse
            </div>
        </div>

        <div class="space-y-4 rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-gray-900">Tugaskan Cleaner</h2>
            @if (in_array($order->status, ['pending', 'dikonfirmasi'], true) && $order->cleanerAssignments->whereIn('status', ['assigned', 'menunggu', 'dikerjakan'])->isEmpty())
                @if ($availableCleaners->isEmpty())
                    <p class="rounded-lg bg-amber-50 p-4 text-sm text-amber-800">Tidak ada Cleaner aktif yang tersedia pada jadwal ini.</p>
                    <p class="text-sm text-gray-600">Minta pelanggan memilih jadwal lain. Pesanan akan kembali menunggu verifikasi setelah jadwal baru dikirim.</p>
                    <form method="POST" action="{{ route('admin.orders.request-reschedule', $order) }}">
                        @csrf
                        <button class="w-full rounded-lg bg-orange-700 px-4 py-2 font-bold text-white hover:bg-orange-800">Minta pelanggan ubah jadwal</button>
                    </form>
                @elseif ($order->status === 'dikonfirmasi')
                    <form method="POST" action="{{ route('admin.orders.assign-cleaner', $order) }}" class="space-y-4">
                        @csrf
                        <label class="block text-sm font-semibold text-gray-700">Cleaner tersedia untuk slot ini
                            <select name="cleaner_id" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                                <option value="">Pilih Cleaner</option>
                                @foreach ($availableCleaners as $cleaner)
                                    <option value="{{ $cleaner->id }}">{{ $cleaner->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-semibold text-gray-700">Catatan (opsional)
                            <textarea name="notes" maxlength="1000" rows="3" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2"></textarea>
                        </label>
                        <button class="w-full rounded-lg bg-orange-700 px-4 py-2 font-bold text-white hover:bg-orange-800">Tugaskan Cleaner</button>
                    </form>
                @else
                    <p class="text-sm text-gray-500">Verifikasi pesanan terlebih dahulu. Penugasan Cleaner baru tersedia setelah pesanan diverifikasi.</p>
                @endif
            @elseif ($order->status === 'perlu_dijadwalkan_ulang')
                <p class="text-sm text-orange-800">Menunggu pelanggan mengirim tanggal dan waktu baru.</p>
            @else
                <p class="text-sm text-gray-500">Penugasan baru hanya tersedia untuk pesanan terverifikasi yang belum memiliki tugas aktif.</p>
            @endif
        </div>
    </section>
</main>
@endsection
