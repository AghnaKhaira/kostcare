@extends('layouts.app')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gray-50">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-8">
        <h1 class="text-2xl font-bold text-gray-800 mb-6 text-center">Logout</h1>
        
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full bg-red-500 text-white py-3 rounded-lg font-semibold hover:bg-red-600 transition">
                <i class="fas fa-sign-out-alt mr-2"></i>Logout Sekarang
            </button>
        </form>
        
        <div class="text-center mt-4">
            <a href="{{ route('home') }}" class="text-red-600 hover:text-red-700">
                <i class="fas fa-arrow-left mr-2"></i>Kembali ke Home
            </a>
        </div>
    </div>
</div>
@endsection
