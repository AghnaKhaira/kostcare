@extends('layouts.admin')

@section('title', 'Honor dan Pencairan Cleaner · KostCare')

@section('content')
<section class="container mx-auto space-y-8 px-4 py-8">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Honor dan Pencairan Cleaner</h1>
        <p class="mt-2 text-sm text-gray-600">Saldo tersedia hanya bertambah setelah verifikasi Admin. Status dibayar hanya dicatat setelah transfer dilakukan.</p>
    </div>

    <form method="POST" action="{{ route('admin.cleaner-finance.settings.update') }}" class="grid gap-3 rounded-xl bg-white p-5 shadow-sm md:grid-cols-2">
        @csrf @method('PATCH')
        <div class="md:col-span-2">
            <h2 class="text-lg font-bold text-gray-900">Kebijakan honor dan rekap mingguan</h2>
            <p class="mt-1 text-xs text-gray-500">Perubahan persentase wajib memakai versi perjanjian baru. Order dan perjanjian lama tetap memakai snapshot sebelumnya.</p>
        </div>
        <label class="text-sm font-semibold text-gray-700">Persentase Cleaner
            <input type="number" name="cleaner_percentage" min="1" max="99" required value="{{ $settings->cleaner_percentage }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
        </label>
        <label class="text-sm font-semibold text-gray-700">Persentase perusahaan
            <input type="number" name="company_percentage" min="1" max="99" required value="{{ $settings->company_percentage }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
        </label>
        <label class="text-sm font-semibold text-gray-700">Versi perjanjian
            <input name="agreement_version" required value="{{ $settings->agreement_version }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
        </label>
        <label class="text-sm font-semibold text-gray-700">Rekap pembayaran
            <select name="payment_cycle" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2"><option value="weekly" selected>Mingguan</option></select>
        </label>
        <label class="text-sm font-semibold text-gray-700">Hari rekap mingguan
            <select name="payment_day_of_week" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                @foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $day => $label)
                    <option value="{{ $day }}" @selected($settings->payment_day_of_week === $day)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white md:col-span-2">Simpan kebijakan</button>
    </form>

    <section class="rounded-xl bg-white p-5 shadow-sm">
        <h2 class="text-lg font-bold text-gray-900">Riwayat perubahan kebijakan</h2>
        <div class="mt-3 divide-y divide-gray-100">
            @foreach ($settingHistory as $history)
                <p class="py-2 text-sm text-gray-600">{{ $history->created_at->format('d M Y, H:i') }} · v{{ $history->agreement_version }} · Cleaner {{ $history->cleaner_percentage }}% / perusahaan {{ $history->company_percentage }}% · rekap {{ ucfirst($history->payment_cycle) }} hari {{ $history->payment_day_of_week }}</p>
            @endforeach
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-xl font-bold text-gray-900">Honor menunggu verifikasi</h2>
        @forelse ($pendingHonorariums as $honorarium)
            <article class="flex flex-col justify-between gap-4 rounded-xl bg-white p-5 shadow-sm md:flex-row md:items-center">
                <div>
                    <p class="font-bold text-gray-900">{{ $honorarium->cleaner?->name }} · {{ $honorarium->order?->order_number }}</p>
                    <p class="text-sm text-gray-600">{{ $honorarium->order?->service?->name }} · {{ $honorarium->created_at->format('d M Y') }}</p>
                    <p class="mt-1 text-sm text-gray-700">Harga Rp {{ number_format($honorarium->service_price, 0, ',', '.') }} · Cleaner {{ $honorarium->cleaner_percentage }}% = <strong>Rp {{ number_format($honorarium->cleaner_amount, 0, ',', '.') }}</strong> · Perusahaan Rp {{ number_format($honorarium->company_amount, 0, ',', '.') }}</p>
                </div>
                <form method="POST" action="{{ route('admin.cleaner-finance.honorariums.verify', $honorarium) }}">
                    @csrf @method('PATCH')
                    <button class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white hover:bg-emerald-800">Verifikasi & masukkan ke saldo</button>
                </form>
            </article>
        @empty
            <p class="rounded-xl bg-white p-6 text-sm text-gray-500">Tidak ada honor yang menunggu verifikasi.</p>
        @endforelse
        {{ $pendingHonorariums->links() }}
    </section>

    <section class="space-y-3">
        <h2 class="text-xl font-bold text-gray-900">Pengajuan pencairan</h2>
        @forelse ($withdrawals as $withdrawal)
            @php
                $nextStatuses = ['pending' => ['approved', 'rejected'], 'approved' => ['processing', 'rejected'], 'processing' => ['paid']][$withdrawal->status] ?? [];
            @endphp
            <article class="rounded-xl bg-white p-5 shadow-sm">
                <div class="flex flex-wrap justify-between gap-3">
                    <div>
                        <p class="font-bold text-gray-900">#{{ $withdrawal->id }} · {{ $withdrawal->cleaner?->name }} · Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</p>
                        <p class="mt-1 text-sm text-gray-600">{{ $withdrawal->payoutAccount?->provider_name }} · {{ $withdrawal->payoutAccount?->account_type }} · {{ $withdrawal->payoutAccount?->account_number }} · {{ $withdrawal->payoutAccount?->account_holder_name }}</p>
                        <p class="text-xs text-gray-500">Nomor akun hanya ditampilkan pada halaman Admin terautentikasi.</p>
                    </div>
                    <span class="h-fit rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">{{ ucfirst($withdrawal->status) }}</span>
                </div>
                @if ($nextStatuses)
                    <form method="POST" action="{{ route('admin.cleaner-finance.withdrawals.update', $withdrawal) }}" class="mt-4 grid gap-2 sm:grid-cols-[1fr_2fr_auto]">
                        @csrf @method('PATCH')
                        <select name="status" required class="rounded border border-gray-300 px-3 py-2 text-sm">
                            @foreach ($nextStatuses as $status)
                                <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                        <input name="admin_note" maxlength="1000" placeholder="Catatan Admin (wajib saat menolak)" class="rounded border border-gray-300 px-3 py-2 text-sm">
                        @if (in_array('paid', $nextStatuses, true))
                            <label class="flex items-center gap-2 text-xs text-gray-700 sm:col-span-2"><input type="checkbox" name="transfer_completed" value="1" required> Saya mengonfirmasi transfer sudah benar-benar dilakukan.</label>
                        @endif
                        <button class="rounded bg-slate-900 px-4 py-2 text-sm font-bold text-white">Perbarui status</button>
                    </form>
                @elseif ($withdrawal->admin_note)
                    <p class="mt-2 text-sm text-gray-500">Catatan: {{ $withdrawal->admin_note }}</p>
                @endif
            </article>
        @empty
            <p class="rounded-xl bg-white p-6 text-sm text-gray-500">Tidak ada pengajuan pencairan aktif.</p>
        @endforelse
        {{ $withdrawals->links() }}
    </section>

    <section class="space-y-3">
        <h2 class="text-xl font-bold text-gray-900">Riwayat pencairan</h2>
        @forelse ($withdrawalHistory as $withdrawal)
            <article class="rounded-xl bg-white p-5 shadow-sm">
                <p class="font-bold text-gray-900">#{{ $withdrawal->id }} · {{ $withdrawal->cleaner?->name }} · Rp {{ number_format($withdrawal->amount, 0, ',', '.') }} · {{ ucfirst($withdrawal->status) }}</p>
                <p class="mt-1 text-sm text-gray-600">{{ $withdrawal->payoutAccount?->provider_name }} · {{ $withdrawal->payoutAccount?->account_number }} · {{ $withdrawal->processed_at?->format('d M Y, H:i') }}</p>
                @if ($withdrawal->admin_note)<p class="mt-1 text-sm text-gray-500">Catatan: {{ $withdrawal->admin_note }}</p>@endif
                @foreach ($withdrawal->events as $event)
                    <p class="mt-1 text-xs text-gray-500">{{ $event->created_at->format('d M Y, H:i') }} · {{ $event->old_status ? ucfirst($event->old_status).' → ' : '' }}{{ ucfirst($event->new_status) }}@if($event->note) — {{ $event->note }}@endif</p>
                @endforeach
            </article>
        @empty
            <p class="rounded-xl bg-white p-6 text-sm text-gray-500">Belum ada pencairan yang selesai atau ditolak.</p>
        @endforelse
        {{ $withdrawalHistory->links() }}
    </section>
</section>
@endsection
