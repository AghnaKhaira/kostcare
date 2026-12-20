@extends('layouts.cleaner')

@section('title', 'Dashboard Cleaner · KostCare')

@section('content')
<section class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-orange-600">Dashboard Cleaner</p>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">Halo, {{ $cleaner->name }}</h1>
            <p class="mt-2 text-sm text-slate-500">Berikut ringkasan pekerjaan yang ditugaskan kepada Anda.</p>
        </div>
        <a href="{{ route('cleaner.tasks.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white hover:bg-slate-700">
            <i class="fa-solid fa-list-check"></i> Lihat semua tugas
        </a>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Total tugas', $totalCount, 'fa-clipboard-list', 'bg-slate-100 text-slate-700'],
            ['Menunggu', $waitingCount, 'fa-clock', 'bg-amber-100 text-amber-700'],
            ['Dikerjakan', $inProgressCount, 'fa-person-broom', 'bg-blue-100 text-blue-700'],
            ['Selesai', $completedCount, 'fa-circle-check', 'bg-emerald-100 text-emerald-700'],
        ] as [$label, $count, $icon, $style])
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-slate-500 sm:text-sm">{{ $label }}</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $style }}"><i class="fa-solid {{ $icon }}"></i></span>
                </div>
                <p class="mt-4 text-3xl font-extrabold text-slate-900">{{ $count }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2 sm:p-6">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Tugas terbaru</h2>
                    <p class="mt-1 text-sm text-slate-500">Penugasan terbaru dari Admin.</p>
                </div>
                <a href="{{ route('cleaner.tasks.index') }}" class="text-sm font-bold text-orange-600 hover:text-orange-700">Semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($recentAssignments as $assignment)
                    <a href="{{ route('cleaner.tasks.show', $assignment) }}" class="flex items-center justify-between gap-3 py-4 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="truncate font-bold text-slate-900">{{ $assignment->order?->order_number ?? 'Order tidak tersedia' }}</p>
                            <p class="mt-1 truncate text-sm text-slate-500">{{ $assignment->order?->service?->name }} · {{ $assignment->order?->mahasiswa_name }}</p>
                            <p class="mt-1 text-xs text-slate-400">{{ $assignment->order?->booking_date?->format('d M Y') }} {{ $assignment->order?->booking_time }}</p>
                        </div>
                        @include('cleaner.partials.status-badge', ['status' => $assignment->status])
                    </a>
                @empty
                    <div class="rounded-xl bg-slate-50 px-4 py-10 text-center">
                        <i class="fa-regular fa-clipboard text-3xl text-slate-300"></i>
                        <p class="mt-3 font-semibold text-slate-700">Belum ada tugas</p>
                        <p class="mt-1 text-sm text-slate-500">Tugas akan muncul setelah Admin menugaskan Anda.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <aside class="rounded-2xl border border-orange-100 bg-gradient-to-br from-orange-50 to-amber-50 p-5 shadow-sm sm:p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white text-orange-600 shadow-sm"><i class="fa-solid fa-calendar-day"></i></span>
                <div>
                    <h2 class="font-bold text-slate-900">Jadwal terdekat</h2>
                    <p class="text-xs text-slate-500">Tugas aktif Anda</p>
                </div>
            </div>
            @if ($upcomingAssignment)
                <a href="{{ route('cleaner.tasks.show', $upcomingAssignment) }}" class="mt-5 block rounded-xl border border-orange-100 bg-white p-4 hover:border-orange-300">
                    <p class="text-xs font-bold uppercase tracking-wide text-orange-600">
                        {{ $upcomingAssignment->order->booking_date->format('d M Y') }}
                    </p>
                    <p class="mt-2 font-extrabold text-slate-900">{{ $upcomingAssignment->order->booking_time }}</p>
                    <p class="mt-1 text-sm font-semibold text-slate-700">{{ $upcomingAssignment->order->service?->name }}</p>
                    <p class="mt-2 line-clamp-2 text-xs text-slate-500">{{ $upcomingAssignment->order->mahasiswa_address }}</p>
                </a>
            @else
                <div class="mt-5 rounded-xl border border-dashed border-orange-200 bg-white/70 px-4 py-8 text-center">
                    <p class="text-sm font-semibold text-slate-700">Tidak ada jadwal mendatang</p>
                    <p class="mt-1 text-xs text-slate-500">Jadwal baru akan tampil di sini.</p>
                </div>
            @endif
        </aside>
    </div>
</section>
@endsection
