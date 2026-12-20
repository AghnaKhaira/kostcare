@extends('layouts.app')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-amber-400 via-orange-500 to-red-600 px-4">
    <div class="max-w-md w-full">
        <!-- Card -->
        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <!-- Logo/Title -->
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 bg-clip-text text-transparent">
                    Daftar KostCare
                </h1>
                <p class="text-gray-600 mt-2">Buat akun untuk mulai kumpulkan poin!</p>
            </div>

            <!-- Success Alert -->
            @if(session('success'))
            <div class="mb-4 p-4 bg-green-50 border-l-4 border-green-500 text-green-700 rounded">
                {{ session('success') }}
            </div>
            @endif

            <!-- Form -->
            <form method="POST" action="{{ route('register') }}">
                @csrf

                <!-- Name -->
                <div class="mb-5">
                    <label for="name" class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-user mr-2 bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 bg-clip-text text-transparent"></i>Nama Lengkap
                    </label>
                    <input id="name" type="text" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent transition @error('name') border-red-500 @enderror" 
                        name="name" value="{{ old('name') }}" required autocomplete="name" autofocus
                        placeholder="Masukkan nama lengkap">
                    @error('name')
                        <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Email -->
                <div class="mb-5">
                    <label for="email" class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-envelope mr-2 bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 bg-clip-text text-transparent"></i>Email
                    </label>
                    <input id="email" type="email" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent transition @error('email') border-red-500 @enderror" 
                        name="email" value="{{ old('email') }}" required autocomplete="email"
                        placeholder="nama@example.com">
                    @error('email')
                        <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Password -->
                <div class="mb-5">
                    <label for="password" class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-lock mr-2 bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 bg-clip-text text-transparent"></i>Password
                    </label>
                    <input id="password" type="password" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent transition @error('password') border-red-500 @enderror" 
                        name="password" required autocomplete="new-password"
                        placeholder="Minimal 8 karakter">
                    @error('password')
                        <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Confirm Password -->
                <div class="mb-6">
                    <label for="password-confirm" class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-lock mr-2 bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 bg-clip-text text-transparent"></i>Konfirmasi Password
                    </label>
                    <input id="password-confirm" type="password" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent transition" 
                        name="password_confirmation" required autocomplete="new-password"
                        placeholder="Ketik ulang password">
                </div>

                <!-- Submit Button -->
                <button type="submit" 
                    class="w-full bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 text-white py-3 rounded-lg font-semibold hover:from-amber-600 hover:via-orange-600 hover:to-red-700 transform hover:scale-[1.02] transition duration-200 shadow-lg">
                    <i class="fas fa-user-plus mr-2"></i>Daftar Sekarang
                </button>

                <!-- Login Link -->
                <div class="text-center mt-6">
                    <p class="text-gray-600">
                        Sudah punya akun? 
                        <a href="{{ route('login') }}" class="text-red-600 hover:text-red-700 font-semibold">
                            Login di sini
                        </a>
                    </p>
                </div>
            </form>

            <div class="mt-5 rounded-lg border border-orange-200 bg-orange-50 p-4 text-center">
                <p class="text-sm text-gray-700">Ingin bergabung sebagai cleaner?</p>
                <a href="{{ route('cleaner.register') }}" class="mt-2 inline-flex items-center font-semibold text-orange-700 hover:text-orange-800">
                    <i class="fas fa-broom mr-2"></i>Daftar sebagai Cleaner
                </a>
            </div>

            <!-- Benefits Info -->
            <div class="mt-6 pt-6 border-t border-gray-200">
                <p class="text-sm text-gray-600 text-center mb-3">
                    <i class="fas fa-gift text-orange-500 mr-1"></i>
                    <strong>Keuntungan Member:</strong>
                </p>
                <ul class="text-xs text-gray-600 space-y-2">
                    <li><i class="fas fa-check text-green-500 mr-2"></i>Dapat 10 poin setiap order selesai</li>
                    <li><i class="fas fa-check text-green-500 mr-2"></i>100 poin = 1x gratis layanan favoritmu</li>
                    <li><i class="fas fa-check text-green-500 mr-2"></i>Track riwayat pesanan</li>
                </ul>
            </div>
        </div>

        <!-- Back to Home -->
        <div class="text-center mt-6">
            <a href="{{ route('home') }}" class="text-white hover:text-orange-100 transition">
                <i class="fas fa-arrow-left mr-2"></i>Kembali ke Home
            </a>
        </div>
    </div>
</div>
@endsection
