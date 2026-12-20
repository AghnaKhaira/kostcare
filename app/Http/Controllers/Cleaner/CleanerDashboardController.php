<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use App\Models\CleanerAssignment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class CleanerDashboardController extends Controller
{
    public function index()
    {
        $cleaner = Auth::guard('cleaner')->user()->cleaner;
        $counts = CleanerAssignment::query()
            ->forCleaner($cleaner)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentAssignments = CleanerAssignment::query()
            ->forCleaner($cleaner)
            ->with('order.service')
            ->orderByDesc('assigned_at')
            ->limit(5)
            ->get();

        $upcomingAssignment = CleanerAssignment::query()
            ->forCleaner($cleaner)
            ->whereIn('status', ['menunggu', 'dikerjakan'])
            ->with('order.service')
            ->get()
            ->filter(function (CleanerAssignment $assignment) {
                $order = $assignment->order;

                if (! $order || $order->status === 'dibatalkan' || ! $order->booking_date) {
                    return false;
                }

                return Carbon::parse(
                    $order->booking_date->toDateString().' '.($order->booking_time ?? '00:00:00')
                )->isFuture();
            })
            ->sortBy(fn (CleanerAssignment $assignment) => sprintf(
                '%s %s',
                $assignment->order->booking_date?->toDateString(),
                $assignment->order->booking_time
            ))
            ->first();

        return view('cleaner.dashboard', [
            'cleaner' => $cleaner,
            'totalCount' => $counts->sum(),
            'waitingCount' => $counts->get('menunggu', 0),
            'inProgressCount' => $counts->get('dikerjakan', 0),
            'completedCount' => $counts->get('selesai', 0),
            'recentAssignments' => $recentAssignments,
            'upcomingAssignment' => $upcomingAssignment,
        ]);
    }
}
