@extends('layouts.admin')

@section('title', 'Laporan Kendala Cleaner · KostCare')

@section('content')
<section class="container mx-auto space-y-5 px-4 py-8">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Laporan Kendala Cleaner</h1>
        <p class="mt-2 text-sm text-gray-600">Setiap tindak lanjut disimpan pada riwayat laporan. Keputusan ini tidak mengubah status pesanan secara otomatis.</p>
    </div>

    @forelse ($issues as $issue)
        @php
            $nextStatuses = [
                'pending' => ['reviewing', 'waiting_customer', 'rescheduled', 'resolved', 'rejected', 'cancelled'],
                'reviewing' => ['waiting_customer', 'rescheduled', 'resolved', 'rejected', 'cancelled'],
                'waiting_customer' => ['reviewing', 'rescheduled', 'resolved', 'rejected', 'cancelled'],
                'rescheduled' => ['reviewing', 'resolved', 'cancelled'],
            ][$issue->status] ?? [];
        @endphp
        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col justify-between gap-3 sm:flex-row">
                <div>
                    <p class="text-xs font-semibold uppercase text-orange-700">{{ str_replace('_', ' ', $issue->issue_type) }}</p>
                    <h2 class="mt-1 text-lg font-bold text-gray-900">{{ $issue->assignment?->order?->order_number }} · {{ $issue->cleaner?->name }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ $issue->assignment?->order?->service?->name }} · {{ $issue->created_at->format('d M Y, H:i') }}</p>
                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $issue->assignment?->order?->mahasiswa_phone ?? '') }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm font-semibold text-emerald-700 hover:text-emerald-800">Hubungi pelanggan melalui WhatsApp</a>
                    <p class="mt-3 whitespace-pre-line text-sm text-gray-700">{{ $issue->description }}</p>
                    @if ($issue->evidence_path)
                        <a href="{{ route('admin.cleaner-issues.evidence', $issue) }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-block text-sm font-semibold text-orange-700 hover:text-orange-800">Buka foto bukti</a>
                    @endif
                </div>
                <span class="h-fit rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">{{ str_replace('_', ' ', $issue->status) }}</span>
            </div>
            @if ($nextStatuses)
                <form method="POST" action="{{ route('admin.cleaner-issues.update', $issue) }}" class="mt-5 grid gap-3 border-t border-gray-100 pt-4 sm:grid-cols-2">
                    @csrf
                    @method('PATCH')
                    <select name="status" required class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <option value="">Pilih tindak lanjut</option>
                        @foreach ($nextStatuses as $status)
                            <option value="{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                    <select name="resolution_action" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <option value="none">Tidak mengubah pesanan</option>
                        <option value="cancel_assignment">Batalkan penugasan</option>
                        <option value="cancel_order">Batalkan pesanan dan penugasan aktif</option>
                    </select>
                    <input type="date" name="booking_date" min="{{ today()->toDateString() }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm" aria-label="Tanggal jadwal baru">
                    <input type="time" name="booking_time" class="rounded-lg border border-gray-300 px-3 py-2 text-sm" aria-label="Waktu jadwal baru">
                    <select name="replacement_cleaner_id" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <option value="">Tidak mengganti Cleaner</option>
                        @foreach ($activeCleaners as $cleaner)
                            @if ($cleaner->id !== $issue->cleaner_id)
                                <option value="{{ $cleaner->id }}">Tugaskan ulang ke {{ $cleaner->name }}</option>
                            @endif
                        @endforeach
                    </select>
                    <textarea name="admin_response" rows="2" required maxlength="3000" class="rounded-lg border border-gray-300 px-3 py-2 text-sm sm:col-span-2" placeholder="Catat keputusan/tindak lanjut (wajib)"></textarea>
                    <p class="text-xs text-gray-500 sm:col-span-2">Jadwal baru dan Cleaner pengganti hanya diproses bila status laporan dipilih “rescheduled”. Pembatalan pesanan hanya terjadi bila dipilih secara eksplisit di atas.</p>
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white hover:bg-slate-700 sm:col-span-2">Simpan tindak lanjut</button>
                </form>
            @else
                <p class="mt-4 border-t border-gray-100 pt-4 text-sm font-medium text-gray-500">Laporan sudah ditutup. Riwayat tindak lanjut tetap tersimpan.</p>
            @endif
            @foreach ($issue->updates as $update)
                <p class="mt-3 text-xs text-gray-500">{{ $update->created_at->format('d M Y, H:i') }} · {{ ucfirst(str_replace('_', ' ', $update->status)) }}@if($update->response) — {{ $update->response }}@endif</p>
            @endforeach
        </article>
    @empty
        <div class="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center text-gray-500">Belum ada laporan kendala Cleaner.</div>
    @endforelse

    {{ $issues->links() }}
</section>
@endsection
