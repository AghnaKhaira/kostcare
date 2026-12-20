@extends('layouts.admin')

@section('title', 'Bahan dan Peralatan Cleaner · KostCare')

@section('content')
<section class="container mx-auto space-y-8 px-4 py-8">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Bahan dan Peralatan Cleaner</h1>
        <p class="mt-2 text-sm text-gray-600">Atur kebutuhan standar tiap layanan dan tindak lanjuti laporan Cleaner. Checklist penugasan yang sudah dibuat tidak berubah saat katalog diperbarui.</p>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.cleaner-inventory.materials.store') }}" class="space-y-3 rounded-xl bg-white p-5 shadow-sm">
            @csrf
            <h2 class="text-lg font-bold text-gray-900">Tambah bahan kebersihan</h2>
            <input name="name" required maxlength="255" placeholder="Nama bahan" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <input name="unit" required maxlength="40" value="unit" placeholder="Satuan, mis. botol" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <textarea name="description" maxlength="2000" rows="2" placeholder="Deskripsi (opsional)" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></textarea>
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white">Tambah bahan</button>
        </form>
        <form method="POST" action="{{ route('admin.cleaner-inventory.equipments.store') }}" class="space-y-3 rounded-xl bg-white p-5 shadow-sm">
            @csrf
            <h2 class="text-lg font-bold text-gray-900">Tambah peralatan</h2>
            <input name="name" required maxlength="255" placeholder="Nama peralatan" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <textarea name="description" maxlength="2000" rows="2" placeholder="Deskripsi (opsional)" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></textarea>
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white">Tambah peralatan</button>
        </form>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.cleaner-inventory.service-materials.store') }}" class="space-y-3 rounded-xl bg-white p-5 shadow-sm">
            @csrf
            <h2 class="text-lg font-bold text-gray-900">Bahan standar layanan</h2>
            <select name="service_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                @foreach ($services as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach
            </select>
            <select name="material_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                @foreach ($materials->where('is_active', true) as $material)<option value="{{ $material->id }}">{{ $material->name }} ({{ $material->unit }})</option>@endforeach
            </select>
            <input type="number" name="quantity_required" min="1" max="1000" value="1" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <button class="rounded-lg bg-orange-700 px-4 py-2 text-sm font-bold text-white">Simpan kebutuhan bahan</button>
        </form>
        <form method="POST" action="{{ route('admin.cleaner-inventory.service-equipments.store') }}" class="space-y-3 rounded-xl bg-white p-5 shadow-sm">
            @csrf
            <h2 class="text-lg font-bold text-gray-900">Peralatan standar layanan</h2>
            <select name="service_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                @foreach ($services as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach
            </select>
            <select name="equipment_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                @foreach ($equipments->where('is_active', true) as $equipment)<option value="{{ $equipment->id }}">{{ $equipment->name }}</option>@endforeach
            </select>
            <input type="number" name="quantity_required" min="1" max="1000" value="1" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <button class="rounded-lg bg-orange-700 px-4 py-2 text-sm font-bold text-white">Simpan kebutuhan alat</button>
        </form>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="text-lg font-bold text-gray-900">Bahan yang tersedia</h2>
            <div class="mt-4 space-y-4">
                @forelse ($materials as $material)
                    <form method="POST" action="{{ route('admin.cleaner-inventory.materials.update', $material) }}" class="grid gap-2 border-t border-gray-100 pt-3 sm:grid-cols-2">
                        @csrf @method('PATCH')
                        <input name="name" value="{{ $material->name }}" required class="rounded border border-gray-300 px-2 py-1 text-sm">
                        <input name="unit" value="{{ $material->unit }}" required class="rounded border border-gray-300 px-2 py-1 text-sm">
                        <input name="description" value="{{ $material->description }}" class="rounded border border-gray-300 px-2 py-1 text-sm">
                        <select name="is_active" class="rounded border border-gray-300 px-2 py-1 text-sm"><option value="1" @selected($material->is_active)>Aktif</option><option value="0" @selected(!$material->is_active)>Nonaktif</option></select>
                        <button class="rounded bg-slate-700 px-3 py-1 text-sm font-semibold text-white sm:col-span-2">Simpan {{ $material->name }}</button>
                    </form>
                @empty<p class="text-sm text-gray-500">Belum ada bahan.</p>@endforelse
            </div>
        </section>
        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="text-lg font-bold text-gray-900">Peralatan yang tersedia</h2>
            <div class="mt-4 space-y-4">
                @forelse ($equipments as $equipment)
                    <form method="POST" action="{{ route('admin.cleaner-inventory.equipments.update', $equipment) }}" class="grid gap-2 border-t border-gray-100 pt-3 sm:grid-cols-2">
                        @csrf @method('PATCH')
                        <input name="name" value="{{ $equipment->name }}" required class="rounded border border-gray-300 px-2 py-1 text-sm">
                        <input name="description" value="{{ $equipment->description }}" class="rounded border border-gray-300 px-2 py-1 text-sm">
                        <select name="is_active" class="rounded border border-gray-300 px-2 py-1 text-sm"><option value="1" @selected($equipment->is_active)>Aktif</option><option value="0" @selected(!$equipment->is_active)>Nonaktif</option></select>
                        <button class="rounded bg-slate-700 px-3 py-1 text-sm font-semibold text-white">Simpan {{ $equipment->name }}</button>
                    </form>
                @empty<p class="text-sm text-gray-500">Belum ada peralatan.</p>@endforelse
            </div>
        </section>
    </div>

    <section class="space-y-3">
        <h2 class="text-xl font-bold text-gray-900">Laporan kekurangan dan kerusakan</h2>
        @forelse ($reportedUsages as $usage)
            <article class="rounded-xl bg-white p-5 shadow-sm">
                <p class="font-bold text-gray-900">{{ $usage->assignment?->order?->service?->name }} · {{ $usage->item_name_snapshot }}</p>
                <p class="mt-1 text-sm text-gray-600">{{ $usage->assignment?->cleaner?->name }} · {{ ucfirst(str_replace('_', ' ', $usage->status)) }} · {{ $usage->notes }}</p>
                @if (in_array($usage->status, ['missing', 'damaged', 'needs_extra'], true))
                    <form method="POST" action="{{ route('admin.cleaner-inventory.reports.update', $usage) }}" class="mt-3 grid gap-2 sm:grid-cols-[1fr_2fr_auto]">
                        @csrf @method('PATCH')
                        <select name="status" required class="rounded border border-gray-300 px-3 py-2 text-sm">
                            <option value="approved">Setujui kebutuhan</option>
                            <option value="rejected">Tolak kebutuhan</option>
                        </select>
                        <input name="admin_response" maxlength="1000" required placeholder="Catatan tindak lanjut" class="rounded border border-gray-300 px-3 py-2 text-sm">
                        <button class="rounded bg-slate-900 px-4 py-2 text-sm font-bold text-white">Simpan</button>
                    </form>
                @elseif ($usage->admin_response)
                    <p class="mt-2 text-sm text-gray-500">Admin: {{ $usage->admin_response }}</p>
                @endif
            </article>
        @empty
            <p class="rounded-xl bg-white p-6 text-sm text-gray-500">Belum ada laporan persiapan bahan/peralatan.</p>
        @endforelse
        {{ $reportedUsages->links() }}
    </section>
</section>
@endsection
