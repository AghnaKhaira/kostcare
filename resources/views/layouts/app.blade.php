<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'KostCare - Jasa Bersih Kosan Telkom University')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #FCD34D 0%, #FBBF24 25%, #F97316 50%, #EA580C 75%, #DC2626 100%);
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navbar -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <a href="{{ route('home') }}" class="flex items-center space-x-2">
                    <img src="{{ asset('images/logo.png') }}" alt="KostCare Logo" class="h-12 w-12 object-contain">
                    <span class="text-2xl font-bold bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 bg-clip-text text-transparent">KostCare</span>
                </a>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex space-x-6 items-center">
                    <a href="{{ route('home') }}" class="text-gray-700 hover:text-red-600 transition font-medium">Beranda</a>
                    <a href="{{ route('home') }}#services" class="text-gray-700 hover:text-red-600 transition font-medium">Layanan</a>
                    
                    @auth
                        <!-- User Menu for logged in users -->
                        <div class="relative group">
                            <button class="flex items-center space-x-2 bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 text-white px-4 py-2 rounded-lg hover:from-amber-600 hover:via-orange-600 hover:to-red-700 transition">
                                <i class="fas fa-coins"></i>
                                <span class="font-semibold">{{ auth()->user()->points }} Poin</span>
                                <i class="fas fa-chevron-down text-xs"></i>
                            </button>
                            <div class="absolute right-0 mt-2 w-56 bg-white rounded-lg shadow-xl border hidden group-hover:block">
                                <div class="p-4 border-b">
                                    <p class="text-sm text-gray-600">Halo,</p>
                                    <p class="font-semibold text-gray-800">{{ auth()->user()->name }}</p>
                                </div>
                                <a href="{{ route('user.dashboard') }}" class="block px-4 py-3 hover:bg-amber-50 transition">
                                    <i class="fas fa-tachometer-alt mr-2 text-amber-500"></i>Dashboard
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-3 hover:bg-red-50 transition text-red-600">
                                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <!-- Login/Register buttons for guests -->
                        <a href="{{ route('login') }}" class="text-gray-700 hover:text-red-600 transition font-medium">
                            <i class="fas fa-sign-in-alt mr-1"></i>Login
                        </a>
                        <a href="{{ route('register') }}" class="bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 text-white px-4 py-2 rounded-lg hover:from-amber-600 hover:via-orange-600 hover:to-red-700 transition font-medium">
                            <i class="fas fa-user-plus mr-1"></i>Daftar
                        </a>
                    @endauth
                </div>

                <!-- Mobile Menu Button -->
                <button id="mobile-menu-button" class="md:hidden text-gray-700 hover:text-red-600 focus:outline-none">
                    <i class="fas fa-bars text-2xl"></i>
                </button>
            </div>

            <!-- Mobile Menu -->
            <div id="mobile-menu" class="hidden md:hidden mt-4 pb-4 space-y-3">
                <a href="{{ route('home') }}" class="block text-gray-700 hover:text-red-600 transition py-2 border-b font-medium">
                    <i class="fas fa-home mr-2"></i>Beranda
                </a>
                <a href="{{ route('home') }}#services" class="block text-gray-700 hover:text-red-600 transition py-2 border-b font-medium">
                    <i class="fas fa-broom mr-2"></i>Layanan
                </a>
                
                @auth
                    <!-- User section for logged in users -->
                    <div class="pt-2 border-t">
                        <div class="bg-gradient-to-r from-amber-50 via-orange-50 to-red-50 p-3 rounded-lg mb-2">
                            <p class="text-sm text-gray-600">Poin Kamu</p>
                            <p class="text-2xl font-bold bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 bg-clip-text text-transparent">
                                <i class="fas fa-coins mr-1"></i>{{ auth()->user()->points }}
                            </p>
                        </div>
                        <a href="{{ route('user.dashboard') }}" class="block text-gray-700 hover:text-red-600 transition py-2 border-b font-medium">
                            <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left text-red-600 hover:text-red-700 transition py-2 font-medium">
                                <i class="fas fa-sign-out-alt mr-2"></i>Logout
                            </button>
                        </form>
                    </div>
                @else
                    <!-- Login/Register for guests -->
                    <div class="pt-2 border-t space-y-2">
                        <a href="{{ route('login') }}" class="block text-gray-700 hover:text-red-600 transition py-2 border-b font-medium">
                            <i class="fas fa-sign-in-alt mr-2"></i>Login
                        </a>
                        <a href="{{ route('register') }}" class="block bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 text-white hover:from-amber-600 hover:via-orange-600 hover:to-red-700 transition py-2 px-4 rounded-lg text-center font-medium">
                            <i class="fas fa-user-plus mr-2"></i>Daftar
                        </a>
                    </div>
                @endauth
            </div>
        </div>
    </nav>

    <script>
        // Mobile menu toggle
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');
        
        if (mobileMenuButton && mobileMenu) {
            mobileMenuButton.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
                const icon = mobileMenuButton.querySelector('i');
                if (mobileMenu.classList.contains('hidden')) {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                } else {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                }
            });
        }
    </script>

    @yield('content')

    <!-- Footer -->
    <footer class="gradient-bg text-white py-12 mt-20">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h3 class="text-2xl font-bold mb-4">KostCare</h3>
                    <p class="text-gray-200">Solusi bersih kosan terpercaya di sekitar Telkom University</p>
                </div>
                <div>
                    <h4 class="text-xl font-semibold mb-4">Kontak</h4>
                    <p class="text-gray-200"><i class="fas fa-phone mr-2"></i> +62 xxx xxxx xxxx</p>
                    <p class="text-gray-200"><i class="fas fa-envelope mr-2"></i> info@kostcare.com</p>
                </div>
                <div>
                    <h4 class="text-xl font-semibold mb-4">Sosial Media</h4>
                    <div class="flex space-x-4">
                        <a href="https://www.instagram.com/kostcare_" class="text-xl hover:text-gray-300 transition"><i class="fab fa-instagram"></i> @kostcare_ </a>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-300 mt-8 pt-8 text-center">
                <p>&copy; 2026 KostCare. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>
