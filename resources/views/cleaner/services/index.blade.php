@extends('layouts.cleaner')

@section('title', 'Informasi Layanan · KostCare')

@section('content')
<section class="space-y-5">
    <div>
        <p class="text-sm font-semibold text-orange-600">Informasi pekerjaan</p>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Informasi Layanan</h1>
        <p class="mt-2 text-sm text-slate-500">Estimasi dihitung dari harga yang tercatat pada layanan. Harga pesanan lama dan honor yang sudah dibuat tidak berubah jika harga diperbarui.</p>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($services as $service)
            @php
                $cleanerAmount = intdiv($service->price * $settings->cleaner_percentage, 100);
            @endphp
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">{{ $service->name }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $service->description ?: 'Tidak ada deskripsi layanan.' }}</p>
                <dl class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Harga layanan</dt><dd class="font-bold text-slate-900">Rp {{ number_format($service->price, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Estimasi honor Cleaner ({{ $settings->cleaner_percentage }}%)</dt><dd class="font-bold text-emerald-700">Rp {{ number_format($cleanerAmount, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Bagian perusahaan ({{ $settings->company_percentage }}%)</dt><dd class="font-semibold text-slate-700">Rp {{ number_format($service->price - $cleanerAmount, 0, ',', '.') }}</dd></div>
                </dl>
                <p class="mt-3 text-xs text-slate-500">Honor final mengikuti harga serta persentase yang tersimpan pada saat pesanan dibuat.</p>
            </article>
        @empty
            <p class="rounded-xl bg-white p-8 text-center text-sm text-slate-500 md:col-span-2">Belum ada layanan aktif.</p>
        @endforelse
    </div>
</section>
@endsection
