<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    protected $signature = 'app:create-admin
        {--name= : Display name}
        {--email= : Login email}
        {--password= : Plain-text password}';

    protected $description = 'Create the initial Get Me That Job administrator if it does not exist';

    public function handle(): int
    {
        $data = [
            'name' => (string) $this->option('name'),
            'email' => (string) $this->option('email'),
            'password' => (string) $this->option('password'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::firstOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['name'],
                'password' => Hash::make($data['password']),
                'locale' => config('app.locale', 'es'),
                'email_verified_at' => now(),
            ],
        );

        if ($user->wasRecentlyCreated) {
            $this->info("Administrator {$user->email} created.");

            return self::SUCCESS;
        }

        $this->info("Administrator {$user->email} already exists; nothing to do.");

        return self::SUCCESS;
    }
}
