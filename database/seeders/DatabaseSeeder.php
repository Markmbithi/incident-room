<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('app.demo_password') ?: Str::password(16, symbols: false);

        foreach (['engineer@example.com' => ['Demo Engineer', false], 'manager@example.com' => ['Demo Manager', true]] as $email => [$name, $canApprove]) {
            User::query()->firstOrNew(['email' => $email])
                ->forceFill(['name' => $name, 'password' => $password, 'can_approve_fixes' => $canApprove])
                ->save();
        }

        $this->call(IncidentSeeder::class);

        $this->command->info("Sign in as manager@example.com (can approve fixes) or engineer@example.com. Password: {$password}");
    }
}
