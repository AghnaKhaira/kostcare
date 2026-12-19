<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - KostCare</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-gray-800 via-gray-900 to-black min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full mx-4">
        <!-- Card -->
        <div class="bg-gray-800 rounded-2xl shadow-2xl p-8 border border-gray-700">
            <!-- Logo/Title -->
            <div class="text-center mb-8">
                <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-shield-alt text-white text-2xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-white mb-2">Admin Login</h1>
                <p class="text-gray-400">KostCare Admin Panel</p>
            </div>

            <!-- Error Messages -->
            @if(session('error'))
            <div class="mb-6 p-4 bg-red-900/50 border border-red-500 text-red-200 rounded-lg">
                <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
            </div>
            @endif

            @if(session('status'))
            <div class="mb-6 p-4 bg-green-900/50 border border-green-500 text-green-200 rounded-lg">
                <i class="fas fa-check-circle mr-2"></i>{{ session('status') }}
            </div>
            @endif

            @if($errors->any())
            <div class="mb-6 p-4 bg-red-900/50 border border-red-500 text-red-200 rounded-lg">
                <ul>
                    @foreach($errors->all() as $error)
                    <li><i class="fas fa-exclamation-circle mr-2"></i>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <!-- Form -->
            <form method="POST" action="{{ route('admin.login.submit') }}">
                @csrf

                <!-- Email -->
                <div class="mb-5">
                    <label for="email" class="block text-gray-300 font-medium mb-2">
                        <i class="fas fa-envelope mr-2 text-orange-500"></i>Email Admin
                    </label>
                    <input id="email" type="email" 
                        class="w-full px-4 py-3 bg-gray-700 border border-gray-600 text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition" 
                        name="email" value="{{ old('email') }}" required autofocus
                        placeholder="admin@kostcare.com">
                </div>

                <!-- Password -->
                <div class="mb-6">
                    <label for="password" class="block text-gray-300 font-medium mb-2">
                        <i class="fas fa-lock mr-2 text-orange-500"></i>Password
                    </label>
                    <input id="password" type="password" 
                        class="w-full px-4 py-3 bg-gray-700 border border-gray-600 text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition" 
                        name="password" required
                        placeholder="••••••••">
                </div>

                <!-- Remember Me -->
                <div class="mb-6">
                    <label class="flex items-center text-gray-300 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 mr-2 rounded">
                        <span class="text-sm">Ingat Saya</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" 
                    class="w-full bg-gradient-to-r from-orange-600 to-orange-500 text-white py-3 rounded-lg font-semibold hover:from-orange-700 hover:to-orange-600 transform hover:scale-[1.02] transition duration-200 shadow-lg">
                    <i class="fas fa-sign-in-alt mr-2"></i>Login
                </button>
            </form>

            <!-- Demo Info -->
            <div class="mt-6 pt-6 border-t border-gray-700">
                <p class="text-gray-400 text-sm text-center mb-2">
                    <i class="fas fa-info-circle mr-2"></i>Demo Kredensial
                </p>
                <div class="bg-gray-900/50 rounded-lg p-3 text-xs text-gray-300 space-y-1">
                    <p><strong>Email:</strong> admin@kostcare.com</p>
                    <p><strong>Password:</strong> password</p>
                </div>
            </div>
        </div>

        <!-- Back to Home -->
        <div class="text-center mt-6">
            <a href="{{ route('home') }}" class="text-gray-400 hover:text-white transition">
                <i class="fas fa-arrow-left mr-2"></i>Kembali ke Website
            </a>
        </div>
    </div>
</body>
</html>
