<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Cleaner KostCare')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 shadow-sm backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ auth('cleaner')->check() ? route('cleaner.dashboard') : route('cleaner.login') }}" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-400 to-orange-600 text-white">
                    <i class="fa-solid fa-broom"></i>
                </span>
                <span>
                    <span class="block text-lg font-extrabold tracking-tight text-slate-900">KostCare</span>
                    <span class="block text-xs font-medium text-slate-500">Area Petugas Kebersihan</span>
                </span>
            </a>
            @auth('cleaner')
                <div class="hidden items-center gap-5 md:flex">
                    <a href="{{ route('cleaner.dashboard') }}" class="text-sm font-semibold text-slate-600 hover:text-orange-600">Ringkasan</a>
                    <a href="{{ route('cleaner.tasks.index') }}" class="text-sm font-semibold text-slate-600 hover:text-orange-600">Tugas</a>
                    <a href="{{ route('cleaner.issues.index') }}" class="text-sm font-semibold text-slate-600 hover:text-orange-600">Lapor Kendala</a>
                    <a href="{{ route('cleaner.services.index') }}" class="text-sm font-semibold text-slate-600 hover:text-orange-600">Informasi Layanan</a>
                    <a href="{{ route('cleaner.inventory.index') }}" class="text-sm font-semibold text-slate-600 hover:text-orange-600">Bahan & Alat</a>
                    <a href="{{ route('cleaner.history') }}" class="text-sm font-semibold text-slate-600 hover:text-orange-600">Riwayat</a>
                    <a href="{{ route('cleaner.honorariums') }}" class="text-sm font-semibold text-slate-600 hover:text-orange-600">Honor</a>
                    <a href="{{ route('cleaner.wallet') }}" class="text-sm font-semibold text-slate-600 hover:text-orange-600">Dompet</a>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-sm font-semibold text-slate-700 sm:block">{{ auth('cleaner')->user()->cleaner->name }}</span>
                    <form method="POST" action="{{ route('cleaner.logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-600 hover:border-red-200 hover:text-red-600">
                            Keluar
                        </button>
                    </form>
                </div>
            @endauth
        </div>
        @auth('cleaner')
            <nav class="flex gap-2 overflow-x-auto border-t border-slate-100 px-4 py-2 md:hidden">
                <a href="{{ route('cleaner.dashboard') }}" class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-orange-50">Ringkasan</a>
                <a href="{{ route('cleaner.tasks.index') }}" class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-orange-50">Tugas</a>
                <a href="{{ route('cleaner.issues.index') }}" class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-orange-50">Lapor Kendala</a>
                <a href="{{ route('cleaner.services.index') }}" class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-orange-50">Informasi Layanan</a>
                <a href="{{ route('cleaner.inventory.index') }}" class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-orange-50">Bahan & Alat</a>
                <a href="{{ route('cleaner.history') }}" class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-orange-50">Riwayat</a>
                <a href="{{ route('cleaner.honorariums') }}" class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-orange-50">Honor</a>
                <a href="{{ route('cleaner.wallet') }}" class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-orange-50">Dompet</a>
            </nav>
        @endauth
    </header>

    <main class="mx-auto min-h-[calc(100vh-9rem)] max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                <i class="fa-solid fa-circle-check mr-2"></i>{{ session('success') }}
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-semibold">Periksa kembali:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white px-4 py-5 text-center text-xs text-slate-500">
        KostCare · Ruang kerja Petugas Kebersihan
    </footer>
</body>
</html>
