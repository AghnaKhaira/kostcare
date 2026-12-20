<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cleaner;
use App\Models\CleanerAssignment;
use App\Models\Order;
use App\Services\AssignmentChecklistWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CleanerAssignmentController extends Controller
{
    public function store(Request $request, Order $order, AssignmentChecklistWorkflow $checklistWorkflow)
    {
        $validated = $request->validate([
            'cleaner_id' => ['required', 'integer', 'exists:cleaners,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $cleaner = Cleaner::query()
            ->with('user')
            ->where('is_active', true)
            ->findOrFail($validated['cleaner_id']);

        if ($cleaner->user->role !== 'cleaner') {
            return back()->withErrors(['cleaner_id' => 'Akun ini bukan akun Cleaner.']);
        }

        DB::transaction(function () use ($validated, $cleaner, $order, $checklistWorkflow) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (in_array($lockedOrder->status, ['selesai', 'dibatalkan'], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan selesai atau dibatalkan tidak dapat ditugaskan.',
                ]);
            }

            $hasActiveAssignment = $lockedOrder->cleanerAssignments()
                ->whereIn('status', ['menunggu', 'dikerjakan'])
                ->exists();

            if ($hasActiveAssignment) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan ini masih memiliki tugas Cleaner yang aktif.',
                ]);
            }

            $assignment = CleanerAssignment::create([
                'order_id' => $lockedOrder->id,
                'cleaner_id' => $cleaner->id,
                'assigned_by' => Auth::guard('admin')->id(),
                'assigned_at' => now(),
                'status' => 'menunggu',
                'notes' => $validated['notes'] ?? null,
            ]);

            $assignment->statusHistory()->create([
                'status' => 'menunggu',
                'changed_at' => now(),
                'notes' => 'Penugasan dibuat oleh Admin.',
            ]);
            $checklistWorkflow->snapshot($assignment);
        });

        return back()->with('success', 'Cleaner berhasil ditugaskan.');
    }
}
