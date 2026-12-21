<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserDashboardController extends Controller
{
    public function __construct()
    {
        // Middleware applied at route level
    }

    public function index()
    {
        $user = auth()->user();
        $orders = $user->orders()->with(['service', 'review', 'cleanerAssignments.photos'])->latest()->paginate(10);
        $completedOrders = $user->orders()->where('status', 'selesai')->count();
        $pendingOrders = $user->orders()->whereIn('status', ['pending', 'dikonfirmasi', 'dikerjakan'])->count();
        
        return view('user.dashboard', compact('user', 'orders', 'completedOrders', 'pendingOrders'));
    }
}
