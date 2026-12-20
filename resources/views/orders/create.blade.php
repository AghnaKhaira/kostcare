@extends('layouts.app')

@section('title', 'Form Pemesanan - KostCare')

@section('content')
<section class="py-16 min-h-screen">
    <div class="container mx-auto px-4">
        <div class="max-w-2xl mx-auto">
            <!-- Back Button -->
            <a href="{{ route('home') }}" class="inline-flex items-center text-pink-600 hover:text-pink-700 mb-6">
                <i class="fas fa-arrow-left mr-2"></i> Kembali
            </a>

            <!-- Service Info Card -->
            <div class="bg-gradient-to-r from-amber-400 via-orange-500 to-red-500 text-white rounded-2xl p-8 mb-8 shadow-xl">
                <h2 class="text-3xl font-bold mb-2">{{ $service->name }}</h2>
                <p class="text-yellow-50 mb-4">{{ $service->description }}</p>
                <div class="text-4xl font-bold">Rp {{ number_format($service->price, 0, ',', '.') }}</div>
            </div>

            <!-- Guest Login Reminder (if not logged in) -->
            @guest
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6 rounded">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-yellow-800 font-semibold">
                            <i class="fas fa-info-circle mr-2"></i>Belum punya akun?
                        </p>
                        <p class="text-yellow-700 text-sm mt-1">Login atau daftar untuk dapat poin setiap order!</p>
                    </div>
                    <div class="flex space-x-2">
                        <a href="{{ route('login') }}" class="px-4 py-2 bg-gradient-to-r from-orange-500 to-red-500 text-white rounded-lg hover:from-orange-600 hover:to-red-600 transition text-sm font-medium">
                            Login
                        </a>
                        <a href="{{ route('register') }}" class="px-4 py-2 bg-white text-pink-600 border border-pink-500 rounded-lg hover:bg-pink-50 transition text-sm font-medium">
                            Daftar
                        </a>
                    </div>
                </div>
            </div>
            @endguest

            <!-- Points Redeem Option (if user has enough points) -->
            @auth
                @if($canRedeem && $favoriteService == $service->id)
                <div class="bg-green-50 border-l-4 border-green-500 p-6 mb-6 rounded-lg">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-green-900 font-bold text-lg mb-2">
                                <i class="fas fa-gift mr-2"></i>Pakai Poin untuk Gratis!
                            </p>
                            <p class="text-green-700 text-sm">
                                Kamu punya <strong>{{ auth()->user()->points }} poin</strong>! Ini adalah layanan favoritmu, gunakan 100 poin untuk order gratis! 🎉
                            </p>
                        </div>
                    </div>
                </div>
                @elseif($canRedeem && $favoriteService && $favoriteService != $service->id)
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-lg">
                    <p class="text-blue-800 text-sm">
                        <i class="fas fa-info-circle mr-2"></i>
                        Kamu punya <strong>{{ auth()->user()->points }} poin</strong>, tapi gratis hanya untuk layanan favoritmu.
                    </p>
                </div>
                @else
                <div class="bg-orange-50 border-l-4 border-orange-500 p-4 mb-6 rounded-lg">
                    <p class="text-orange-800 text-sm">
                        <i class="fas fa-coins mr-2"></i>
                        Poin kamu: <strong>{{ auth()->user()->points }}</strong>. Butuh {{ 100 - auth()->user()->points }} poin lagi untuk gratis!
                    </p>
                </div>
                @endif
            @endauth

            <!-- Order Form -->
            <div class="bg-white rounded-2xl shadow-xl p-8">
                <h3 class="text-2xl font-bold mb-6 text-gray-800">Isi Data Pemesanan</h3>

                @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <form action="{{ route('orders.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="service_id" value="{{ $service->id }}">

                    <!-- Use Points Checkbox (only show if user can redeem and it's their favorite service) -->
                    @auth
                        @if($canRedeem && $favoriteService == $service->id)
                        <div class="mb-6 bg-gradient-to-r from-green-400 via-teal-500 to-cyan-600 text-white p-6 rounded-xl">
                            <label class="flex items-center cursor-pointer">
                                <input type="checkbox" name="use_points" value="1" class="w-5 h-5 mr-3 rounded">
                                <span class="font-bold text-lg">
                                    <i class="fas fa-gift mr-2"></i>Gunakan 100 Poin untuk Order Gratis!
                                </span>
                            </label>
                            <p class="text-green-50 text-sm mt-2 ml-8">Centang ini jika ingin redeem poin kamu.</p>
                        </div>
                        @endif
                    @endauth

                    <!-- Nama & No HP - 2 Kolom -->
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <!-- Nama -->
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2" for="customer_name">
                                <i class="fas fa-user text-pink-500 mr-2"></i>Nama Lengkap
                            </label>
                            <input type="text" id="customer_name" name="customer_name" 
                                value="{{ old('customer_name', auth()->user()->name ?? '') }}"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-pink-500"
                                placeholder="Nama lengkap" required>
                        </div>

                        <!-- No HP -->
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2" for="customer_phone">
                                <i class="fas fa-phone text-red-500 mr-2"></i>No WhatsApp
                            </label>
                            <input type="tel" id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500"
                                placeholder="08xxxxxxxxxx" required>
                        </div>
                    </div>

                    <!-- Alamat -->
                    <div class="mb-6">
                        <label class="block text-gray-700 font-semibold mb-2" for="customer_address">
                            <i class="fas fa-map-marker-alt text-orange-500 mr-2"></i>Alamat Lengkap
                        </label>
                        <textarea id="customer_address" name="customer_address" rows="2"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500"
                            placeholder="Jl. Telekomunikasi No. 1, Kost Sejahtera, Kamar 205" required>{{ old('customer_address') }}</textarea>
                    </div>

                    <!-- Tanggal & Jam - 2 Kolom -->
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <!-- Tanggal Booking -->
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2" for="booking_date">
                                <i class="fas fa-calendar text-amber-500 mr-2"></i>Tanggal Pembersihan
                            </label>
                            <input type="date" id="booking_date" name="booking_date" value="{{ old('booking_date') }}"
                                min="{{ date('Y-m-d') }}"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500"
                                required>
                        </div>

                        <!-- Jam Kunjungan -->
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2" for="booking_time">
                                <i class="fas fa-clock text-rose-500 mr-2"></i>Jam Kunjungan
                            </label>
                            <select id="booking_time" name="booking_time"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500"
                                required>
                                <option value="">-- Pilih Jam --</option>
                                @for ($hour = 6; $hour <= 19; $hour++)
                                    @php
                                        $time = sprintf('%02d:00', $hour);
                                    @endphp
                                    <option value="{{ $time }}" @selected(old('booking_time') === $time)>{{ $time }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <!-- Pilihan Aroma & Catatan - 2 Kolom -->
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <!-- Pilihan Aroma -->
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2" for="aroma">
                                <i class="fas fa-spray-can text-violet-500 mr-2"></i>Pilihan Aroma
                            </label>
                            <select id="aroma" name="aroma"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500">
                                <option value="">-- Pilih Aroma --</option>
                                <option value="Lavender" {{ old('aroma') == 'Lavender' ? 'selected' : '' }}>🌿 Lavender</option>
                                <option value="Lemon" {{ old('aroma') == 'Lemon' ? 'selected' : '' }}>🍋 Lemon</option>
                                <option value="Rose" {{ old('aroma') == 'Rose' ? 'selected' : '' }}>🌹 Rose</option>
                                <option value="Mint" {{ old('aroma') == 'Mint' ? 'selected' : '' }}>🌿 Mint</option>
                                <option value="Vanilla" {{ old('aroma') == 'Vanilla' ? 'selected' : '' }}>🍦 Vanilla</option>
                                <option value="Ocean Breeze" {{ old('aroma') == 'Ocean Breeze' ? 'selected' : '' }}>🌊 Ocean Breeze</option>
                                <option value="Tanpa Aroma" {{ old('aroma') == 'Tanpa Aroma' ? 'selected' : '' }}>⭕ Tanpa Aroma</option>
                            </select>
                        </div>

                        <!-- Catatan -->
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2" for="notes">
                                <i class="fas fa-sticky-note text-yellow-500 mr-2"></i>Catatan (Opsional)
                            </label>
                            <input type="text" id="notes" name="notes" value="{{ old('notes') }}"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500"
                                placeholder="Misal: kunci di satpam">
                        </div>
                    </div>

                    <!-- Info Box -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>Info:</strong> Setelah order berhasil, admin akan menghubungi Anda via WhatsApp untuk konfirmasi dan pembayaran.
                        </p>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 text-white py-4 rounded-lg font-bold text-lg hover:from-amber-600 hover:via-orange-600 hover:to-red-700 transition transform hover:scale-105 shadow-lg">
                        <i class="fas fa-check-circle mr-2"></i>Pesan Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
