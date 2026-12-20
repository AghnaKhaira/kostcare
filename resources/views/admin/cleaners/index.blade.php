@extends('layouts.admin')

@section('title', 'Kelola Akun Cleaner · KostCare')

@section('content')
<main class="container mx-auto space-y-8 px-4 py-8">
    <header>
        <h1 class="text-3xl font-bold text-gray-900">Kelola Akun Cleaner</h1>
        <p class="mt-2 text-sm text-gray-600">Kelola akun petugas. Akun dengan riwayat penugasan tidak dapat dihapus.</p>
    </header>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.cleaners.store') }}" class="grid gap-4 rounded-xl bg-white p-6 shadow-sm md:grid-cols-2">
        @csrf
        <h2 class="text-lg font-bold text-gray-900 md:col-span-2">Tambah akun Cleaner</h2>
        <label class="text-sm font-semibold text-gray-700">Nama
            <input name="name" value="{{ old('name') }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
        </label>
        <label class="text-sm font-semibold text-gray-700">Nomor telepon
            <input name="phone" value="{{ old('phone') }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
        </label>
        <label class="text-sm font-semibold text-gray-700">Email login
            <input type="email" name="email" value="{{ old('email') }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
        </label>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-semibold text-gray-700">Password (min. 12 karakter)
                <input type="password" name="password" required minlength="12" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
            </label>
            <label class="text-sm font-semibold text-gray-700">Konfirmasi password
                <input type="password" name="password_confirmation" required minlength="12" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
            </label>
        </div>
        <button class="rounded-lg bg-orange-700 px-4 py-2 font-bold text-white hover:bg-orange-800 md:col-span-2">Tambah akun</button>
    </form>

    <section class="space-y-4">
        <h2 class="text-xl font-bold text-gray-900">Daftar akun</h2>
        @forelse ($cleaners as $cleaner)
            <article class="rounded-xl bg-white p-5 shadow-sm">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-gray-900">{{ $cleaner->name }}</h3>
                        <p class="text-sm text-gray-600">{{ $cleaner->user?->email }} · {{ $cleaner->phone }}</p>
                        <p class="mt-1 text-xs text-gray-500">{{ $cleaner->assignments_count }} riwayat penugasan</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $cleaner->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                        {{ $cleaner->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <form method="POST" action="{{ route('admin.cleaners.update', $cleaner) }}" class="grid gap-3 border-t pt-4 md:grid-cols-2">
                    @csrf
                    @method('PATCH')
                    <label class="text-sm font-semibold text-gray-700">Nama
                        <input name="name" value="{{ $cleaner->name }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                    </label>
                    <label class="text-sm font-semibold text-gray-700">Nomor telepon
                        <input name="phone" value="{{ $cleaner->phone }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                    </label>
                    <label class="text-sm font-semibold text-gray-700">Email login
                        <input type="email" name="email" value="{{ $cleaner->user?->email }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                    </label>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="text-sm font-semibold text-gray-700">Password baru (opsional)
                            <input type="password" name="password" minlength="12" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                        </label>
                        <label class="text-sm font-semibold text-gray-700">Konfirmasi password
                            <input type="password" name="password_confirmation" minlength="12" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                        </label>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="is_active" value="1" @checked($cleaner->is_active) class="rounded border-gray-300">
                        Akun aktif dan dapat menerima tugas
                    </label>
                    <div class="flex flex-wrap items-center gap-2 md:justify-end">
                        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white">Simpan perubahan</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.cleaners.destroy', $cleaner) }}" class="mt-3 border-t pt-3 text-right" onsubmit="return confirm('Hapus akun Cleaner ini?')">
                    @csrf
                    @method('DELETE')
                    <button @disabled($cleaner->assignments_count > 0) class="rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50">
                        Hapus akun
                    </button>
                </form>
            </article>
        @empty
            <p class="rounded-xl bg-white p-6 text-sm text-gray-500">Belum ada akun Cleaner.</p>
        @endforelse
        {{ $cleaners->links() }}
    </section>
</main>
@endsection
