@extends('layouts.app')

@section('title', 'Kelola Pesanan · KostCare')

@section('content')
@php
    $updateUrl = $guestToken
        ? route('orders.guest.update', $guestToken)
        : route('orders.update', $order);
    $cancelUrl = $guestToken
        ? route('orders.guest.cancel', $guestToken)
        : route('orders.cancel', $order);
    $scheduleOnly = in_array($order->status, ['perlu_dijadwalkan_ulang', 'dibatalkan'], true);
@endphp
<section class="min-h-screen bg-gray-50 py-10">
    <main class="container mx-auto max-w-4xl space-y-6 px-4">
        <a href="{{ $guestToken ? route('home') : route('user.dashboard') }}" class="text-sm font-semibold text-purple-700 hover:text-purple-900">← Kembali</a>

        @if (session('success'))
            <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-bold uppercase tracking-wide text-purple-700">{{ $order->order_number }}</p>
                    <h1 class="mt-1 text-3xl font-bold text-gray-900">Detail Pesanan</h1>
                </div>
                <span class="rounded-full bg-amber-100 px-4 py-2 text-sm font-bold text-amber-900">{{ $order->status_label }}</span>
            </div>

            @if ($canEdit)
                @if ($order->status === 'perlu_dijadwalkan_ulang')
                    <div class="mt-6 rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900">
                        Jadwal awal belum dapat dipenuhi karena tidak ada Cleaner yang tersedia. Pilih tanggal dan waktu baru; pesanan akan kembali menunggu verifikasi Admin.
                    </div>
                @elseif ($order->status === 'dibatalkan')
                    <div class="mt-6 rounded-lg border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900">
                        Pesanan ini dibatalkan. Jika ingin melanjutkan, pilih tanggal dan waktu baru; pesanan akan kembali menunggu verifikasi Admin.
                    </div>
                @endif
                <form method="POST" action="{{ $updateUrl }}" class="mt-6 grid gap-4 border-t pt-6 sm:grid-cols-2">
                    @csrf
                    @method('PATCH')
                    @if (! $scheduleOnly)
                        <label class="text-sm font-semibold text-gray-700 sm:col-span-2">Layanan
                            <select name="service_id" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                                @foreach ($services as $service)
                                    <option value="{{ $service->id }}" @selected($service->id === $order->service_id)>{{ $service->name }} · Rp {{ number_format($service->price, 0, ',', '.') }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-sm font-semibold text-gray-700">Nama pemesan
                            <input name="customer_name" value="{{ old('customer_name', $order->mahasiswa_name) }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                        </label>
                        <label class="text-sm font-semibold text-gray-700">Nomor telepon
                            <input name="customer_phone" value="{{ old('customer_phone', $order->mahasiswa_phone) }}" required maxlength="20" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                        </label>
                    @endif
                    <label class="text-sm font-semibold text-gray-700">Tanggal
                        <input type="date" name="booking_date" value="{{ old('booking_date', $order->booking_date?->toDateString()) }}" min="{{ today()->toDateString() }}" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                    </label>
                    <label class="text-sm font-semibold text-gray-700">Waktu
                        <select name="booking_time" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                            <option value="">Pilih jam</option>
                            @for ($hour = 6; $hour <= 19; $hour++)
                                @php
                                    $time = sprintf('%02d:00', $hour);
                                @endphp
                                <option value="{{ $time }}" @selected(old('booking_time', substr((string) $order->booking_time, 0, 5)) === $time)>{{ $time }}</option>
                            @endfor
                        </select>
                    </label>
                    @if (! $scheduleOnly)
                        <label class="text-sm font-semibold text-gray-700 sm:col-span-2">Alamat
                            <textarea name="customer_address" rows="3" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('customer_address', $order->mahasiswa_address) }}</textarea>
                        </label>
                        <label class="text-sm font-semibold text-gray-700">Aroma (opsional)
                            <input name="aroma" value="{{ old('aroma', $order->aroma) }}" maxlength="100" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                        </label>
                        <label class="text-sm font-semibold text-gray-700">Catatan (opsional)
                            <textarea name="notes" rows="2" maxlength="1000" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('notes', $order->notes) }}</textarea>
                        </label>
                    @endif
                    <div class="flex flex-wrap gap-3 sm:col-span-2">
                        <button class="rounded-lg bg-purple-700 px-5 py-3 font-bold text-white hover:bg-purple-800">
                            {{ $scheduleOnly ? 'Kirim jadwal baru' : 'Simpan perubahan' }}
                        </button>
                    </div>
                </form>
                @if ($order->status !== 'dibatalkan')
                    <form method="POST" action="{{ $cancelUrl }}" class="mt-4 border-t pt-4" onsubmit="return confirm('Batalkan pesanan ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="rounded-lg border border-red-200 px-5 py-3 font-bold text-red-700 hover:bg-red-50">Batalkan pesanan</button>
                    </form>
                @endif
            @else
                <dl class="mt-6 grid gap-5 border-t pt-6 sm:grid-cols-2">
                    <div><dt class="text-xs font-bold uppercase text-gray-500">Layanan</dt><dd class="mt-1 font-semibold text-gray-900">{{ $order->service?->name }}</dd><dd class="text-sm text-gray-600">Rp {{ number_format($order->service_price_snapshot ?? $order->service?->price ?? 0, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-gray-500">Pemesan</dt><dd class="mt-1 font-semibold text-gray-900">{{ $order->mahasiswa_name }}</dd><dd class="text-sm text-gray-600">{{ $order->mahasiswa_phone }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-gray-500">Jadwal</dt><dd class="mt-1 text-gray-900">{{ $order->booking_date?->format('d M Y') }} · {{ substr((string) $order->booking_time, 0, 5) }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-gray-500">Alamat</dt><dd class="mt-1 text-gray-900">{{ $order->mahasiswa_address }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase text-gray-500">Catatan</dt><dd class="mt-1 whitespace-pre-line text-gray-900">{{ $order->notes ?: 'Tidak ada catatan.' }}</dd></div>
                </dl>
                <p class="mt-5 rounded-lg bg-gray-50 p-4 text-sm text-gray-600">
                    @if ($order->status === 'dibatalkan')
                        Pesanan ini sudah dibatalkan.
                    @elseif ($order->status === 'selesai')
                        Pesanan sudah selesai dan tidak dapat diubah.
                    @else
                        Pesanan tidak dapat diubah setelah diverifikasi atau ditugaskan.
                    @endif
                </p>
            @endif
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-gray-900">Status pekerjaan & dokumentasi</h2>
            @forelse ($order->cleanerAssignments as $assignment)
                <div class="mt-4 border-t pt-4">
                    <p class="font-semibold text-gray-800">Petugas: {{ $assignment->cleaner?->name }} · {{ $assignment->status_label }}</p>
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @forelse ($assignment->photos as $photo)
                            @php
                                $photoUrl = $guestToken
                                    ? route('orders.guest.photos.show', [$guestToken, $assignment, $photo])
                                    : route('orders.photos.show', [$order, $assignment, $photo]);
                            @endphp
                            <a href="{{ $photoUrl }}" target="_blank" rel="noopener noreferrer" class="overflow-hidden rounded-xl border border-gray-200">
                                <img src="{{ $photoUrl }}" alt="Foto kondisi {{ $photo->photo_type === 'before' ? 'sebelum' : 'sesudah' }} pekerjaan" class="h-40 w-full object-cover">
                                <span class="block px-3 py-2 text-sm font-semibold text-gray-700">{{ $photo->photo_type === 'before' ? 'Sebelum pekerjaan' : 'Sesudah pekerjaan' }}</span>
                            </a>
                        @empty
                            <p class="text-sm text-gray-500">Belum ada foto dokumentasi.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <p class="mt-3 text-sm text-gray-500">Belum ada penugasan Cleaner.</p>
            @endforelse
        </section>
    </main>
</section>
@endsection
