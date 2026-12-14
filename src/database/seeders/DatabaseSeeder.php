<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $email = (string) config('admin.email', '');
        $password = (string) config('admin.password', '');

        if ($email === '' || $password === '') {
            return;
        }

        User::firstOrCreate(
            ['email' => $email],
            [
                'name' => (string) config('admin.name', 'Get Me That Job Admin'),
                'password' => Hash::make($password),
                'locale' => config('app.locale', 'es'),
                'email_verified_at' => now(),
            ],
        );

        if ((bool) config('gmtj.seed_demo', false)) {
            $this->call(DemoSeeder::class);
        }
    }
}
