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
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm mb-1">Pending</p>
                <p class="text-3xl font-bold text-yellow-600">{{ $pendingCount }}</p>
            </div>
            <div class="bg-yellow-100 p-4 rounded-full">
                <i class="fas fa-clock text-2xl text-yellow-600"></i>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm mb-1">Dikonfirmasi</p>
                <p class="text-3xl font-bold text-blue-600">{{ $confirmedCount }}</p>
            </div>
            <div class="bg-blue-100 p-4 rounded-full">
                <i class="fas fa-check-circle text-2xl text-blue-600"></i>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm mb-1">Selesai</p>
                <p class="text-3xl font-bold text-green-600">{{ $completedCount }}</p>
            </div>
            <div class="bg-green-100 p-4 rounded-full">
                <i class="fas fa-check-double text-2xl text-green-600"></i>
            </div>
        </div>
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
    <a href="{{ route('admin.cleaner-inventory.index') }}" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-bold text-white hover:bg-slate-700">Kelola Bahan & Peralatan Cleaner</a>
    <a href="{{ route('admin.cleaner-finance.index') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800">Kelola Honor & Pencairan Cleaner</a>
</div>

<!-- Orders Table -->
<div class="bg-white rounded-xl shadow">
    <div class="p-6 border-b">
        <h2 class="text-xl font-semibold text-gray-800">Daftar Pesanan</h2>
    </div>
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
                                Rp {{ number_format($order->service->price, 0, ',', '.') }}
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
                                'dikonfirmasi' => 'bg-blue-100 text-blue-800',
                                'dikerjakan' => 'bg-purple-100 text-purple-800',
                                'selesai' => 'bg-green-100 text-green-800',
                                'dibatalkan' => 'bg-red-100 text-red-800',
                            ];
                            $statusLabels = [
                                'pending' => 'Pending',
                                'dikonfirmasi' => 'Dikonfirmasi',
                                'dikerjakan' => 'Sedang Dikerjakan',
                                'selesai' => 'Selesai',
                                'dibatalkan' => 'Dibatalkan',
                            ];
                        @endphp
                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $statusColors[$order->status] ?? 'bg-gray-100 text-gray-800' }}">
                            {{ $statusLabels[$order->status] ?? $order->status }}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        <form method="POST" action="{{ route('admin.orders.update-status', $order->id) }}" class="inline-block">
                            @csrf
                            <select name="status" onchange="this.form.submit()" class="border rounded px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-purple-600">
                                <option value="pending" {{ $order->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="dikonfirmasi" {{ $order->status == 'dikonfirmasi' ? 'selected' : '' }}>Konfirmasi</option>
                                <option value="dikerjakan" {{ $order->status == 'dikerjakan' ? 'selected' : '' }}>Dikerjakan</option>
                                <option value="selesai" {{ $order->status == 'selesai' ? 'selected' : '' }}>Selesai</option>
                                <option value="dibatalkan" {{ $order->status == 'dibatalkan' ? 'selected' : '' }}>Batalkan</option>
                            </select>
                        </form>
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $order->mahasiswa_phone) }}?text=Halo%20{{ urlencode($order->mahasiswa_name) }}%2C%20ini%20dari%20KostCare.%20Order%20Anda%20{{ $order->order_number }}%20sudah%20kami%20terima."
                           target="_blank" 
                           class="ml-2 text-green-600 hover:text-green-800">
                            <i class="fab fa-whatsapp text-xl"></i>
                        </a>
                        @php
                            $activeAssignments = $order->cleanerAssignments->whereIn('status', ['menunggu', 'dikerjakan']);
                        @endphp
                        <div class="mt-3 min-w-48 border-t border-gray-100 pt-3">
                            @if($activeAssignments->isNotEmpty())
                                <p class="mb-1 text-xs font-semibold text-gray-500">Cleaner ditugaskan</p>
                                @foreach($activeAssignments as $assignment)
                                    <p class="text-xs text-gray-700">{{ $assignment->cleaner?->name }} · {{ $assignment->status }}</p>
                                @endforeach
                            @elseif($activeCleaners->isNotEmpty() && !in_array($order->status, ['selesai', 'dibatalkan'], true))
                                <form method="POST" action="{{ route('admin.orders.assign-cleaner', $order) }}" class="flex flex-col gap-2">
                                    @csrf
                                    <label for="cleaner-{{ $order->id }}" class="text-xs font-semibold text-gray-500">Tugaskan Cleaner</label>
                                    <select id="cleaner-{{ $order->id }}" name="cleaner_id" required class="max-w-56 rounded border border-gray-300 px-2 py-1 text-xs">
                                        <option value="">Pilih Cleaner</option>
                                        @foreach($activeCleaners as $cleaner)
                                            <option value="{{ $cleaner->id }}">{{ $cleaner->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="self-start rounded bg-orange-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-orange-700">Buat penugasan</button>
                                </form>
                            @else
                                <p class="text-xs text-gray-400">
                                    {{ $activeCleaners->isEmpty() ? 'Belum ada Cleaner aktif.' : 'Pesanan tidak dapat ditugaskan.' }}
                                </p>
                            @endif
                        </div>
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
