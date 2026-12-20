@extends('layouts.cleaner')

@section('title', 'Login Cleaner · KostCare')

@section('content')
<div class="mx-auto flex min-h-[70vh] max-w-5xl items-center justify-center">
    <div class="grid w-full overflow-hidden rounded-3xl bg-white shadow-xl shadow-slate-200/70 md:grid-cols-2">
        <div class="hidden bg-gradient-to-br from-slate-900 via-slate-800 to-orange-700 p-10 text-white md:flex md:flex-col md:justify-between">
            <div>
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 text-xl"><i class="fa-solid fa-broom"></i></span>
                <h1 class="mt-8 text-3xl font-extrabold leading-tight">Kerja rapi,<br>layanan terpercaya.</h1>
                <p class="mt-4 max-w-sm text-sm leading-6 text-orange-100">Masuk untuk melihat jadwal, detail penugasan, dokumentasi, dan riwayat pekerjaan Anda.</p>
            </div>
            <p class="text-xs text-white/60">Akses ini khusus akun Cleaner KostCare.</p>
        </div>
        <div class="p-6 sm:p-10">
            <div class="mb-8">
                <p class="text-sm font-bold uppercase tracking-widest text-orange-600">Portal Cleaner</p>
                <h2 class="mt-2 text-3xl font-extrabold text-slate-900">Selamat datang</h2>
                <p class="mt-2 text-sm text-slate-500">Gunakan akun Cleaner yang diberikan Admin.</p>
            </div>
            <form method="POST" action="{{ route('cleaner.login.submit') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                    Ingat saya
                </label>
                <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 px-4 py-3 font-bold text-white shadow-lg shadow-orange-200 transition hover:from-amber-600 hover:to-orange-700 focus:outline-none focus:ring-4 focus:ring-orange-200">
                    Masuk ke Dashboard
                </button>
            </form>
            <p class="mt-5 text-center text-sm text-slate-600">
                Belum memiliki akun?
                <a href="{{ route('cleaner.register') }}" class="font-semibold text-orange-700 hover:text-orange-800">Daftar sebagai Cleaner</a>
            </p>
            <a href="{{ route('home') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-orange-600">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke KostCare
            </a>
        </div>
    </div>
</div>
@endsection
