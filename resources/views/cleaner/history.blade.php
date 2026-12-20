@extends('layouts.cleaner')

@section('title', 'Riwayat Cleaner · KostCare')

@section('content')
<section class="space-y-5">
    <div>
        <p class="text-sm font-semibold text-orange-600">Arsip pekerjaan</p>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Riwayat tugas</h1>
        <p class="mt-1 text-sm text-slate-500">Tugas selesai atau dibatalkan yang pernah ditugaskan kepada Anda.</p>
    </div>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @forelse ($assignments as $assignment)
            <a href="{{ route('cleaner.tasks.show', $assignment) }}" class="flex flex-col justify-between gap-3 border-b border-slate-100 p-5 last:border-0 hover:bg-slate-50 sm:flex-row sm:items-center">
                <div>
                    <p class="font-bold text-slate-900">{{ $assignment->order?->order_number }} · {{ $assignment->order?->service?->name }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $assignment->order?->booking_date?->format('d M Y') }} · {{ $assignment->order?->mahasiswa_name }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $assignment->photos->count() }} dokumentasi foto</p>
                </div>
                @include('cleaner.partials.status-badge', ['status' => $assignment->status])
            </a>
        @empty
            <div class="px-5 py-12 text-center">
                <p class="font-semibold text-slate-700">Riwayat masih kosong</p>
                <p class="mt-1 text-sm text-slate-500">Tugas selesai akan tampil di sini.</p>
            </div>
        @endforelse
    </div>
    {{ $assignments->links() }}
</section>
@endsection
