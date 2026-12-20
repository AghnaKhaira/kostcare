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
            Cleaner::query()->lockForUpdate()->findOrFail($cleaner->id);

            if (in_array($lockedOrder->status, ['selesai', 'dibatalkan'], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan selesai atau dibatalkan tidak dapat ditugaskan.',
                ]);
            }

            if ($lockedOrder->status !== 'dikonfirmasi') {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan harus divalidasi sebelum Cleaner ditugaskan.',
                ]);
            }

            $hasScheduleConflict = DB::table('cleaner_assignments')
                ->join('orders', 'orders.id', '=', 'cleaner_assignments.order_id')
                ->where('cleaner_assignments.cleaner_id', $cleaner->id)
                ->whereIn('cleaner_assignments.status', ['assigned', 'menunggu', 'dikerjakan'])
                ->where('orders.id', '!=', $lockedOrder->id)
                ->whereDate('orders.booking_date', $lockedOrder->booking_date)
                ->whereTime('orders.booking_time', $lockedOrder->booking_time)
                ->exists();

            if ($hasScheduleConflict) {
                throw ValidationException::withMessages([
                    'cleaner_id' => 'Cleaner sudah memiliki tugas pada tanggal dan waktu tersebut.',
                ]);
            }

            $hasActiveAssignment = $lockedOrder->cleanerAssignments()
                ->whereIn('status', ['assigned', 'menunggu', 'dikerjakan'])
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

    public function update(Request $request, CleanerAssignment $assignment)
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

        DB::transaction(function () use ($validated, $assignment, $cleaner) {
            $order = Order::query()->lockForUpdate()->findOrFail($assignment->order_id);
            $lockedAssignment = CleanerAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            Cleaner::query()->lockForUpdate()->findOrFail($cleaner->id);

            if ($order->status !== 'dikonfirmasi'
                || ! in_array($lockedAssignment->status, ['assigned', 'menunggu'], true)) {
                throw ValidationException::withMessages([
                    'assignment' => 'Cleaner hanya dapat diganti sebelum pekerjaan dimulai.',
                ]);
            }

            $hasScheduleConflict = DB::table('cleaner_assignments')
                ->join('orders', 'orders.id', '=', 'cleaner_assignments.order_id')
                ->where('cleaner_assignments.cleaner_id', $cleaner->id)
                ->whereIn('cleaner_assignments.status', ['assigned', 'menunggu', 'dikerjakan'])
                ->where('orders.id', '!=', $order->id)
                ->whereDate('orders.booking_date', $order->booking_date)
                ->whereTime('orders.booking_time', $order->booking_time)
                ->exists();

            if ($hasScheduleConflict) {
                throw ValidationException::withMessages([
                    'cleaner_id' => 'Cleaner sudah memiliki tugas pada tanggal dan waktu tersebut.',
                ]);
            }

            $oldCleanerName = $lockedAssignment->cleaner()->value('name');
            $lockedAssignment->update([
                'cleaner_id' => $cleaner->id,
                'assigned_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);
            $lockedAssignment->statusHistory()->create([
                'status' => $lockedAssignment->status,
                'changed_at' => now(),
                'notes' => 'Cleaner diganti dari '.$oldCleanerName.' menjadi '.$cleaner->name.' oleh Admin.',
            ]);
        });

        return back()->with('success', 'Cleaner pada penugasan berhasil diganti.');
    }

    public function destroy(CleanerAssignment $assignment)
    {
        DB::transaction(function () use ($assignment) {
            $order = Order::query()->lockForUpdate()->findOrFail($assignment->order_id);
            $lockedAssignment = CleanerAssignment::query()->lockForUpdate()->findOrFail($assignment->id);

            if ($order->status !== 'dikonfirmasi'
                || ! in_array($lockedAssignment->status, ['assigned', 'menunggu'], true)) {
                throw ValidationException::withMessages([
                    'assignment' => 'Penugasan hanya dapat dilepas sebelum pekerjaan dimulai.',
                ]);
            }

            $lockedAssignment->update(['status' => 'dibatalkan']);
            $lockedAssignment->statusHistory()->create([
                'status' => 'dibatalkan',
                'changed_at' => now(),
                'notes' => 'Penugasan dilepas oleh Admin sebelum pekerjaan dimulai.',
            ]);
        });

        return back()->with('success', 'Penugasan Cleaner berhasil dilepas.');
    }
}
