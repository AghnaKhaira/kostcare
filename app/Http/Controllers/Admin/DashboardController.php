<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cleaner;
use App\Models\CleanerIssue;
use App\Models\Order;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,perlu_dijadwalkan_ulang,dikonfirmasi,dikerjakan,selesai,dibatalkan'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $ordersQuery = Order::with([
            'service',
            'review.user',
            'cleanerAssignments.cleaner',
            'cleanerAssignments.photos',
        ])->latest();
        if (! empty($filters['search'])) {
            $term = $filters['search'];
            $ordersQuery->where(function ($query) use ($term) {
                $query->where('order_number', 'like', "%{$term}%")
                    ->orWhere('mahasiswa_name', 'like', "%{$term}%")
                    ->orWhere('mahasiswa_phone', 'like', "%{$term}%");
            });
        }
        if (! empty($filters['status'])) {
            $ordersQuery->where('status', $filters['status']);
        }
        if (! empty($filters['service_id'])) {
            $ordersQuery->where('service_id', $filters['service_id']);
        }
        if (! empty($filters['date_from'])) {
            $ordersQuery->whereDate('booking_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $ordersQuery->whereDate('booking_date', '<=', $filters['date_to']);
        }

        $orders = $ordersQuery->paginate(20)->withQueryString();
        $status = $filters['status'] ?? null;
        $viewData = $this->dashboardData();
        $viewData['orders'] = $orders;
        $viewData['status'] = $status;
        $viewData['services'] = Service::query()->orderBy('name')->get();
        $viewData['filters'] = $filters;

        return view('admin.dashboard', $viewData);
    }

    public function filterByStatus(Request $request, string $status)
    {
        if (! in_array($status, ['pending', 'perlu_dijadwalkan_ulang', 'dikonfirmasi', 'dikerjakan', 'selesai', 'dibatalkan'], true)) {
            abort(404);
        }

        $request->merge(['status' => $status]);

        return $this->index($request);
    }

    private function dashboardData(): array
    {
        $totalOrderCount = Order::count();
        $totalCleanerCount = Cleaner::query()
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query->where('role', 'cleaner'))
            ->count();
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

        return compact(
            'totalOrderCount',
            'totalCleanerCount',
            'pendingCount',
            'confirmedCount',
            'completedCount',
            'pendingCleanerIssues',
            'pendingCleanerIssueCount'
        );
    }

    public function show(Order $order)
    {
        $order->load(['service', 'user', 'review.user', 'cleanerAssignments.cleaner', 'cleanerAssignments.photos']);
        $availableCleaners = $this->availableCleanersFor($order);

        return view('admin.orders.show', compact('order', 'availableCleaners'));
    }

    private function availableCleanersFor(Order $order)
    {
        $busyCleanerIds = DB::table('cleaner_assignments')
            ->join('orders', 'orders.id', '=', 'cleaner_assignments.order_id')
            ->whereIn('cleaner_assignments.status', ['assigned', 'menunggu', 'dikerjakan'])
            ->where('orders.id', '!=', $order->id)
            ->whereDate('orders.booking_date', $order->booking_date)
            ->whereTime('orders.booking_time', $order->booking_time)
            ->pluck('cleaner_assignments.cleaner_id');

        return Cleaner::query()
            ->where('is_active', true)
            ->whereNotIn('id', $busyCleanerIds)
            ->whereHas('user', fn ($query) => $query->where('role', 'cleaner'))
            ->orderBy('name')
            ->get();
    }

    public function showTaskPhoto(Order $order, int $assignment, int $photo)
    {
        $taskPhoto = $order->cleanerAssignments()
            ->findOrFail($assignment)
            ->photos()
            ->findOrFail($photo);

        abort_unless(Storage::disk('local')->exists($taskPhoto->file_path), 404);

        $response = Storage::disk('local')->response($taskPhoto->file_path);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function validateOrder(Order $order)
    {
        DB::transaction(function () use ($order) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status !== 'pending') {
                throw ValidationException::withMessages([
                    'order' => 'Hanya pesanan pending yang dapat divalidasi.',
                ]);
            }

            $lockedOrder->update(['status' => 'dikonfirmasi']);
        });

        return redirect()->route('admin.orders.show', $order)->with('success', 'Pesanan berhasil divalidasi.');
    }

    public function requestReschedule(Order $order)
    {
        DB::transaction(function () use ($order) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! in_array($lockedOrder->status, ['pending', 'dikonfirmasi'], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Hanya pesanan yang belum dikerjakan dapat meminta perubahan jadwal.',
                ]);
            }

            $hasActiveAssignment = $lockedOrder->cleanerAssignments()
                ->whereIn('status', ['assigned', 'menunggu', 'dikerjakan'])
                ->exists();
            if ($hasActiveAssignment) {
                throw ValidationException::withMessages([
                    'order' => 'Lepaskan penugasan sebelum meminta pelanggan mengubah jadwal.',
                ]);
            }

            if ($this->availableCleanersFor($lockedOrder)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'order' => 'Masih ada Cleaner yang tersedia untuk jadwal ini.',
                ]);
            }

            $lockedOrder->update(['status' => 'perlu_dijadwalkan_ulang']);
        });

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Pelanggan diminta memilih jadwal baru.');
    }

    public function cancelOrder(Order $order)
    {
        DB::transaction(function () use ($order) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status === 'selesai') {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan yang sudah selesai tidak dapat dibatalkan.',
                ]);
            }
            if ($lockedOrder->status === 'dibatalkan') {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan ini sudah dibatalkan.',
                ]);
            }

            $lockedOrder->update(['status' => 'dibatalkan']);
            $activeAssignments = $lockedOrder->cleanerAssignments()
                ->whereIn('status', ['assigned', 'menunggu', 'dikerjakan'])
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
        });

        return redirect()->route('admin.dashboard')->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function updateStatus(Request $request, $orderId)
    {
        $validated = $request->validate([
            'status' => 'required|in:dibatalkan',
        ]);

        DB::transaction(function () use ($validated, $orderId) {
            $order = Order::with('user')
                ->lockForUpdate()
                ->findOrFail($orderId);
            $oldStatus = $order->status;

            if ($validated['status'] === 'dibatalkan' && $oldStatus === 'selesai') {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan yang sudah selesai tidak dapat dibatalkan.',
                ]);
            }
            if ($oldStatus === 'dibatalkan') {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan ini sudah dibatalkan.',
                ]);
            }

            $order->update(['status' => $validated['status']]);

            if ($validated['status'] === 'dibatalkan') {
                $activeAssignments = $order->cleanerAssignments()
                    ->whereIn('status', ['assigned', 'menunggu', 'dikerjakan'])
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

        });

        return back()->with('success', 'Status order berhasil diupdate!');
    }
}
