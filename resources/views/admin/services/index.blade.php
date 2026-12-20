@extends('layouts.admin')

@section('title', 'Kelola Layanan · KostCare')

@section('content')
<main class="container mx-auto space-y-8 px-4 py-8">
    <header>
        <h1 class="text-3xl font-bold text-gray-900">Kelola Layanan</h1>
        <p class="mt-2 text-sm text-gray-600">Perubahan harga tidak mengubah snapshot harga pada pesanan yang sudah dibuat.</p>
    </header>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.services.store') }}" class="grid gap-4 rounded-xl bg-white p-6 shadow-sm md:grid-cols-2">
        @csrf
        <h2 class="text-lg font-bold text-gray-900 md:col-span-2">Tambah layanan</h2>
        <label class="text-sm font-semibold text-gray-700">Nama layanan
            <input name="name" value="{{ old('name') }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
        </label>
        <label class="text-sm font-semibold text-gray-700">Harga (Rp)
            <input type="number" name="price" value="{{ old('price') }}" required min="0" step="1" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
        </label>
        <label class="text-sm font-semibold text-gray-700 md:col-span-2">Deskripsi
            <textarea name="description" rows="3" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('description') }}</textarea>
        </label>
        <label class="flex items-center gap-2 text-sm text-gray-700 md:col-span-2">
            <input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300">
            Aktif dan tampil pada pemesanan
        </label>
        <button class="rounded-lg bg-purple-700 px-4 py-2 font-bold text-white hover:bg-purple-800 md:col-span-2">Tambah layanan</button>
    </form>

    <section class="space-y-4">
        <h2 class="text-xl font-bold text-gray-900">Daftar layanan</h2>
        @forelse ($services as $service)
            <form method="POST" action="{{ route('admin.services.update', $service) }}" class="grid gap-4 rounded-xl bg-white p-5 shadow-sm md:grid-cols-2">
                @csrf
                @method('PATCH')
                <label class="text-sm font-semibold text-gray-700">Nama layanan
                    <input name="name" value="{{ $service->name }}" required maxlength="255" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                </label>
                <label class="text-sm font-semibold text-gray-700">Harga (Rp)
                    <input type="number" name="price" value="{{ $service->price }}" required min="0" step="1" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                </label>
                <label class="text-sm font-semibold text-gray-700 md:col-span-2">Deskripsi
                    <textarea name="description" rows="2" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">{{ $service->description }}</textarea>
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="is_active" value="1" @checked($service->is_active) class="rounded border-gray-300">
                    Aktif
                </label>
                <div class="flex flex-wrap gap-2 md:justify-end">
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white">Simpan perubahan</button>
                </div>
            </form>
            @if ($service->is_active)
                <form method="POST" action="{{ route('admin.services.destroy', $service) }}" class="-mt-3 text-right">
                    @csrf
                    @method('DELETE')
                    <button class="rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Nonaktifkan layanan</button>
                </form>
            @endif
        @empty
            <p class="rounded-xl bg-white p-6 text-sm text-gray-500">Belum ada layanan.</p>
        @endforelse
        {{ $services->links() }}
    </section>
</main>
@endsection
