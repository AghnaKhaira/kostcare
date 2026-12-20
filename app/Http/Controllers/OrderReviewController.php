<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderReviewController extends Controller
{
    public function store(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        abort_unless($order->status === 'selesai', 404);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($order->review()->exists()) {
            return back()->withErrors([
                'rating' => 'Pesanan ini sudah diberi rating.',
            ]);
        }

        $order->review()->create([
            'user_id' => $request->user()->id,
            'service_id' => $order->service_id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return back()->with('success', 'Terima kasih, rating pesanan berhasil dikirim.');
    }
}
