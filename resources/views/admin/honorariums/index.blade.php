@extends('layouts.admin')

@section('title', 'Kelola Honor Cleaner · KostCare')

@section('content')
<main class="container mx-auto space-y-8 px-4 py-8">
    <header>
        <h1 class="text-3xl font-bold text-gray-900">Kelola Honor Cleaner</h1>
        <p class="mt-2 text-sm text-gray-600">Pembagian honor baru diterapkan pada pesanan berikutnya; snapshot order lama tetap berlaku.</p>
    </header>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.honorariums.percentage') }}" class="grid gap-4 rounded-xl bg-white p-6 shadow-sm md:grid-cols-3">
        @csrf
        @method('PATCH')
        <div class="md:col-span-3">
            <h2 class="text-lg font-bold text-gray-900">Pengaturan persentase</h2>
            <p class="text-sm text-gray-500">Total persentase Cleaner dan KostCare harus tepat 100%.</p>
        </div>
        <label class="text-sm font-semibold text-gray-700">Cleaner (%)
            <input type="number" name="cleaner_percentage" min="1" max="99" required value="{{ old('cleaner_percentage', $settings->cleaner_percentage) }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
        </label>
        <label class="text-sm font-semibold text-gray-700">KostCare (%)
            <input type="number" name="company_percentage" min="1" max="99" required value="{{ old('company_percentage', $settings->company_percentage) }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
        </label>
        <label class="text-sm font-semibold text-gray-700">Versi perjanjian
            <input name="agreement_version" required value="{{ old('agreement_version', $settings->agreement_version) }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
        </label>
        <button class="rounded-lg bg-slate-900 px-4 py-2 font-bold text-white md:col-span-3">Simpan persentase</button>
    </form>

    @if ($selectedCleaner)
        <section class="rounded-xl bg-white p-6 shadow-sm">
            <a href="{{ route('admin.honorariums.index') }}" class="text-sm font-semibold text-purple-700">← Semua Cleaner</a>
            <h2 class="mt-3 text-xl font-bold text-gray-900">Riwayat honor · {{ $selectedCleaner->name }}</h2>
        </section>
    @else
        <section class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-gray-900">Rekap per Cleaner</h2>
            <div class="mt-4 divide-y divide-gray-100">
                @forelse ($cleaners as $cleaner)
                    <a href="{{ route('admin.honorariums.show', $cleaner->id) }}" class="flex flex-wrap justify-between gap-2 py-3 hover:text-purple-700">
                        <span class="font-semibold">{{ $cleaner->name }}</span>
                        <span class="text-sm">Total honor: Rp {{ number_format($cleaner->total_honorarium ?? 0, 0, ',', '.') }} · Lihat rincian →</span>
                    </a>
                @empty
                    <p class="py-4 text-sm text-gray-500">Belum ada honor yang tercatat.</p>
                @endforelse
            </div>
            {{ $cleaners->links() }}
        </section>
    @endif

    <section class="space-y-3">
        <h2 class="text-xl font-bold text-gray-900">{{ $selectedCleaner ? 'Riwayat honor' : 'Daftar honor' }}</h2>
        @forelse ($honorariums as $honorarium)
            <article class="flex flex-col justify-between gap-4 rounded-xl bg-white p-5 shadow-sm md:flex-row md:items-center">
                <div>
                    <p class="font-bold text-gray-900">{{ $honorarium->cleaner?->name }} · {{ $honorarium->order?->order_number }}</p>
                    <p class="text-sm text-gray-600">{{ $honorarium->order?->service?->name }} · {{ $honorarium->created_at?->format('d M Y') }}</p>
                    <p class="mt-1 text-sm text-gray-700">Harga Rp {{ number_format($honorarium->service_price, 0, ',', '.') }} · Cleaner {{ $honorarium->cleaner_percentage }}% = <strong>Rp {{ number_format($honorarium->cleaner_amount, 0, ',', '.') }}</strong> · KostCare Rp {{ number_format($honorarium->company_amount, 0, ',', '.') }}</p>
                </div>
                @if ($honorarium->payment_status === 'pending')
                    <form method="POST" action="{{ route('admin.honorariums.paid', $honorarium->id) }}">
                        @csrf
                        @method('PATCH')
                        <button class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white hover:bg-emerald-800">Verifikasi honor</button>
                    </form>
                @else
                    <span class="h-fit rounded-full bg-green-100 px-3 py-1 text-sm font-bold text-green-800">Lunas · {{ $honorarium->paid_at?->format('d M Y') }}</span>
                @endif
            </article>
        @empty
            <p class="rounded-xl bg-white p-6 text-sm text-gray-500">Belum ada data honor.</p>
        @endforelse
        {{ $honorariums->links() }}
    </section>
</main>
@endsection
