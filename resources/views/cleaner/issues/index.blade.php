@extends('layouts.cleaner')

@section('title', 'Laporan Kendala · KostCare')

@section('content')
<section class="space-y-5">
    <div>
        <p class="text-sm font-semibold text-orange-600">Bantuan tugas</p>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Laporan Kendala</h1>
        <p class="mt-2 text-sm text-slate-500">Laporan hanya terlihat oleh Anda dan Admin. Tindak lanjut Admin tercatat di bawah.</p>
    </div>

    <div class="space-y-3">
        @forelse ($issues as $issue)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-orange-600">{{ str_replace('_', ' ', $issue->issue_type) }}</p>
                        <h2 class="mt-1 font-bold text-slate-900">{{ $issue->assignment?->order?->order_number }}</h2>
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $issue->description }}</p>
                    </div>
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">{{ str_replace('_', ' ', $issue->status) }}</span>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-4 border-t border-slate-100 pt-4 text-sm">
                    <time class="text-slate-500">{{ $issue->created_at->format('d M Y, H:i') }}</time>
                    @if ($issue->evidence_path)
                        <a href="{{ route('cleaner.issues.evidence', $issue) }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-orange-700 hover:text-orange-800">Lihat foto bukti</a>
                    @endif
                </div>
                @if ($issue->updates->isNotEmpty())
                    <ol class="mt-4 space-y-3 border-l-2 border-orange-100 pl-4">
                        @foreach ($issue->updates as $update)
                            <li>
                                <p class="text-xs font-bold text-slate-700">{{ ucfirst(str_replace('_', ' ', $update->status)) }} · {{ $update->created_at->format('d M Y, H:i') }}</p>
                                @if ($update->response)
                                    <p class="mt-1 text-sm text-slate-600">{{ $update->response }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-12 text-center">
                <p class="font-semibold text-slate-700">Belum ada laporan kendala.</p>
                <p class="mt-1 text-sm text-slate-500">Anda dapat melapor dari halaman detail tugas yang masih aktif.</p>
            </div>
        @endforelse
        {{ $issues->links() }}
    </div>
</section>
@endsection
