@extends('layouts.cleaner')

@section('title', 'Registrasi Cleaner · KostCare')

@section('content')
<div class="mx-auto max-w-2xl">
    <div class="overflow-hidden rounded-3xl bg-white shadow-xl shadow-slate-200/70">
        <div class="bg-gradient-to-r from-slate-900 to-orange-700 px-6 py-8 text-white sm:px-10">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 text-xl"><i class="fa-solid fa-broom"></i></span>
            <h1 class="mt-4 text-3xl font-extrabold">Daftar sebagai Cleaner</h1>
            <p class="mt-2 text-sm text-orange-100">Buat akun untuk mengakses portal Petugas Kebersihan KostCare.</p>
        </div>

        <form method="POST" action="{{ route('cleaner.register.submit') }}" class="space-y-5 p-6 sm:p-10">
            @csrf

            <div>
                <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">Nama lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="mb-2 block text-sm font-semibold text-slate-700">Nomor telepon</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" required
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                <p class="mt-1 text-xs text-slate-500">Minimal 12 karakter.</p>
            </div>

            <div>
                <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">Konfirmasi password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
            </div>

            <div class="rounded-xl border border-orange-100 bg-orange-50 px-4 py-3 text-sm text-orange-900">
                Akun Cleaner langsung aktif setelah registrasi. Tugas hanya dapat dilihat setelah Admin menugaskan pesanan kepada Anda.
            </div>

            <section class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h2 class="font-bold text-slate-900">Perjanjian Kerja Sama · v{{ $agreementVersion }}</h2>
                <div class="mt-3 space-y-2 text-sm text-slate-700">
                    @foreach (explode("\n", $agreementText) as $term)
                        <p>{{ $term }}</p>
                    @endforeach
                </div>
                <label for="agreement_accepted" class="mt-4 flex items-start gap-3 text-sm font-semibold text-slate-800">
                    <input id="agreement_accepted" name="agreement_accepted" type="checkbox" value="1" required class="mt-1 rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                    <span>Saya telah membaca dan menyetujui Perjanjian Kerja Sama Cleaner.</span>
                </label>
                @error('agreement_accepted') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </section>

            <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 px-4 py-3 font-bold text-white shadow-lg shadow-orange-200 transition hover:from-amber-600 hover:to-orange-700 focus:outline-none focus:ring-4 focus:ring-orange-200">
                Buat akun Cleaner
            </button>

            <p class="text-center text-sm text-slate-600">
                Sudah punya akun?
                <a href="{{ route('cleaner.login') }}" class="font-semibold text-orange-700 hover:text-orange-800">Masuk di sini</a>
            </p>
        </form>
    </div>
</div>
@endsection
