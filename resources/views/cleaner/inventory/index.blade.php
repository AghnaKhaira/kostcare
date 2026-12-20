@extends('layouts.cleaner')

@section('title', 'Bahan dan Peralatan · KostCare')

@section('content')
<section class="space-y-5">
    <div>
        <p class="text-sm font-semibold text-orange-600">Persiapan kerja</p>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Bahan dan Peralatan</h1>
        <p class="mt-2 text-sm text-slate-500">Checklist tampil untuk tugas aktif. Laporkan bahan habis atau alat rusak agar Admin dapat menindaklanjuti.</p>
    </div>
    @forelse ($assignments as $assignment)
        <article class="space-y-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
            <a href="{{ route('cleaner.tasks.show', $assignment) }}" class="block">
                <p class="font-bold text-slate-900">{{ $assignment->order?->order_number }} · {{ $assignment->order?->service?->name }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $assignment->order?->booking_date?->format('d M Y') }}</p>
            </a>
            @include('cleaner.partials.inventory-checklist', ['assignment' => $assignment])
        </article>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-12 text-center">
            <p class="font-semibold text-slate-700">Tidak ada tugas aktif.</p>
            <p class="mt-1 text-sm text-slate-500">Checklist akan tersedia saat Admin menugaskan pekerjaan.</p>
        </div>
    @endforelse
</section>
@endsection
