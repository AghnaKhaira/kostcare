@extends('layouts.cleaner')

@section('title', 'Tugas Cleaner · KostCare')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-orange-600">Pekerjaan</p>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Daftar tugas</h1>
            <p class="mt-1 text-sm text-slate-500">Hanya penugasan yang diberikan kepada akun Anda.</p>
        </div>
        <form method="GET" action="{{ route('cleaner.tasks.index') }}" class="flex gap-2">
            <label for="status" class="sr-only">Filter status</label>
            <select id="status" name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-orange-500 focus:ring-orange-500">
                <option value="">Semua tugas</option>
                @foreach (['menunggu' => 'Menunggu', 'dikerjakan' => 'Sedang dikerjakan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-700">Filter</button>
        </form>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($assignments as $assignment)
            <a href="{{ route('cleaner.tasks.show', $assignment) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-orange-200 hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Nomor pesanan</p>
                        <h2 class="mt-1 truncate text-lg font-extrabold text-slate-900 group-hover:text-orange-700">{{ $assignment->order?->order_number }}</h2>
                    </div>
                    @include('cleaner.partials.status-badge', ['status' => $assignment->status])
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div><p class="text-xs text-slate-400">Pelanggan</p><p class="mt-1 truncate font-semibold text-slate-800">{{ $assignment->order?->mahasiswa_name }}</p></div>
                    <div><p class="text-xs text-slate-400">Layanan</p><p class="mt-1 truncate font-semibold text-slate-800">{{ $assignment->order?->service?->name }}</p></div>
                    <div><p class="text-xs text-slate-400">Jadwal</p><p class="mt-1 font-semibold text-slate-800">{{ $assignment->order?->booking_date?->format('d M Y') }} · {{ $assignment->order?->booking_time }}</p></div>
                    <div><p class="text-xs text-slate-400">Ditugaskan</p><p class="mt-1 font-semibold text-slate-800">{{ $assignment->assigned_at?->format('d M Y') }}</p></div>
                </div>
                <p class="mt-4 line-clamp-2 border-t border-slate-100 pt-4 text-sm text-slate-500">
                    <i class="fa-solid fa-location-dot mr-1 text-orange-500"></i>{{ $assignment->order?->mahasiswa_address }}
                </p>
            </a>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-14 text-center md:col-span-2">
                <i class="fa-regular fa-clipboard text-4xl text-slate-300"></i>
                <h2 class="mt-4 font-bold text-slate-800">Tidak ada tugas ditemukan</h2>
                <p class="mt-1 text-sm text-slate-500">Coba ubah filter atau tunggu penugasan dari Admin.</p>
            </div>
        @endforelse
    </div>

    {{ $assignments->links() }}
</section>
@endsection
