<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Dashboard - KostCare')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Admin Navbar -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-2">
                    <i class="fas fa-broom text-3xl text-purple-600"></i>
                    <span class="text-2xl font-bold gradient-bg bg-clip-text text-transparent">KostCare Admin</span>
                </a>
                <div class="flex flex-wrap items-center justify-end gap-4">
                    <a href="{{ route('home') }}" target="_blank" class="text-gray-700 hover:text-purple-600 transition">
                        <i class="fas fa-external-link-alt mr-2"></i>Lihat Website
                    </a>
                    <a href="{{ route('admin.dashboard') }}" class="text-gray-700 hover:text-purple-600 transition font-semibold">
                        <i class="fas fa-chart-line mr-2"></i>Dashboard
                    </a>
                    <a href="{{ route('admin.honorariums.index') }}" class="text-gray-700 hover:text-purple-600 transition">
                        <i class="fas fa-wallet mr-2"></i>Honor
                    </a>
                    <a href="{{ route('admin.cleaner-finance.index') }}" class="text-gray-700 hover:text-purple-600 transition">
                        <i class="fas fa-money-check-alt mr-2"></i>Keuangan Cleaner
                    </a>
                    <div class="flex items-center space-x-3">
                        <div class="flex items-center space-x-2">
                            <div class="w-8 h-8 bg-purple-600 rounded-full flex items-center justify-center text-white font-bold text-sm">
                                {{ substr(auth('admin')->user()->name, 0, 1) }}
                            </div>
                            <span class="text-sm font-medium text-gray-700">{{ auth('admin')->user()->name }}</span>
                        </div>
                        <form action="{{ route('admin.logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="text-red-600 hover:text-red-700 transition font-semibold">
                                <i class="fas fa-sign-out-alt mr-2"></i>Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    @yield('content')

    <!-- Admin Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-20">
        <div class="container mx-auto px-4 text-center">
            <p class="text-gray-400">&copy; 2026 KostCare Admin Panel. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
