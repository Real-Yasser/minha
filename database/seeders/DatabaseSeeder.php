<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates one admin and one demo student. Passwords come from the
     * environment or are generated and printed once. Nothing is hardcoded.
     */
    public function run(): void
    {
        $this->makeUser('Minha Admin', env('MINHA_ADMIN_EMAIL', 'admin@minha.test'), env('MINHA_ADMIN_PASSWORD'), User::ROLE_ADMIN);
        // no demo student on a live site unless a demo password is set on purpose
        if (app()->environment('local', 'testing') || env('MINHA_DEMO_PASSWORD')) {
            $this->makeUser('Demo Student', env('MINHA_DEMO_EMAIL', 'student@minha.test'), env('MINHA_DEMO_PASSWORD'), User::ROLE_STUDENT);
        }
        $this->call(ScholarshipSeeder::class);
    }

    private function makeUser(string $name, string $email, ?string $password, string $role): void
    {
        if (User::where('email', $email)->exists()) {
            return;
        }

        $generated = $password === null || $password === '';
        $password = $generated ? Str::password(16, symbols: false) : $password;

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = $role;
        $user->locale = 'ar';
        $user->email_verified_at = now();
        $user->save();

        if ($generated) {
            $this->command?->info("Created {$role} {$email} with generated password: {$password}");
        }
    }
}
