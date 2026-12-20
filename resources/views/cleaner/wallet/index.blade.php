@extends('layouts.cleaner')

@section('title', 'Dompet Cleaner · KostCare')

@section('content')
<section class="space-y-6">
    <div>
        <p class="text-sm font-semibold text-orange-600">Pembayaran manual KostCare</p>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Dompet Cleaner</h1>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Saldo tersedia', $summary['available_balance'], 'text-emerald-700'],
            ['Saldo tertunda', $summary['pending_balance'], 'text-amber-700'],
            ['Total honor', $summary['earned_total'], 'text-slate-900'],
            ['Sudah dicairkan', $summary['withdrawn_total'], 'text-blue-700'],
        ] as [$label, $amount, $color])
            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500">{{ $label }}</p>
                <p class="mt-2 text-xl font-extrabold {{ $color }}">Rp {{ number_format($amount, 0, ',', '.') }}</p>
            </article>
        @endforeach
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Rekening pencairan</h2>
                <p class="mt-1 text-xs text-slate-500">Nomor rekening ditampilkan tersamarkan.</p>
            </div>
            @forelse ($accounts as $account)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 p-4">
                    <div>
                        <p class="font-bold text-slate-900">{{ $account->provider_name }} · {{ ucfirst($account->account_type) }}</p>
                        <p class="text-sm text-slate-600">{{ $account->masked_account_number }} · {{ $account->account_holder_name }}</p>
                        @if ($account->is_primary)<span class="text-xs font-bold text-emerald-700">Rekening utama</span>@endif
                    </div>
                    @unless ($account->is_primary)
                        <form method="POST" action="{{ route('cleaner.payout-accounts.primary', $account) }}">
                            @csrf @method('PATCH')
                            <button class="text-sm font-semibold text-orange-700">Jadikan utama</button>
                        </form>
                    @endunless
                </div>
            @empty
                <p class="text-sm text-slate-500">Tambahkan rekening atau e-wallet untuk mengajukan pencairan.</p>
            @endforelse
            <form method="POST" action="{{ route('cleaner.payout-accounts.store') }}" class="grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2">
                @csrf
                <select name="account_type" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="bank">Bank</option><option value="ewallet">E-wallet</option></select>
                <input name="provider_name" required maxlength="100" placeholder="Nama bank/e-wallet" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input name="account_number" required pattern="[0-9]{6,34}" placeholder="Nomor rekening/akun" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input name="account_holder_name" required maxlength="255" placeholder="Nama pemilik akun" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <label class="flex items-center gap-2 text-sm text-slate-600 sm:col-span-2"><input type="checkbox" name="is_primary" value="1" class="rounded border-slate-300"> Jadikan rekening utama</label>
                <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white sm:col-span-2">Simpan rekening</button>
            </form>
        </section>

        <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Ajukan pencairan</h2>
                <p class="mt-1 text-sm text-slate-500">Saldo akan dicadangkan selama pengajuan diproses Admin.</p>
            </div>
            @if ($accounts->isNotEmpty())
                <form method="POST" action="{{ route('cleaner.withdrawals.store') }}" class="space-y-3">
                    @csrf
                    <label class="block text-sm font-semibold text-slate-700">Rekening tujuan
                        <select name="payout_account_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->provider_name }} · {{ $account->masked_account_number }}{{ $account->is_primary ? ' · Utama' : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">Jumlah (Rp)
                        <input type="number" name="amount" min="1" max="{{ $summary['available_balance'] }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </label>
                    <button class="w-full rounded-lg bg-orange-700 px-4 py-3 font-bold text-white hover:bg-orange-800">Kirim pengajuan pencairan</button>
                </form>
            @else
                <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800">Tambahkan rekening terlebih dahulu.</p>
            @endif
            <div class="border-t border-slate-100 pt-4">
                <h3 class="font-semibold text-slate-800">Status pengajuan</h3>
                @forelse ($withdrawals as $withdrawal)
                    <p class="mt-2 text-sm text-slate-600">#{{ $withdrawal->id }} · Rp {{ number_format($withdrawal->amount, 0, ',', '.') }} · {{ ucfirst($withdrawal->status) }}@if($withdrawal->admin_note)<span class="block text-xs text-slate-500">Catatan Admin: {{ $withdrawal->admin_note }}</span>@endif</p>
                @empty
                    <p class="mt-2 text-sm text-slate-500">Belum ada pengajuan pencairan.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-bold text-slate-900">Riwayat transaksi</h2>
        <div class="mt-4 divide-y divide-slate-100">
            @forelse ($transactions as $transaction)
                <div class="flex flex-wrap justify-between gap-2 py-3 text-sm">
                    <div>
                        <p class="font-semibold text-slate-800">{{ $transaction->description }}</p>
                        <p class="text-xs text-slate-500">{{ $transaction->created_at->format('d M Y, H:i') }} · {{ str_replace('_', ' ', $transaction->status) }}</p>
                    </div>
                    <p class="font-bold {{ str_contains($transaction->transaction_type, 'credit') ? 'text-emerald-700' : 'text-slate-800' }}">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</p>
                </div>
            @empty
                <p class="py-5 text-sm text-slate-500">Belum ada transaksi.</p>
            @endforelse
        </div>
        {{ $transactions->links() }}
    </section>
</section>
@endsection
