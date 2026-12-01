<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $client = User::query()->firstOrCreate(
            ['email' => 'client@amiaksa.test'],
            [
                'name' => 'Amina Client',
                'password' => Hash::make('password'),
                'role' => UserRole::Client,
                'email_verified_at' => now(),
            ],
        );

        $freelancer = User::query()->firstOrCreate(
            ['email' => 'freelancer@amiaksa.test'],
            [
                'name' => 'Tariq Freelancer',
                'password' => Hash::make('password'),
                'role' => UserRole::Freelancer,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'freelancer2@amiaksa.test'],
            [
                'name' => 'Layla Developer',
                'password' => Hash::make('password'),
                'role' => UserRole::Freelancer,
                'email_verified_at' => now(),
            ],
        );

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@amiaksa.test'],
            [
                'name' => 'Nora Admin',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ],
        );

        $this->seedToken($client, 'demo-client', (string) env('SEED_CLIENT_TOKEN', 'client-demo-token'));
        $this->seedToken($freelancer, 'demo-freelancer', (string) env('SEED_FREELANCER_TOKEN', 'freelancer-demo-token'));
        $this->seedToken($admin, 'demo-admin', (string) env('SEED_ADMIN_TOKEN', 'admin-demo-token'));
    }

    private function seedToken(User $user, string $name, string $plainTextToken): void
    {
        $user->tokens()->updateOrCreate(
            ['name' => $name],
            [
                'token' => hash('sha256', $plainTextToken),
                'abilities' => ['*'],
            ],
        );
    }
}
