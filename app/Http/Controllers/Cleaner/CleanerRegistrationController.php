<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CleanerRegistrationController extends Controller
{
    public function create()
    {
        return view('cleaner.auth.register');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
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

        return redirect()
            ->route('cleaner.login')
            ->with('success', 'Akun Cleaner berhasil dibuat. Silakan masuk.');
    }
}
