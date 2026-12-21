@extends('layouts.app')

@section('title', 'Pesanan Berhasil - KostCare')

@section('content')
<section class="py-16 min-h-screen">
    <div class="container mx-auto px-4">
        <div class="max-w-2xl mx-auto">
            @if (session('success'))
                <div role="status" class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
            @endif

            <!-- Success Animation -->
            <div class="text-center mb-8">
                <div class="inline-block bg-green-100 rounded-full p-6 mb-4">
                    <i class="fas fa-check-circle text-6xl text-green-600"></i>
                </div>
                <h1 class="text-4xl font-bold text-gray-800 mb-2">{{ $order->status === 'dibatalkan' ? 'Pesanan Dibatalkan' : 'Pesanan Berhasil!' }}</h1>
                <p class="text-gray-600">{{ $order->status === 'dibatalkan' ? 'Pesanan ini tidak akan diproses.' : 'Terima kasih telah mempercayai KostCare' }}</p>
            </div>

            <!-- Order Details Card -->
            <div class="bg-white rounded-2xl shadow-xl p-8 mb-6">
                <h3 class="text-2xl font-bold mb-6 text-gray-800 border-b pb-4">Detail Pesanan</h3>
                
                <div class="space-y-4">
                    <div class="flex justify-between items-start">
                        <span class="text-gray-600">Nomor Order:</span>
                        <span class="font-bold text-purple-600 text-lg">{{ $order->order_number }}</span>
                    </div>
                    
                    <div class="flex justify-between items-start">
                        <span class="text-gray-600">Layanan:</span>
                        <span class="font-semibold text-right">{{ $order->service->name }}</span>
                    </div>
                    
                    <div class="flex justify-between items-start">
                        <span class="text-gray-600">Harga:</span>
                        @if($order->is_free)
                            <span class="font-semibold text-right text-green-700">Gratis</span>
                        @else
                            <span class="font-semibold text-right">Rp {{ number_format($order->service_price_snapshot ?? $order->service->price, 0, ',', '.') }}</span>
                        @endif
                    </div>
                    
                    <div class="flex justify-between items-start">
                        <span class="text-gray-600">Nama:</span>
                        <span class="font-semibold text-right">{{ $order->mahasiswa_name }}</span>
                    </div>
                    
                    <div class="flex justify-between items-start">
                        <span class="text-gray-600">No. WhatsApp:</span>
                        <span class="font-semibold text-right">{{ $order->mahasiswa_phone }}</span>
                    </div>
                    
                    <div class="flex justify-between items-start">
                        <span class="text-gray-600">Alamat:</span>
                        <span class="font-semibold text-right max-w-xs">{{ $order->mahasiswa_address }}</span>
                    </div>
                    
                    <div class="flex justify-between items-start">
                        <span class="text-gray-600">Tanggal Booking:</span>
                        <span class="font-semibold text-right">{{ $order->booking_date->format('d F Y') }}</span>
                    </div>
                    
                    @if($order->notes)
                    <div class="flex justify-between items-start">
                        <span class="text-gray-600">Catatan:</span>
                        <span class="font-semibold text-right max-w-xs">{{ $order->notes }}</span>
                    </div>
                    @endif
                    
                    <div class="flex justify-between items-start pt-4 border-t">
                        <span class="text-gray-600">Status:</span>
                        <span class="px-4 py-1 rounded-full text-sm font-semibold {{ $order->status === 'dibatalkan' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800' }}">
                            {{ $order->status_label }}
                        </span>
                    </div>
                </div>
            </div>

            @if($order->status === 'dibatalkan')
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-6 text-center">
                    <p class="font-semibold text-red-800">Tidak perlu melakukan pembayaran untuk pesanan yang dibatalkan.</p>
                    @if ($managementUrl)
                        <a href="{{ $managementUrl }}" class="mt-4 inline-block rounded-lg bg-purple-700 px-5 py-3 font-semibold text-white hover:bg-purple-800">Atur jadwal ulang</a>
                    @endif
                </div>
            @elseif($order->is_free)
                <div class="bg-green-50 border border-green-200 rounded-xl p-6 mb-6 text-center">
                    <h3 class="font-bold text-green-800 text-lg">Tidak perlu pembayaran</h3>
                    <p class="text-green-900 mt-2">Pesanan ini gratis karena menggunakan poin.</p>
                </div>
            @else
                <div class="bg-white rounded-2xl shadow-xl p-6 mb-6 text-center">
                    <h3 class="text-2xl font-bold text-gray-800 mb-2">Bayar via QRIS</h3>
                    <p class="text-gray-600 mb-4">Scan QRIS ini dengan aplikasi bank atau e-wallet yang mendukung QRIS.</p>
                    <img
                        src="{{ asset('images/qris-merchant.png') }}"
                        alt="QRIS GoPay Merchant"
                        class="w-full max-w-sm mx-auto rounded-lg border"
                    >
                    <div class="mt-5 rounded-lg bg-purple-50 p-4">
                        <p class="text-sm text-purple-800">Masukkan nominal pembayaran tepat sesuai pesanan:</p>
                        <p class="text-2xl font-bold text-purple-900">
                            Rp {{ number_format($order->service_price_snapshot ?? $order->service->price, 0, ',', '.') }}
                        </p>
                        <p class="mt-2 text-sm text-purple-800">Nomor order: {{ $order->order_number }}</p>
                    </div>
                    <p class="mt-4 text-sm text-gray-600">
                        QRIS ini bersifat statis, jadi nominal perlu dimasukkan manual. Simpan bukti pembayaran;
                        admin akan memverifikasi pembayaran secara manual.
                    </p>
                </div>
            @endif

            <!-- Next Steps -->
            <div class="bg-purple-50 border border-purple-200 rounded-xl p-6 mb-6">
                <h4 class="font-bold text-purple-800 mb-3 text-lg">
                    <i class="fas fa-lightbulb mr-2"></i>Langkah Selanjutnya
                </h4>
                @if($order->status === 'dibatalkan')
                    <p class="text-purple-900">Pesanan ini telah dibatalkan dan tidak akan diproses. Jika ingin melanjutkan, pilih jadwal baru melalui tombol di atas.</p>
                @elseif($order->is_free)
                    <ol class="list-decimal list-inside space-y-2 text-purple-900">
                        <li>Admin kami akan menghubungi Anda via WhatsApp untuk konfirmasi</li>
                        <li>Pastikan WhatsApp Anda aktif dan dapat dihubungi</li>
                    </ol>
                @else
                    <ol class="list-decimal list-inside space-y-2 text-purple-900">
                        <li>Bayar menggunakan QRIS dengan nominal yang tertera di atas</li>
                        <li>Simpan bukti pembayaran dan nomor order untuk konfirmasi</li>
                        <li>Admin akan memverifikasi pembayaran secara manual dan menghubungi Anda</li>
                    </ol>
                @endif
            </div>

            @if ($guestManagementUrl)
                <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-6">
                    <h4 class="font-bold text-amber-900"><i class="fas fa-lock mr-2"></i>Tautan pengelolaan pesanan</h4>
                    <p class="mt-2 text-sm text-amber-800">Simpan tautan rahasia ini. Tautan memberi akses untuk melihat, mengubah, atau membatalkan pesanan sebelum diverifikasi.</p>
                    <a href="{{ $guestManagementUrl }}" class="mt-4 inline-block rounded-lg bg-amber-700 px-5 py-3 font-semibold text-white hover:bg-amber-800">Kelola pesanan</a>
                </div>
            @endif

            @if ($order->status === 'pending')
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-6 text-center">
                    <p class="mb-4 text-sm text-red-800">Berubah pikiran? Pesanan hanya dapat dibatalkan saat masih menunggu verifikasi Admin.</p>
                    <form method="POST" action="{{ $cancelUrl }}" onsubmit="return confirm('Batalkan pesanan ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="rounded-lg bg-red-600 px-6 py-3 font-semibold text-white hover:bg-red-700">Batalkan pesanan</button>
                    </form>
                </div>
            @endif

            <!-- Contact Support -->
            <div class="bg-white rounded-xl shadow p-6 text-center mb-6">
                <p class="text-gray-700 mb-4">Butuh bantuan atau ingin reschedule?</p>
                <a href="https://wa.me/62xxxxxxxxxx?text=Halo%20KostCare%2C%20saya%20ingin%20bertanya%20tentang%20order%20{{ $order->order_number }}" 
                   target="_blank"
                   class="inline-block bg-green-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-green-600 transition">
                    <i class="fab fa-whatsapp mr-2"></i>Hubungi Admin
                </a>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-4">
                <a href="{{ route('home') }}" class="flex-1 text-center bg-gray-200 text-gray-700 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                    Kembali ke Beranda
                </a>
                <button onclick="window.print()" class="flex-1 text-center bg-purple-600 text-white py-3 rounded-lg font-semibold hover:bg-purple-700 transition">
                    <i class="fas fa-print mr-2"></i>Cetak
                </button>
            </div>
        </div>
    </div>
</section>
@endsection
