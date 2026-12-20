@extends('layouts.app')

@section('title', 'Track Pesanan - KostCare')

@section('content')
<section class="py-16 bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4">
        <div class="max-w-3xl mx-auto">
            <!-- Header -->
            <div class="text-center mb-12">
                <div class="inline-block p-4 bg-purple-100 rounded-full mb-4">
                    <i class="fas fa-search text-4xl text-purple-600"></i>
                </div>
                <h1 class="text-4xl font-bold text-gray-800 mb-2">Track Pesanan</h1>
                <p class="text-gray-600">Cek status pesanan Anda dengan nomor order atau nomor HP</p>
            </div>

            <!-- Search Form -->
            <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
                <form action="{{ route('orders.track.search') }}" method="POST">
                    @csrf
                    <div class="mb-6">
                        <label for="search" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-barcode text-purple-600 mr-2"></i>Nomor Order atau Nomor HP
                        </label>
                        <div class="flex gap-3">
                            <input 
                                type="text" 
                                id="search" 
                                name="search" 
                                class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent" 
                                placeholder="Contoh: KC-20260119-0001 atau 08123456789"
                                value="{{ $search ?? '' }}"
                                required
                            >
                            <button 
                                type="submit" 
                                class="px-8 py-3 bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 text-white rounded-lg font-semibold hover:from-amber-600 hover:via-orange-600 hover:to-red-700 transition transform hover:scale-105"
                            >
                                <i class="fas fa-search mr-2"></i>Cari
                            </button>
                        </div>
                    </div>

                    <div class="bg-blue-50 rounded-lg p-4">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>Tips:</strong> Masukkan nomor order yang Anda terima saat pemesanan atau nomor WhatsApp yang Anda gunakan saat memesan.
                        </p>
                    </div>
                </form>
            </div>

            <!-- Results -->
            @if(isset($orders))
                @if($orders->count() > 0)
                <div class="space-y-6">
                    <h2 class="text-2xl font-bold text-gray-800">
                        <i class="fas fa-list-ul mr-2"></i>Hasil Pencarian ({{ $orders->count() }} pesanan)
                    </h2>

                    @foreach($orders as $order)
                    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                        <!-- Order Header -->
                        <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 text-white p-6">
                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="text-sm text-purple-100 mb-1">Nomor Order</p>
                                    <h3 class="text-2xl font-bold">{{ $order->order_number }}</h3>
                                </div>
                                <div class="text-right">
                                    @php
                                        $statusColors = [
                                            'pending' => 'bg-yellow-400 text-yellow-900',
                                            'confirmed' => 'bg-blue-400 text-blue-900',
                                            'in_progress' => 'bg-purple-400 text-purple-900',
                                            'completed' => 'bg-green-400 text-green-900',
                                            'cancelled' => 'bg-red-400 text-red-900',
                                        ];
                                        $statusLabels = [
                                            'pending' => 'Menunggu Konfirmasi',
                                            'confirmed' => 'Dikonfirmasi',
                                            'in_progress' => 'Sedang Dikerjakan',
                                            'completed' => 'Selesai',
                                            'cancelled' => 'Dibatalkan',
                                        ];
                                    @endphp
                                    <span class="px-4 py-2 rounded-full text-sm font-bold {{ $statusColors[$order->status] ?? 'bg-gray-400 text-gray-900' }}">
                                        {{ $statusLabels[$order->status] ?? $order->status }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Order Details -->
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Left Column -->
                                <div class="space-y-4">
                                    <div>
                                        <p class="text-sm text-gray-500 mb-1">Layanan</p>
                                        <p class="font-semibold text-gray-800">{{ $order->service->name }}</p>
                                        <p class="text-purple-600 font-bold">Rp {{ number_format($order->service->price, 0, ',', '.') }}</p>
                                    </div>
                                    
                                    <div>
                                        <p class="text-sm text-gray-500 mb-1">Nama Pelanggan</p>
                                        <p class="font-semibold text-gray-800">{{ $order->mahasiswa_name }}</p>
                                    </div>

                                    <div>
                                        <p class="text-sm text-gray-500 mb-1">Nomor HP</p>
                                        <p class="font-semibold text-gray-800">{{ $order->mahasiswa_phone }}</p>
                                    </div>
                                </div>

                                <!-- Right Column -->
                                <div class="space-y-4">
                                    <div>
                                        <p class="text-sm text-gray-500 mb-1">Tanggal Booking</p>
                                        <p class="font-semibold text-gray-800">
                                            <i class="fas fa-calendar mr-2 text-purple-600"></i>
                                            {{ $order->booking_date->format('d F Y') }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-sm text-gray-500 mb-1">Alamat</p>
                                        <p class="font-semibold text-gray-800">{{ $order->mahasiswa_address }}</p>
                                    </div>

                                    @if($order->notes)
                                    <div>
                                        <p class="text-sm text-gray-500 mb-1">Catatan</p>
                                        <p class="text-gray-700">{{ $order->notes }}</p>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Status Timeline -->
                            <div class="mt-6 pt-6 border-t">
                                <p class="text-sm font-semibold text-gray-700 mb-3">Status Timeline</p>
                                <div class="flex items-center space-x-2">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center {{ in_array($order->status, ['pending', 'confirmed', 'in_progress', 'completed']) ? 'bg-green-500' : 'bg-gray-300' }}">
                                            <i class="fas fa-check text-white text-xs"></i>
                                        </div>
                                        <span class="ml-2 text-xs text-gray-600">Dipesan</span>
                                    </div>
                                    <div class="flex-1 h-1 {{ in_array($order->status, ['confirmed', 'in_progress', 'completed']) ? 'bg-green-500' : 'bg-gray-300' }}"></div>
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center {{ in_array($order->status, ['confirmed', 'in_progress', 'completed']) ? 'bg-green-500' : 'bg-gray-300' }}">
                                            <i class="fas fa-check text-white text-xs"></i>
                                        </div>
                                        <span class="ml-2 text-xs text-gray-600">Konfirmasi</span>
                                    </div>
                                    <div class="flex-1 h-1 {{ in_array($order->status, ['in_progress', 'completed']) ? 'bg-green-500' : 'bg-gray-300' }}"></div>
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center {{ in_array($order->status, ['in_progress', 'completed']) ? 'bg-green-500' : 'bg-gray-300' }}">
                                            <i class="fas fa-broom text-white text-xs"></i>
                                        </div>
                                        <span class="ml-2 text-xs text-gray-600">Dikerjakan</span>
                                    </div>
                                    <div class="flex-1 h-1 {{ $order->status === 'completed' ? 'bg-green-500' : 'bg-gray-300' }}"></div>
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center {{ $order->status === 'completed' ? 'bg-green-500' : 'bg-gray-300' }}">
                                            <i class="fas fa-flag-checkered text-white text-xs"></i>
                                        </div>
                                        <span class="ml-2 text-xs text-gray-600">Selesai</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="bg-white rounded-xl shadow-lg p-12 text-center">
                    <i class="fas fa-search text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-2xl font-bold text-gray-800 mb-2">Pesanan Tidak Ditemukan</h3>
                    <p class="text-gray-600">Tidak ada pesanan dengan nomor order atau nomor HP <strong>"{{ $search }}"</strong></p>
                    <p class="text-sm text-gray-500 mt-2">Pastikan Anda memasukkan nomor yang benar</p>
                </div>
                @endif
            @endif

            <!-- Back Button -->
            <div class="text-center mt-8">
                <a href="{{ route('home') }}" class="inline-flex items-center text-purple-600 hover:text-purple-700 font-semibold">
                    <i class="fas fa-arrow-left mr-2"></i>Kembali ke Home
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
