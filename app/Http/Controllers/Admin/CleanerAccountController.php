<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cleaner;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CleanerAccountController extends Controller
{
    public function index()
    {
        $cleaners = Cleaner::query()
            ->with('user')
            ->withCount('assignments')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.cleaners.index', compact('cleaners'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'cleaner',
            ]);
            $user->cleaner()->create([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'is_active' => true,
            ]);
        });

        return back()->with('success', 'Akun Cleaner berhasil ditambahkan.');
    }

    public function update(Request $request, Cleaner $cleaner)
    {
        $user = $cleaner->user()->firstOrFail();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $cleaner, $user, $request) {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                ...(! empty($validated['password']) ? ['password' => $validated['password']] : []),
            ]);
            $cleaner->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'is_active' => $request->boolean('is_active'),
            ]);
        });

        return back()->with('success', 'Akun Cleaner berhasil diperbarui.');
    }

    public function destroy(Cleaner $cleaner)
    {
        DB::transaction(function () use ($cleaner) {
            $lockedCleaner = Cleaner::query()->lockForUpdate()->findOrFail($cleaner->id);

            if ($lockedCleaner->assignments()->exists()) {
                throw ValidationException::withMessages([
                    'cleaner' => 'Akun tidak dapat dihapus karena memiliki riwayat penugasan.',
                ]);
            }

            $hasFinancialHistory = $lockedCleaner->honorariums()->exists()
                || $lockedCleaner->withdrawalRequests()->exists()
                || $lockedCleaner->wallet()->whereHas('transactions')->exists()
                || $lockedCleaner->user()->whereHas('orders')->exists();
            if ($hasFinancialHistory) {
                throw ValidationException::withMessages([
                    'cleaner' => 'Akun tidak dapat dihapus karena memiliki transaksi atau pesanan yang masih tercatat.',
                ]);
            }

            $user = $lockedCleaner->user()->firstOrFail();
            $lockedCleaner->agreements()->delete();
            $lockedCleaner->payoutAccounts()->delete();
            $lockedCleaner->wallet()->delete();
            $lockedCleaner->delete();
            $user->delete();
        });

        return back()->with('success', 'Akun Cleaner berhasil dihapus.');
    }
}
