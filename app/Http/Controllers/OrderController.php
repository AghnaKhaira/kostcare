<?php

namespace App\Http\Controllers;

use App\Models\CleanerCompensationSetting;
use App\Models\Order;
use App\Models\Service;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function create($serviceId)
    {
        $service = Service::findOrFail($serviceId);
        $user = auth()->user();

        // Check if user wants to redeem free service
        $canRedeem = $user && $user->canRedeemFreeService();
        $favoriteService = $user?->favorite_service;

        return view('orders.create', compact('service', 'canRedeem', 'favoriteService'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'customer_address' => 'required|string',
            'booking_date' => 'required|date|after_or_equal:today',
            'booking_time' => 'required|date_format:H:i',
            'notes' => 'nullable|string',
            'use_points' => 'nullable|boolean',
        ]);

        $user = auth()->user();
        $service = Service::findOrFail($validated['service_id']);
        $compensation = CleanerCompensationSetting::current();
        $isFree = false;

        // Check if user wants to use points for free service
        if ($user && $request->has('use_points') && $request->use_points) {
            if ($user->canRedeemFreeService()) {
                // Check if this is user's favorite service
                if ($user->favorite_service == $service->id) {
                    $isFree = true;
                    $user->redeemPoints(100);
                } else {
                    return back()->with('error', 'Poin hanya bisa digunakan untuk layanan yang paling sering kamu pesan!')->withInput();
                }
            } else {
                return back()->with('error', 'Poin kamu belum cukup untuk redeem gratis!')->withInput();
            }
        }

        // Generate order number
        $orderNumber = 'KC-'.date('Ymd').'-'.str_pad(Order::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);

        $order = Order::create([
            'order_number' => $orderNumber,
            'service_id' => $validated['service_id'],
            'service_price_snapshot' => $service->price,
            'cleaner_percentage_snapshot' => $compensation->cleaner_percentage,
            'company_percentage_snapshot' => $compensation->company_percentage,
            'user_id' => $user?->id,
            'mahasiswa_name' => $validated['customer_name'],
            'mahasiswa_phone' => $validated['customer_phone'],
            'mahasiswa_address' => $validated['customer_address'],
            'booking_date' => $validated['booking_date'],
            'booking_time' => $validated['booking_time'],
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
            'is_free' => $isFree,
        ]);

        return redirect()->route('orders.success', $order->id)
            ->with('success', $isFree ? 'Yeay! Order gratis berhasil menggunakan poin!' : 'Order berhasil dibuat!');
    }

    public function success($orderId)
    {
        $order = Order::with('service')->findOrFail($orderId);

        return view('orders.success', compact('order'));
    }
}
