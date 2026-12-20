@extends('layouts.admin')

@section('title', 'Dashboard Admin - KostCare')

@section('content')
<section class="py-8 min-h-screen">
    <div class="container mx-auto px-4">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-4xl font-bold text-gray-800">Dashboard Admin</h1>
            <p class="text-gray-600 mt-2">Kelola semua pesanan KostCare</p>
        </div>

        @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
        @endif
        @if($errors->any())
        <div role="alert" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

<!-- Stats Cards -->
<div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
    <div class="flex min-h-32 items-center justify-between rounded-xl bg-white p-5 shadow">
        <div>
            <p class="mb-1 text-sm text-gray-500">Total Pesanan</p>
            <p class="text-3xl font-bold text-gray-800">{{ $totalOrderCount }}</p>
        </div>
        <div class="rounded-full bg-gray-100 p-4"><i class="fas fa-clipboard-list text-2xl text-gray-600"></i></div>
    </div>
    <div class="flex min-h-32 items-center justify-between rounded-xl bg-white p-5 shadow">
        <div>
            <p class="mb-1 text-sm text-gray-500">Menunggu verifikasi</p>
            <p class="text-3xl font-bold text-yellow-600">{{ $pendingCount }}</p>
        </div>
        <div class="rounded-full bg-yellow-100 p-4"><i class="fas fa-clock text-2xl text-yellow-600"></i></div>
    </div>
    <div class="flex min-h-32 items-center justify-between rounded-xl bg-white p-5 shadow">
        <div>
            <p class="mb-1 text-sm text-gray-500">Terverifikasi</p>
            <p class="text-3xl font-bold text-blue-600">{{ $confirmedCount }}</p>
        </div>
        <div class="rounded-full bg-blue-100 p-4"><i class="fas fa-check-circle text-2xl text-blue-600"></i></div>
    </div>
    <div class="flex min-h-32 items-center justify-between rounded-xl bg-white p-5 shadow">
        <div>
            <p class="mb-1 text-sm text-gray-500">Selesai</p>
            <p class="text-3xl font-bold text-green-600">{{ $completedCount }}</p>
        </div>
        <div class="rounded-full bg-green-100 p-4"><i class="fas fa-check-double text-2xl text-green-600"></i></div>
    </div>
    <div class="flex min-h-32 items-center justify-between rounded-xl bg-white p-5 shadow">
        <div>
            <p class="mb-1 text-sm text-gray-500">Cleaner Aktif</p>
            <p class="text-3xl font-bold text-orange-600">{{ $totalCleanerCount }}</p>
        </div>
        <div class="rounded-full bg-orange-100 p-4"><i class="fas fa-user-shield text-2xl text-orange-600"></i></div>
    </div>
</div>

