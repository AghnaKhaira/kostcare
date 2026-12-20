<?php

namespace Database\Seeders;

use App\Models\Cleaner;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class CleanerTestSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('CleanerTestSeeder hanya boleh dijalankan pada environment local atau testing.');
        }

        $account = config('services.cleaner_test_account');

        foreach (['name', 'email', 'phone', 'password'] as $field) {
            if (! is_string($account[$field] ?? null) || trim($account[$field]) === '') {
                throw new RuntimeException('Konfigurasi CLEANER_TEST_'.strtoupper($field).' harus diisi sebelum menjalankan seeder.');
            }
        }

        if (! filter_var($account['email'], FILTER_VALIDATE_EMAIL) || strlen($account['password']) < 12) {
            throw new RuntimeException('Email harus valid dan password Cleaner minimal 12 karakter.');
        }

        $user = User::query()->where('email', $account['email'])->first();

        if ($user && $user->role !== 'cleaner') {
            throw new RuntimeException('Email sudah digunakan akun selain Cleaner; seeder tidak mengubah akun tersebut.');
        }

        if (! $user) {
            $user = User::create([
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => $account['password'],
                'role' => 'cleaner',
            ]);
        }

        Cleaner::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'name' => $account['name'],
                'phone' => $account['phone'],
                'is_active' => true,
            ]
        );
    }
}
