@extends('layouts.app')

@section('title', 'KostCare - Jasa Bersih Kosan Telkom University')

@section('content')
<!-- Hero Section -->
<section class="gradient-bg text-white py-20">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
            <!-- Left Content -->
            <div>
                <h1 class="text-5xl md:text-6xl font-bold mb-6 animate-fade-in">
                    Kamar Bersih, Hidup Lebih Nyaman! ✨
                </h1>
                <p class="text-xl md:text-2xl mb-8 text-gray-100">
                    Jasa pembersihan kamar kosan & kontrakan terpercaya di sekitar Telkom University
                </p>
                <a href="#services" class="inline-block bg-white text-red-600 px-8 py-4 rounded-full font-semibold text-lg hover:bg-gray-100 transition transform hover:scale-105 shadow-lg">
                    Pesan Sekarang <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
            <!-- Right Image -->
            <div class="hidden md:flex justify-center">
                <img src="https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=500&h=500&fit=crop" alt="Cleaning Service" class="rounded-2xl shadow-2xl object-cover h-96 w-full">
            </div>
        </div>
    </div>
</section>

<!-- Why Choose Us -->
<section class="py-16">
    <div class="container mx-auto px-4">
        <h2 class="text-4xl font-bold text-center mb-12 text-gray-800">Kenapa Pilih KostCare?</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="bg-white p-8 rounded-xl shadow-lg text-center card-hover">
                <div class="text-5xl mb-4">⚡</div>
                <h3 class="text-xl font-semibold mb-3 text-gray-800">Cepat & Praktis</h3>
                <p class="text-gray-600">Booking mudah, layanan cepat, hasil maksimal</p>
            </div>
            <div class="bg-white p-8 rounded-xl shadow-lg text-center card-hover">
                <div class="text-5xl mb-4">💯</div>
                <h3 class="text-xl font-semibold mb-3 text-gray-800">Profesional</h3>
                <p class="text-gray-600">Tim dan peralatan lengkap</p>
            </div>
            <div class="bg-white p-8 rounded-xl shadow-lg text-center card-hover">
                <div class="text-5xl mb-4">💰</div>
                <h3 class="text-xl font-semibold mb-3 text-gray-800">Harga Terjangkau</h3>
                <p class="text-gray-600">Harga mahasiswa, kualitas premium</p>
            </div>
        </div>
    </div>
</section>

<!-- Services Section -->
<section id="services" class="py-16 bg-gray-100">
    <div class="container mx-auto px-4">
        <h2 class="text-4xl font-bold text-center mb-4 text-gray-800">Paket Layanan Kami</h2>
        <p class="text-center text-gray-600 mb-12">Pilih paket yang sesuai dengan kebutuhan Anda</p>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach($services as $service)
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden card-hover">
                <div class="gradient-bg p-6 text-white">
                    <h3 class="text-2xl font-bold mb-2">{{ $service->name }}</h3>
                    <div class="text-4xl font-bold">Rp {{ number_format($service->price, 0, ',', '.') }}</div>
                </div>
                <div class="p-6">
                    <p class="text-gray-600 mb-6 min-h-[80px]">{{ $service->description }}</p>
                    <a href="{{ route('orders.create', $service->id) }}" class="block w-full text-center bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 text-white py-3 rounded-lg font-semibold hover:from-amber-600 hover:via-orange-600 hover:to-red-700 transition shadow-md">
                        Pesan Sekarang
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Testimonial Section -->
<section class="py-16">
    <div class="container mx-auto px-4">
        <h2 class="text-4xl font-bold text-center mb-12 text-gray-800">Kata Mereka</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover">
                <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&h=200&fit=crop" alt="Ahmad" class="w-full h-40 object-cover">
                <div class="p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 rounded-full flex items-center justify-center text-white font-bold">A</div>
                        <div class="ml-4">
                            <h4 class="font-semibold">Ahmad</h4>
                            <div class="text-yellow-400 text-sm">⭐⭐⭐⭐⭐</div>
                        </div>
                    </div>
                    <p class="text-gray-600">"Kosan jadi bersih banget! Pelayanan ramah dan cepat 👍"</p>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover">
                <img src="https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=400&h=200&fit=crop" alt="Siti" class="w-full h-40 object-cover">
                <div class="p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 rounded-full flex items-center justify-center text-white font-bold">S</div>
                        <div class="ml-4">
                            <h4 class="font-semibold">Siti</h4>
                            <div class="text-yellow-400 text-sm">⭐⭐⭐⭐⭐</div>
                        </div>
                    </div>
                    <p class="text-gray-600">"Harga terjangkau untuk mahasiswa, hasilnya memuaskan!"</p>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover">
                <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=400&h=200&fit=crop" alt="Budi" class="w-full h-40 object-cover">
                <div class="p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-r from-amber-500 via-orange-500 to-red-600 rounded-full flex items-center justify-center text-white font-bold">B</div>
                        <div class="ml-4">
                            <h4 class="font-semibold">Budi</h4>
                            <div class="text-yellow-400 text-sm">⭐⭐⭐⭐⭐</div>
                        </div>
                    </div>
                    <p class="text-gray-600">"Recommended! Ga perlu repot bersih-bersih sendiri lagi"</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Portfolio/Gallery Section -->
