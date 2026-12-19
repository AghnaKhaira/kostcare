<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $orders = Order::with('service')->orderBy('created_at', 'desc')->paginate(20);
        $pendingCount = Order::where('status', 'pending')->count();
        $confirmedCount = Order::where('status', 'dikonfirmasi')->count();
        $completedCount = Order::where('status', 'selesai')->count();

        return view('admin.dashboard', compact('orders', 'pendingCount', 'confirmedCount', 'completedCount'));
    }

    public function updateStatus(Request $request, $orderId)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,dikonfirmasi,dikerjakan,selesai,dibatalkan',
        ]);

        $order = Order::with('user')->findOrFail($orderId);
        $oldStatus = $order->status;
        $order->update(['status' => $validated['status']]);

        // Award points when order is completed (only for logged in users and non-free orders)
        if ($validated['status'] === 'selesai' && $oldStatus !== 'selesai' && $order->user_id && !$order->is_free && !$order->points_awarded) {
            $order->user->awardPoints(10);
            $order->update(['points_awarded' => true]);
        }

        return back()->with('success', 'Status order berhasil diupdate!');
    }
}