<!-- Cleaner Issue Notifications -->
<div class="mb-8 rounded-xl border border-amber-200 bg-amber-50 p-5">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h2 class="font-semibold text-amber-900">Laporan kendala Cleaner</h2>
            <p class="mt-1 text-sm text-amber-800">{{ $pendingCleanerIssueCount }} laporan menunggu tindak lanjut.</p>
        </div>
        <a href="{{ route('admin.cleaner-issues.index') }}" class="rounded-lg bg-amber-700 px-4 py-2 text-center text-sm font-bold text-white hover:bg-amber-800">Kelola laporan</a>
    </div>
    @if ($pendingCleanerIssues->isNotEmpty())
        <ul class="mt-4 divide-y divide-amber-200">
            @foreach ($pendingCleanerIssues as $issue)
                <li class="flex flex-wrap justify-between gap-2 py-2 text-sm">
                    <span class="font-semibold text-amber-950">{{ $issue->assignment?->order?->order_number }} · {{ $issue->cleaner?->name }} · {{ str_replace('_', ' ', $issue->issue_type) }}</span>
                    <span class="text-amber-800">{{ str_replace('_', ' ', $issue->status) }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>

<div class="mb-6 flex flex-wrap gap-3">
    <a href="{{ route('admin.services.index') }}" class="rounded-lg bg-purple-700 px-4 py-2 text-sm font-bold text-white hover:bg-purple-800">Kelola Layanan</a>
    <a href="{{ route('admin.cleaners.index') }}" class="rounded-lg bg-orange-700 px-4 py-2 text-sm font-bold text-white hover:bg-orange-800">Kelola Akun Cleaner</a>
    <a href="{{ route('admin.cleaner-inventory.index') }}" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-bold text-white hover:bg-slate-700">Kelola Bahan & Peralatan Cleaner</a>
</div>

<!-- Orders Table -->
<div class="bg-white rounded-xl shadow">
    <div class="flex flex-col justify-between gap-4 border-b p-6 md:flex-row md:items-center">
        <div>
            <h2 class="text-xl font-semibold text-gray-800">Daftar Pesanan</h2>
            <p class="mt-1 text-sm text-gray-500">{{ $status ? 'Filter: '.$status : 'Semua status' }}</p>
        </div>
    </div>
    <form method="GET" action="{{ route('admin.orders.index') }}" class="grid gap-3 border-b bg-gray-50 p-4 sm:grid-cols-2 lg:grid-cols-6">
        <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari no. order, nama, telepon" class="rounded-lg border border-gray-300 px-3 py-2 text-sm lg:col-span-2">
        <select name="status" onchange="this.form.requestSubmit()" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <option value="">Semua status</option>
            @foreach (['pending' => 'Menunggu verifikasi', 'perlu_dijadwalkan_ulang' => 'Perlu penjadwalan ulang', 'dikonfirmasi' => 'Terverifikasi', 'dikerjakan' => 'Sedang berjalan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="service_id" onchange="this.form.requestSubmit()" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <option value="">Semua layanan</option>
            @foreach ($services as $service)
                <option value="{{ $service->id }}" @selected((string) ($filters['service_id'] ?? '') === (string) $service->id)>{{ $service->name }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" aria-label="Tanggal mulai" value="{{ $filters['date_from'] ?? '' }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
        <input type="date" name="date_to" aria-label="Tanggal akhir" value="{{ $filters['date_to'] ?? '' }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
        <div class="flex gap-2 sm:col-span-2 lg:col-span-6">
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white">Cari & Filter</button>
            <a href="{{ route('admin.orders.index') }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700">Reset</a>
        </div>
    </form>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pelanggan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Layanan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($orders as $order)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-medium text-purple-600">{{ $order->order_number }}</span>
                            @if($order->is_free)
                            <span class="px-2 py-1 text-xs font-bold bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 text-white rounded-full shadow-sm">
                                <i class="fas fa-gift mr-1"></i>REDEEM
                            </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm font-medium text-gray-900">{{ $order->mahasiswa_name }}</div>
                        <div class="text-sm text-gray-500">{{ $order->mahasiswa_phone }}</div>
                        <div class="text-xs text-gray-400 mt-1">{{ Str::limit($order->mahasiswa_address, 40) }}</div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm text-gray-900 font-medium">{{ $order->service->name }}</div>
                        <div class="text-sm text-gray-500">
                            @if($order->is_free)
                                <span class="text-red-600 font-semibold">Gratis (100 Poin)</span>
                            @else
                                Rp {{ number_format($order->service_price_snapshot ?? $order->service->price, 0, ',', '.') }}
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $order->booking_date->format('d M Y') }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @php
                            $statusColors = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'perlu_dijadwalkan_ulang' => 'bg-orange-100 text-orange-800',
                                'dikonfirmasi' => 'bg-blue-100 text-blue-800',
                                'dikerjakan' => 'bg-purple-100 text-purple-800',
                                'selesai' => 'bg-green-100 text-green-800',
                                'dibatalkan' => 'bg-red-100 text-red-800',
                            ];
                            $statusLabels = [
                                'pending' => 'Menunggu verifikasi',
                                'perlu_dijadwalkan_ulang' => 'Perlu penjadwalan ulang',
                                'dikonfirmasi' => 'Terverifikasi',
                                'dikerjakan' => 'Sedang berjalan',
                                'selesai' => 'Selesai',
                                'dibatalkan' => 'Dibatalkan',
                            ];
                        @endphp
                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $statusColors[$order->status] ?? 'bg-gray-100 text-gray-800' }}">
                            {{ $statusLabels[$order->status] ?? $order->status }}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-purple-700 hover:text-purple-900">Detail</a>
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $order->mahasiswa_phone) }}?text=Halo%20{{ urlencode($order->mahasiswa_name) }}%2C%20ini%20dari%20KostCare.%20Order%20Anda%20{{ $order->order_number }}%20sudah%20kami%20terima."
                           target="_blank" 
                           class="ml-2 text-green-600 hover:text-green-800">
                            <i class="fab fa-whatsapp text-xl"></i>
                        </a>
                        @if($order->status === 'selesai')
                            <div class="mt-3 min-w-48 border-t border-gray-100 pt-3">
                                <p class="text-xs font-semibold text-gray-600">Rating Customer</p>
                                @if($order->review)
                                    <p class="mt-1 font-semibold text-amber-500">
                                        {{ str_repeat('★', $order->review->rating) }}
                                        <span class="text-xs text-gray-500">{{ $order->review->rating }}/5 · {{ $order->review->user?->name }}</span>
                                    </p>
                                    @if($order->review->comment)
                                        <p class="mt-1 whitespace-normal text-xs text-gray-600">{{ $order->review->comment }}</p>
                                    @endif
                                @else
                                    <p class="mt-1 text-xs text-gray-400">Menunggu rating dari customer.</p>
                                @endif

                                <p class="mt-3 text-xs font-semibold text-gray-600">Foto dari Cleaner</p>
                                @php($hasTaskPhotos = false)
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach($order->cleanerAssignments as $assignment)
                                        @foreach($assignment->photos as $photo)
                                            @php($hasTaskPhotos = true)
                                            <a href="{{ route('admin.orders.photos.show', [$order, $assignment, $photo]) }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded border border-gray-200">
                                                <img src="{{ route('admin.orders.photos.show', [$order, $assignment, $photo]) }}" alt="Foto {{ $photo->photo_type === 'before' ? 'sebelum' : 'sesudah' }} pekerjaan" class="h-16 w-20 object-cover">
                                                <span class="block px-1 py-0.5 text-center text-[10px] text-gray-600">{{ $photo->photo_type === 'before' ? 'Sebelum' : 'Sesudah' }}</span>
                                            </a>
                                        @endforeach
                                    @endforeach
                                </div>
                                @if(!$hasTaskPhotos)
                                    <p class="mt-1 text-xs text-gray-400">Belum ada foto dari Cleaner.</p>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                        Belum ada pesanan
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-6 border-t">
        {{ $orders->links() }}
    </div>
</div>
    </div>
</section>
@endsection
