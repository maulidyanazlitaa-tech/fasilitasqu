<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class RoleUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('fasilitasqu.demo_password');

        if (! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException(
                'Set FASILITASQU_DEMO_PASSWORD to a password of at least 12 characters before running RoleUserSeeder.'
            );
        }

        $users = [
            [
                'name' => 'Masyarakat Demo',
                'email' => 'masyarakat@fasilitasqu.test',
                'role' => 'masyarakat',
                'nim' => 'DEMOFQ001',
            ],
            [
                'name' => 'Admin Demo',
                'email' => 'admin@fasilitasqu.test',
                'role' => 'admin',
            ],
            [
                'name' => 'Petugas Demo',
                'email' => 'petugas@fasilitasqu.test',
                'role' => 'petugas',
            ],
            [
                'name' => 'Koordinator Demo',
                'email' => 'koordinator@fasilitasqu.test',
                'role' => 'koordinator',
            ],
        ];

        DB::transaction(function () use ($users, $password): void {
            $emails = array_column($users, 'email');
            $existingUsers = User::query()
                ->where(function ($query) use ($emails): void {
                    $query->whereIn(DB::raw('LOWER(email)'), $emails)
                        ->orWhere('nim', 'DEMOFQ001');
                })
                ->get()
                ->keyBy(fn (User $user) => strtolower($user->email));

            foreach ($users as $userData) {
                $existingUser = $existingUsers->get($userData['email']);

                if ($existingUser) {
                    $expectedNim = $userData['nim'] ?? null;

                    if (
                        $existingUser->name !== $userData['name']
                        || $existingUser->role !== $userData['role']
                        || $existingUser->account_status !== 'approved'
                        || $existingUser->nim !== $expectedNim
                    ) {
                        throw new RuntimeException(
                            'Demo seeding stopped: a reserved demo email is in use by an account with different data. No existing accounts were changed.'
                        );
                    }

                    continue;
                }

                if ($userData['email'] === 'masyarakat@fasilitasqu.test') {
                    $nimOwner = User::query()->where('nim', 'DEMOFQ001')->first();

                    if ($nimOwner) {
                        throw new RuntimeException(
                            'Demo seeding stopped: the reserved demo NIM is already in use. No existing accounts were changed.'
                        );
                    }
                }
            }

            foreach ($users as $userData) {
                if ($existingUsers->has($userData['email'])) {
                    continue;
                }

                User::create([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'nim' => $userData['nim'] ?? null,
                    'role' => $userData['role'],
                    'password' => Hash::make($password),
                    'account_status' => 'approved',
                    'email_verified_at' => now(),
                ]);
            }
        });
    }
}
