<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cleaner;
use App\Models\CleanerIssue;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $orders = Order::with(['service', 'cleanerAssignments.cleaner'])->orderBy('created_at', 'desc')->paginate(20);
        $activeCleaners = Cleaner::query()
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query->where('role', 'cleaner'))
            ->orderBy('name')
            ->get();
        $pendingCount = Order::where('status', 'pending')->count();
        $confirmedCount = Order::where('status', 'dikonfirmasi')->count();
        $completedCount = Order::where('status', 'selesai')->count();
        $pendingCleanerIssues = CleanerIssue::query()
            ->whereIn('status', ['pending', 'reviewing', 'waiting_customer'])
            ->with(['cleaner', 'assignment.order'])
            ->latest()
            ->limit(5)
            ->get();
        $pendingCleanerIssueCount = CleanerIssue::query()
            ->whereIn('status', ['pending', 'reviewing', 'waiting_customer'])
            ->count();

        return view('admin.dashboard', compact(
            'orders',
            'activeCleaners',
            'pendingCount',
            'confirmedCount',
            'completedCount',
            'pendingCleanerIssues',
            'pendingCleanerIssueCount'
        ));
    }

    public function updateStatus(Request $request, $orderId)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,dikonfirmasi,dikerjakan,selesai,dibatalkan',
        ]);

        DB::transaction(function () use ($validated, $orderId) {
            $order = Order::with('user')
                ->lockForUpdate()
                ->findOrFail($orderId);
            $oldStatus = $order->status;
            $order->update(['status' => $validated['status']]);

            if ($validated['status'] === 'dibatalkan') {
                $activeAssignments = $order->cleanerAssignments()
                    ->whereIn('status', ['menunggu', 'dikerjakan'])
                    ->lockForUpdate()
                    ->get();

                foreach ($activeAssignments as $assignment) {
                    $assignment->update(['status' => 'dibatalkan']);
                    $assignment->statusHistory()->create([
                        'status' => 'dibatalkan',
                        'changed_at' => now(),
                        'notes' => 'Pesanan dibatalkan oleh Admin.',
                    ]);
                }
            }

            if ($validated['status'] === 'selesai'
                && $oldStatus !== 'selesai'
                && $order->user_id
                && ! $order->is_free
                && ! $order->points_awarded) {
                $order->user->awardPoints(10);
                $order->update(['points_awarded' => true]);
            }
        });

        return back()->with('success', 'Status order berhasil diupdate!');
    }
}
