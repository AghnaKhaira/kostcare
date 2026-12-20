@extends('layouts.app')

@section('title', 'Login - KostCare')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-amber-400 via-orange-500 to-red-600 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <!-- Header -->
        <div class="text-center">
            <div class="flex justify-center mb-6">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-white shadow-lg">
                    <i class="fas fa-user text-4xl bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 bg-clip-text text-transparent"></i>
                </div>
            </div>
            <h2 class="text-4xl font-extrabold text-white mb-2">
                Login User
            </h2>
            <p class="text-amber-100">
                Masuk untuk mulai kumpulkan poin!
            </p>
        </div>

        <!-- Login Card -->
        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <form method="POST" action="{{ route('login') }}" class="space-y-6">
                @csrf

                @if ($errors->any())
                <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700 font-medium">
                                {{ $errors->first() }}
                            </p>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-envelope bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 bg-clip-text text-transparent mr-2"></i>Email Address
                    </label>
                    <input 
                        id="email" 
                        name="email" 
                        type="email" 
                        autocomplete="email" 
                        required 
                        value="{{ old('email') }}"
                        class="appearance-none relative block w-full px-4 py-3 border border-gray-300 rounded-lg placeholder-gray-400 text-gray-900 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 focus:z-10 sm:text-sm transition @error('email') border-red-500 @enderror" 
                        placeholder="email@example.com"
                    >
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 bg-clip-text text-transparent mr-2"></i>Password
                    </label>
                    <input 
                        id="password" 
                        name="password" 
                        type="password" 
                        autocomplete="current-password" 
                        required 
                        class="appearance-none relative block w-full px-4 py-3 border border-gray-300 rounded-lg placeholder-gray-400 text-gray-900 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 focus:z-10 sm:text-sm transition @error('password') border-red-500 @enderror" 
                        placeholder="••••••••"
                    >
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input 
                            id="remember" 
                            name="remember" 
                            type="checkbox" 
                            {{ old('remember') ? 'checked' : '' }}
                            class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded"
                        >
                        <label for="remember" class="ml-2 block text-sm text-gray-700">
                            Ingat saya
                        </label>
                    </div>
                    <a href="{{ route('register') }}" class="text-sm text-red-600 hover:text-red-700 font-medium">
                        Belum punya akun?
                    </a>
                </div>

                <!-- Submit Button -->
                <div>
                    <button 
                        type="submit" 
                        class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-bold rounded-lg text-white bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 hover:from-amber-600 hover:via-orange-600 hover:to-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition transform hover:scale-105"
                    >
                        <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                            <i class="fas fa-sign-in-alt text-orange-300 group-hover:text-orange-200"></i>
                        </span>
                        Login Sekarang
                    </button>
                </div>
            </form>

            <!-- Info -->
            <div class="mt-6 pt-6 border-t border-gray-200">
                <div class="bg-orange-50 rounded-lg p-4">
                    <p class="text-xs text-orange-800 font-semibold mb-2">
                        <i class="fas fa-gift mr-1"></i>Keuntungan Login:
                    </p>
                    <ul class="space-y-1 text-xs text-orange-700">
                        <li><i class="fas fa-check text-green-600 mr-1"></i> Dapat 10 poin setiap order selesai</li>
                        <li><i class="fas fa-check text-green-600 mr-1"></i> 100 poin = 1x gratis layanan favorit</li>
                        <li><i class="fas fa-check text-green-600 mr-1"></i> Track riwayat pesanan</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="text-center">
            <a href="{{ route('cleaner.login') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-white/50 bg-white/15 px-4 py-3 text-sm font-bold text-white transition hover:bg-white/25 focus:outline-none focus:ring-2 focus:ring-white">
                <i class="fas fa-broom"></i>
                Masuk sebagai Petugas Kebersihan
            </a>
        </div>

        <!-- Back to Home -->
        <div class="text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center text-white hover:text-orange-100 font-medium transition">
                <i class="fas fa-arrow-left mr-2"></i>
                Kembali ke Home
            </a>
        </div>
    </div>
</div>

<style>
    body {
        overflow-x: hidden;
    }
</style>
@endsection
