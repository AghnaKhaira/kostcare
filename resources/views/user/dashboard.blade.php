@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-12">
    <div class="container mx-auto px-4 max-w-6xl">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">
                <i class="fas fa-user-circle bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 bg-clip-text text-transparent mr-3"></i>Dashboard Saya
            </h1>
            <p class="text-gray-600">Halo, {{ $user->name }}! 👋</p>
        </div>

        <!-- Success/Error Messages -->
        @if(session('success'))
        <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 text-green-700 rounded">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
        @endif

        @if(session('error'))
        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 rounded">
            <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
        </div>
        @endif

        <!-- Points Card -->
        <div class="bg-gradient-to-br from-amber-500 via-orange-500 to-red-600 rounded-2xl shadow-xl p-8 mb-8 text-white">
            <div class="flex justify-between items-center">
                <div>
                    <p class="text-amber-100 mb-2">Poin Loyalty Kamu</p>
                    <h2 class="text-5xl font-bold mb-4">{{ $user->points }} <span class="text-2xl">Poin</span></h2>
                    
                    @if($user->canRedeemFreeService())
                        <div class="bg-white/20 backdrop-blur-sm rounded-lg px-4 py-2 inline-block">
                            <i class="fas fa-gift mr-2"></i>Kamu bisa redeem gratis nih! 🎉
                        </div>
                    @else
                        <p class="text-amber-100">
                            <i class="fas fa-info-circle mr-2"></i>Butuh {{ 100 - $user->points }} poin lagi untuk gratis!
                        </p>
                    @endif
                </div>
                <div class="text-right">
                    <i class="fas fa-coins text-8xl opacity-20"></i>
                </div>
            </div>

            <!-- Progress Bar -->
            <div class="mt-6">
                <div class="flex justify-between text-sm mb-2">
                    <span>Progress ke gratis</span>
                    <span>{{ min($user->points, 100) }}/100</span>
                </div>
                <div class="w-full bg-white/20 rounded-full h-3">
                    <div class="bg-white rounded-full h-3 transition-all duration-500" 
                         style="width: {{ min(($user->points / 100) * 100, 100) }}%"></div>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm mb-1">Total Order</p>
                        <h3 class="text-3xl font-bold text-gray-800">{{ $orders->total() }}</h3>
                    </div>
                    <div class="bg-blue-100 p-4 rounded-full">
                        <i class="fas fa-shopping-cart text-blue-600 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm mb-1">Order Selesai</p>
                        <h3 class="text-3xl font-bold text-green-600">{{ $completedOrders }}</h3>
                    </div>
                    <div class="bg-green-100 p-4 rounded-full">
                        <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm mb-1">Order Berjalan</p>
                        <h3 class="text-3xl font-bold text-orange-600">{{ $pendingOrders }}</h3>
                    </div>
                    <div class="bg-orange-100 p-4 rounded-full">
                        <i class="fas fa-clock text-orange-600 text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- How Points Work -->
        <div class="bg-blue-50 border-l-4 border-blue-500 p-6 rounded-lg mb-8">
            <h3 class="font-bold text-blue-900 mb-3">
                <i class="fas fa-lightbulb mr-2"></i>Cara Kerja Poin
            </h3>
            <ul class="text-blue-800 space-y-2 text-sm">
                <li><i class="fas fa-check text-blue-600 mr-2"></i>Setiap order yang <strong>selesai</strong> = dapat <strong>10 poin</strong></li>
                <li><i class="fas fa-check text-blue-600 mr-2"></i>Kumpulkan <strong>100 poin</strong> untuk gratis 1x bersih</li>
                <li><i class="fas fa-check text-blue-600 mr-2"></i>Gratis layanan yang <strong>paling sering</strong> kamu order</li>
                <li><i class="fas fa-check text-blue-600 mr-2"></i>Poin otomatis masuk setelah admin update status "Selesai"</li>
            </ul>
        </div>

        <!-- Order History -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 px-6 py-4">
                <h2 class="text-xl font-bold text-white">
                    <i class="fas fa-history mr-2"></i>Riwayat Pesanan
                </h2>
            </div>

            <div class="p-6">
                @if($orders->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b-2 border-gray-200">
                                    <th class="text-left py-3 px-4 text-gray-600 font-semibold">No. Order</th>
                                    <th class="text-left py-3 px-4 text-gray-600 font-semibold">Layanan</th>
                                    <th class="text-left py-3 px-4 text-gray-600 font-semibold">Tanggal</th>
                                    <th class="text-left py-3 px-4 text-gray-600 font-semibold">Status</th>
                                    <th class="text-left py-3 px-4 text-gray-600 font-semibold">Foto pekerjaan</th>
                                    <th class="text-left py-3 px-4 text-gray-600 font-semibold">Harga</th>
                                    <th class="text-left py-3 px-4 text-gray-600 font-semibold">Poin</th>
                                    <th class="text-left py-3 px-4 text-gray-600 font-semibold">Rating</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($orders as $order)
                                <tr class="border-b border-gray-100 hover:bg-gray-50">
                                    <td class="py-4 px-4 font-mono text-sm">
                                        <a href="{{ route('orders.manage', $order) }}" class="font-semibold text-purple-700 hover:text-purple-900">{{ $order->order_number }}</a>
                                        <a href="{{ route('orders.success', $order) }}" class="mt-1 inline-block font-sans text-xs font-semibold text-purple-700 hover:text-purple-900">Detail pesanan</a>
                                    </td>
                                    <td class="py-4 px-4">
                                        <span class="font-semibold text-gray-800">{{ $order->service->name }}</span>
                                    </td>
                                    <td class="py-4 px-4 text-gray-600">{{ $order->booking_date->format('d M Y') }}</td>
                                    <td class="py-4 px-4">
                                        @if($order->status === 'pending')
                                            <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs font-semibold">
                                                <i class="fas fa-clock mr-1"></i>Menunggu verifikasi
                                            </span>
                                        @elseif($order->status === 'perlu_dijadwalkan_ulang')
                                            <span class="px-3 py-1 bg-orange-100 text-orange-800 rounded-full text-xs font-semibold">
                                                <i class="fas fa-calendar-alt mr-1"></i>Perlu penjadwalan ulang
                                            </span>
                                        @elseif($order->status === 'dikonfirmasi')
                                            <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                                <i class="fas fa-check mr-1"></i>Terverifikasi
                                            </span>
                                        @elseif($order->status === 'dikerjakan')
                                            <span class="px-3 py-1 bg-purple-100 text-purple-800 rounded-full text-xs font-semibold">
                                                <i class="fas fa-broom mr-1"></i>Sedang berjalan
                                            </span>
                                        @elseif($order->status === 'selesai')
                                            <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">
                                                <i class="fas fa-check-circle mr-1"></i>Selesai
                                            </span>
                                        @else
                                            <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-xs font-semibold">
                                                <i class="fas fa-times mr-1"></i>Dibatalkan
                                            </span>
                                            <a href="{{ route('orders.manage', $order) }}" class="ml-2 text-xs font-semibold text-purple-700 hover:text-purple-900">Atur jadwal ulang</a>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        @php
                                            $hasTaskPhotos = false;
                                        @endphp
                                        <div class="flex min-w-36 flex-wrap gap-2">
                                            @foreach($order->cleanerAssignments as $assignment)
                                                @foreach($assignment->photos as $photo)
                                                    @php
                                                        $photoUrl = route('orders.photos.show', [$order, $assignment, $photo]);
                                                        $hasTaskPhotos = true;
                                                    @endphp
                                                    <a href="{{ $photoUrl }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-lg border border-gray-200">
                                                        <img src="{{ $photoUrl }}" alt="Foto kondisi {{ $photo->photo_type === 'before' ? 'sebelum dibersihkan' : 'sesudah dibersihkan' }}" class="h-16 w-16 object-cover">
                                                        <span class="block px-1 py-1 text-center text-[10px] font-semibold text-gray-600">{{ $photo->photo_type === 'before' ? 'Sebelum' : 'Sesudah' }}</span>
                                                    </a>
                                                @endforeach
                                            @endforeach
                                            @if(!$hasTaskPhotos)
                                                <span class="text-xs text-gray-400">Belum ada foto</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-4 px-4">
                                        @if($order->is_free)
                                            <span class="text-green-600 font-bold">
                                                <i class="fas fa-gift mr-1"></i>GRATIS
                                            </span>
                                        @else
                                            <span class="text-gray-800 font-semibold">Rp {{ number_format($order->service_price_snapshot ?? $order->service->price, 0, ',', '.') }}</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4">
                                        @if($order->is_free)
                                            <span class="text-red-600 text-sm">-100 poin</span>
                                        @elseif($order->points_awarded)
                                            <span class="text-green-600 font-semibold">+10 poin ✓</span>
                                        @elseif($order->status === 'selesai')
                                            <span class="text-green-600 font-semibold">+10 poin ✓</span>
                                        @else
                                            <span class="text-gray-400 text-sm">Belum</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4">
                                        @if($order->status === 'selesai')
                                            @if($order->review)
                                                <div class="font-semibold text-amber-500">{{ str_repeat('★', $order->review->rating) }} <span class="text-gray-500">{{ $order->review->rating }}/5</span></div>
                                                @if($order->review->comment)
                                                    <p class="mt-1 max-w-48 text-xs text-gray-500">{{ $order->review->comment }}</p>
                                                @endif
                                            @else
                                                <form method="POST" action="{{ route('orders.reviews.store', $order) }}" class="min-w-52 space-y-2">
                                                    @csrf
                                                    <label for="rating-{{ $order->id }}" class="block text-xs font-semibold text-gray-600">Beri rating pesanan</label>
                                                    <select id="rating-{{ $order->id }}" name="rating" required class="w-full rounded border border-gray-300 px-2 py-1 text-sm">
                                                        <option value="">Pilih bintang</option>
                                                        @for($rating = 5; $rating >= 1; $rating--)
                                                            <option value="{{ $rating }}" @selected(old('rating') == $rating)>{{ str_repeat('★', $rating) }} ({{ $rating }}/5)</option>
                                                        @endfor
                                                    </select>
                                                    @error('rating')
                                                        <p class="text-xs text-red-600">{{ $message }}</p>
                                                    @enderror
                                                    <textarea name="comment" rows="2" maxlength="1000" class="w-full rounded border border-gray-300 px-2 py-1 text-sm" placeholder="Komentar (opsional)">{{ old('comment') }}</textarea>
                                                    @error('comment')
                                                        <p class="text-xs text-red-600">{{ $message }}</p>
                                                    @enderror
                                                    <button type="submit" class="rounded bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">Kirim rating</button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="text-xs text-gray-400">Tersedia setelah selesai</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="mt-6">
                        {{ $orders->links() }}
                    </div>
                @else
                    <div class="text-center py-12">
                        <i class="fas fa-inbox text-gray-300 text-6xl mb-4"></i>
                        <p class="text-gray-500 mb-4">Belum ada riwayat pesanan</p>
                        <a href="{{ route('home') }}#services" 
                           class="inline-block bg-gradient-to-r from-orange-600 to-orange-500 text-white px-6 py-3 rounded-lg font-semibold hover:from-orange-700 hover:to-orange-600 transition">
                            <i class="fas fa-plus mr-2"></i>Buat Pesanan Pertama
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
