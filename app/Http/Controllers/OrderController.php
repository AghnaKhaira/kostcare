<?php

namespace App\Http\Controllers;

use App\Models\CleanerAssignment;
use App\Models\CleanerCompensationSetting;
use App\Models\Order;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function create($serviceId)
    {
        $service = Service::query()->where('is_active', true)->findOrFail($serviceId);
        $user = auth()->user();

        // Check if user wants to redeem free service
        $canRedeem = $user && $user->canRedeemFreeService();
        $favoriteService = $user?->favorite_service;

        return view('orders.create', compact('service', 'canRedeem', 'favoriteService'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('is_active', true)],
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'customer_address' => 'required|string',
            'booking_date' => 'required|date|after_or_equal:today',
            'booking_time' => ['required', 'date_format:H:i', 'after_or_equal:06:00', 'before_or_equal:19:00'],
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

        $guestToken = $user ? null : Str::random(64);

        // Generate order number
        $orderNumber = 'KC-'.date('Ymd').'-'.str_pad(Order::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);

        $order = Order::create([
            'order_number' => $orderNumber,
            'service_id' => $validated['service_id'],
            'service_price_snapshot' => $service->price,
            'cleaner_percentage_snapshot' => $compensation->cleaner_percentage,
            'company_percentage_snapshot' => $compensation->company_percentage,
            'guest_access_token_hash' => $guestToken ? hash('sha256', $guestToken) : null,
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

        $successUrl = route('orders.success', $order);
        if ($guestToken) {
            $successUrl .= '?access='.urlencode($guestToken);
        }

        return redirect()->to($successUrl)
            ->with('success', $isFree ? 'Yeay! Order gratis berhasil menggunakan poin!' : 'Order berhasil dibuat!');
    }

    public function success(Request $request, Order $order)
    {
        $order->load('service');
        $guestToken = $request->query('access');
        $isOwner = $request->user()?->id === $order->user_id && $order->user_id !== null;
        $hasGuestAccess = $order->user_id === null
            && is_string($guestToken)
            && $order->guest_access_token_hash !== null
            && hash_equals($order->guest_access_token_hash, hash('sha256', $guestToken));

        abort_unless($isOwner || $hasGuestAccess, 404);
        $guestManagementUrl = $hasGuestAccess
            ? route('orders.guest.manage', $guestToken)
            : null;
        $managementUrl = $isOwner
            ? route('orders.manage', $order)
            : $guestManagementUrl;
        $cancelUrl = $isOwner
            ? route('orders.cancel', $order)
            : route('orders.guest.cancel', $guestToken);

        return response()
            ->view('orders.success', compact('order', 'guestManagementUrl', 'managementUrl', 'cancelUrl'))
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'private, no-store');
    }

    public function manageOwner(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user('web')->id, 404);
        $order->load(['service', 'cleanerAssignments.cleaner', 'cleanerAssignments.photos']);

        return view('orders.manage', [
            'order' => $order,
            'guestToken' => null,
            'canEdit' => $this->canCustomerManage($order),
            'services' => Service::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function updateOwner(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user('web')->id, 404);
        $scheduleRequested = $this->updatePendingOrder($request, $order);

        return back()->with(
            'success',
            $scheduleRequested
                ? 'Jadwal baru dikirim. Pesanan menunggu verifikasi Admin.'
                : 'Pesanan berhasil diperbarui.'
        );
    }

    public function cancelOwner(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user('web')->id, 404);
        $this->cancelPendingOrder($order);

        return back()->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function manageGuest(string $token)
    {
        $order = $this->findGuestOrder($token);
        $order->load(['service', 'cleanerAssignments.cleaner', 'cleanerAssignments.photos']);

        return response()
            ->view('orders.manage', [
                'order' => $order,
                'guestToken' => $token,
                'canEdit' => $this->canCustomerManage($order),
                'services' => Service::query()->where('is_active', true)->orderBy('name')->get(),
            ])
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'private, no-store');
    }

    public function updateGuest(Request $request, string $token)
    {
        $order = $this->findGuestOrder($token);
        $scheduleRequested = $this->updatePendingOrder($request, $order);

        return back()->with(
            'success',
            $scheduleRequested
                ? 'Jadwal baru dikirim. Pesanan menunggu verifikasi Admin.'
                : 'Pesanan berhasil diperbarui.'
        );
    }

    public function cancelGuest(string $token)
    {
        $order = $this->findGuestOrder($token);
        $this->cancelPendingOrder($order);

        return back()->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function showOwnerPhoto(Request $request, Order $order, int $assignment, int $photo)
    {
        abort_unless($order->user_id === $request->user('web')->id, 404);

        return $this->photoResponse($order, $assignment, $photo);
    }

    public function showGuestPhoto(string $token, int $assignment, int $photo)
    {
        $order = $this->findGuestOrder($token);

        return $this->photoResponse($order, $assignment, $photo);
    }

    private function findGuestOrder(string $token): Order
    {
        return Order::query()
            ->whereNull('user_id')
            ->where('guest_access_token_hash', hash('sha256', $token))
            ->firstOrFail();
    }

    private function canCustomerManage(Order $order): bool
    {
        return in_array($order->status, ['pending', 'perlu_dijadwalkan_ulang', 'dibatalkan'], true)
            && ! $order->cleanerAssignments()
                ->whereIn('status', ['assigned', 'menunggu', 'dikerjakan'])
                ->exists();
    }

    private function updatePendingOrder(Request $request, Order $order): bool
    {
        return DB::transaction(function () use ($request, $order) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! $this->canCustomerManage($lockedOrder)) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan tidak dapat diubah setelah diverifikasi, ditugaskan, atau dibatalkan.',
                ]);
            }

            if (in_array($lockedOrder->status, ['perlu_dijadwalkan_ulang', 'dibatalkan'], true)) {
                $validated = $request->validate([
                    'booking_date' => ['required', 'date', 'after_or_equal:today'],
                    'booking_time' => ['required', 'date_format:H:i', 'after_or_equal:06:00', 'before_or_equal:19:00'],
                ]);
                if (
                    $lockedOrder->booking_date?->toDateString() === $validated['booking_date']
                    && substr((string) $lockedOrder->booking_time, 0, 5) === $validated['booking_time']
                ) {
                    throw ValidationException::withMessages([
                        'booking_date' => 'Pilih tanggal atau waktu yang berbeda dari jadwal sebelumnya.',
                    ]);
                }

                $lockedOrder->update([
                    'booking_date' => $validated['booking_date'],
                    'booking_time' => $validated['booking_time'],
                    'status' => 'pending',
                ]);

                return true;
            }

            $validated = $request->validate([
                'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('is_active', true)],
                'customer_name' => ['required', 'string', 'max:255'],
                'customer_phone' => ['required', 'string', 'max:20'],
                'customer_address' => ['required', 'string'],
                'booking_date' => ['required', 'date', 'after_or_equal:today'],
                'booking_time' => ['required', 'date_format:H:i', 'after_or_equal:06:00', 'before_or_equal:19:00'],
                'notes' => ['nullable', 'string', 'max:1000'],
                'aroma' => ['nullable', 'string', 'max:100'],
            ]);

            $service = Service::query()
                ->where('is_active', true)
                ->findOrFail($validated['service_id']);
            if ($lockedOrder->is_free && (int) $lockedOrder->service_id !== $service->id) {
                throw ValidationException::withMessages([
                    'service_id' => 'Layanan pesanan yang menggunakan penukaran poin tidak dapat diganti.',
                ]);
            }
            $compensation = CleanerCompensationSetting::current();
            $lockedOrder->update([
                'service_id' => $service->id,
                'service_price_snapshot' => $service->price,
                'cleaner_percentage_snapshot' => $compensation->cleaner_percentage,
                'company_percentage_snapshot' => $compensation->company_percentage,
                'mahasiswa_name' => $validated['customer_name'],
                'mahasiswa_phone' => $validated['customer_phone'],
                'mahasiswa_address' => $validated['customer_address'],
                'booking_date' => $validated['booking_date'],
                'booking_time' => $validated['booking_time'],
                'notes' => $validated['notes'] ?? null,
                'aroma' => $validated['aroma'] ?? null,
            ]);

            return false;
        });
    }

    private function cancelPendingOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (
                ! in_array($lockedOrder->status, ['pending', 'perlu_dijadwalkan_ulang'], true)
                || ! $this->canCustomerManage($lockedOrder)
            ) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan hanya dapat dibatalkan saat menunggu verifikasi atau penjadwalan ulang.',
                ]);
            }

            $lockedOrder->update(['status' => 'dibatalkan']);
        });
    }

    private function photoResponse(Order $order, int $assignmentId, int $photoId)
    {
        $photo = CleanerAssignment::query()
            ->where('order_id', $order->id)
            ->findOrFail($assignmentId)
            ->photos()
            ->findOrFail($photoId);

        abort_unless(Storage::disk('local')->exists($photo->file_path), 404);

        $response = Storage::disk('local')->response($photo->file_path);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
