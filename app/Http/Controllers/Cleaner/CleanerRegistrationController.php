<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use App\Models\CleanerAgreement;
use App\Models\CleanerCompensationSetting;
use App\Models\User;
use App\Services\CleanerAgreementDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CleanerRegistrationController extends Controller
{
    public function create(CleanerAgreementDocument $agreementDocument)
    {
        $settings = CleanerCompensationSetting::current();
        $agreementText = $agreementDocument->text($settings->cleaner_percentage, $settings->company_percentage);

        return view('cleaner.auth.register', [
            'agreementText' => $agreementText,
            'agreementVersion' => $agreementDocument->version($settings),
            'settings' => $settings,
        ]);
    }

    public function store(Request $request, CleanerAgreementDocument $agreementDocument)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'agreement_accepted' => ['accepted'],
        ]);
        $settings = CleanerCompensationSetting::current();
        $agreementText = $agreementDocument->text($settings->cleaner_percentage, $settings->company_percentage);

        DB::transaction(function () use ($validated, $settings, $agreementText) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'cleaner',
            ]);

            $cleaner = $user->cleaner()->create([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'is_active' => true,
            ]);

            CleanerAgreement::create([
                'cleaner_id' => $cleaner->getKey(),
                'agreement_version' => $settings->agreement_version,
                'cleaner_percentage' => $settings->cleaner_percentage,
                'company_percentage' => $settings->company_percentage,
                'agreement_accepted' => true,
                'agreement_text' => $agreementText,
                'accepted_at' => now(),
            ]);
        });

        return redirect()
            ->route('cleaner.login')
            ->with('success', 'Akun Cleaner berhasil dibuat. Silakan masuk.');
    }
}
