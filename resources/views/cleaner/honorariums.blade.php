@extends('layouts.cleaner')

@section('title', 'Honor Cleaner · KostCare')

@section('content')
<section class="space-y-5">
    <div>
        <p class="text-sm font-semibold text-orange-600">Informasi pembayaran</p>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Honor saya</h1>
        <p class="mt-1 text-sm text-slate-500">Nilai honor hanya dapat diubah dan dibayarkan oleh Admin.</p>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($honorariums as $honorarium)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $honorarium->order?->order_number }}</p>
                        <h2 class="mt-1 font-bold text-slate-900">{{ $honorarium->order?->service?->name }}</h2>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $honorarium->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $honorarium->payment_status === 'paid' ? 'Terverifikasi' : 'Menunggu verifikasi Admin' }}
                    </span>
                </div>
                <dl class="mt-5 space-y-3 border-t border-slate-100 pt-4 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Tanggal pengerjaan</dt><dd class="font-semibold text-slate-800">{{ $honorarium->order?->booking_date?->format('d M Y') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Harga layanan</dt><dd class="font-semibold text-slate-800">Rp {{ number_format($honorarium->service_price, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Persentase Cleaner</dt><dd class="font-semibold text-slate-800">{{ $honorarium->cleaner_percentage }}%</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Honor Cleaner</dt><dd class="font-extrabold text-orange-700">Rp {{ number_format($honorarium->cleaner_amount, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Bagian perusahaan</dt><dd class="font-semibold text-slate-800">Rp {{ number_format($honorarium->company_amount, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Status dompet</dt><dd class="font-semibold text-slate-800">{{ $honorarium->walletTransaction?->status ? ucfirst($honorarium->walletTransaction->status) : 'Belum dicatat' }}</dd></div>
                </dl>
                @if ($honorarium->verified_at)
                    <p class="mt-4 text-xs text-slate-400">Diverifikasi {{ $honorarium->verified_at->format('d M Y, H:i') }}</p>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center md:col-span-2">
                <p class="font-semibold text-slate-700">Belum ada data honor</p>
                <p class="mt-1 text-sm text-slate-500">Honor akan tampil setelah dicatat oleh Admin.</p>
            </div>
        @endforelse
    </div>
    {{ $honorariums->links() }}
</section>
@endsection