<section class="py-16 bg-gradient-to-b from-white to-gray-50">
    <div class="container mx-auto px-4">
        <h2 class="text-4xl font-bold text-center mb-4 text-gray-800">Galeri Pekerjaan Kami</h2>
        <p class="text-center text-gray-600 mb-12">Lihat hasil cleaning yang memuaskan dari klien kami</p>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Gallery Item 1 -->
            <div class="rounded-lg overflow-hidden shadow-lg card-hover">
                <img src="https://images.unsplash.com/photo-1584825122996-41eb2a28749d?w=400&h=300&fit=crop" alt="Cleaning Work 1" class="w-full h-64 object-cover">
                <div class="bg-white p-4">
                    <p class="text-gray-700 font-semibold text-sm">Kamar Bersih Menyeluruh</p>
                </div>
            </div>
            <!-- Gallery Item 2 -->
            <div class="rounded-lg overflow-hidden shadow-lg card-hover">
                <img src="https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop" alt="Cleaning Work 2" class="w-full h-64 object-cover">
                <div class="bg-white p-4">
                    <p class="text-gray-700 font-semibold text-sm">Pembersihan Profesional</p>
                </div>
            </div>
            <!-- Gallery Item 3 -->
            <div class="rounded-lg overflow-hidden shadow-lg card-hover">
                <img src="https://images.unsplash.com/photo-1559027615-cd2628902d4a?w=400&h=300&fit=crop" alt="Cleaning Work 3" class="w-full h-64 object-cover">
                <div class="bg-white p-4">
                    <p class="text-gray-700 font-semibold text-sm">Kamar Siap Huni</p>
                </div>
            </div>
            <!-- Gallery Item 4 -->
            <div class="rounded-lg overflow-hidden shadow-lg card-hover">
                <img src="https://images.unsplash.com/photo-1552143161-7a88fb7ce338?w=400&h=300&fit=crop" alt="Cleaning Work 4" class="w-full h-64 object-cover">
                <div class="bg-white p-4">
                    <p class="text-gray-700 font-semibold text-sm">Detail Cleaning Sempurna</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="gradient-bg text-white py-16">
    <div class="container mx-auto px-4 text-center">
        <h2 class="text-4xl font-bold mb-6">Siap Punya Kamar Bersih?</h2>
        <p class="text-xl mb-8">Pesan sekarang dan nikmati kamar yang bersih dan nyaman!</p>
        <a href="#services" class="inline-block bg-white text-red-600 px-8 py-4 rounded-full font-semibold text-lg hover:bg-gray-100 transition transform hover:scale-105 shadow-lg">
            Mulai Booking
        </a>
    </div>
</section>
@endsection
