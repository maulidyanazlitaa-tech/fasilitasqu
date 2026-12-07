<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\Kategori;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\RoleUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DatabaseProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_categories_and_facilities_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('categories', 7);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('facilities', 14);

        foreach (Kategori::query()->get() as $category) {
            $this->assertSame(2, $category->facilities()->count());
        }
    }

    public function test_bootstrap_admin_uses_hidden_confirmed_password_and_refuses_duplicates(): void
    {
        $password = 'A-private-demo-admin-passphrase-82';

        $this->artisan('fasilitasqu:bootstrap-admin')
            ->expectsQuestion('Admin name', 'Bootstrap Admin')
            ->expectsQuestion('Admin email', 'first.admin@example.test')
            ->expectsQuestion('Admin password (minimum 12 characters)', $password)
            ->expectsQuestion('Confirm admin password', $password)
            ->expectsOutputToContain('The first admin account was created successfully.')
            ->doesntExpectOutputToContain($password)
            ->assertExitCode(0);

        $admin = User::query()->where('email', 'first.admin@example.test')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertSame('approved', $admin->account_status);
        $this->assertTrue(Hash::check($password, $admin->password));

        $this->artisan('fasilitasqu:bootstrap-admin')
            ->expectsOutputToContain('An admin account already exists.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_bootstrap_admin_refuses_an_email_owned_by_another_role_without_mutating_it(): void
    {
        $passwordHash = Hash::make('Existing-account-password-93');
        $existing = User::factory()->create([
            'name' => 'Existing Citizen',
            'email' => 'ALREADY.USED@example.test',
            'role' => 'masyarakat',
            'account_status' => 'pending',
            'password' => $passwordHash,
        ]);

        $this->artisan('fasilitasqu:bootstrap-admin')
            ->expectsQuestion('Admin name', 'Attempted Admin')
            ->expectsQuestion('Admin email', $existing->email)
            ->expectsOutputToContain('That email already belongs to an account.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Existing Citizen', $existing->fresh()->name);
        $this->assertSame('masyarakat', $existing->fresh()->role);
        $this->assertSame('pending', $existing->fresh()->account_status);
        $this->assertSame($passwordHash, $existing->fresh()->password);
    }

    public function test_demo_seeder_requires_a_password_without_creating_accounts(): void
    {
        Config::set('fasilitasqu.demo_password', null);

        try {
            app(RoleUserSeeder::class)->run();
            $this->fail('RoleUserSeeder should require an operator-provided password.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('FASILITASQU_DEMO_PASSWORD', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_demo_seeder_creates_four_approved_roles_without_printing_password(): void
    {
        $password = 'Presentation-only-password-48';
        Config::set('fasilitasqu.demo_password', $password);

        Artisan::call('db:seed', [
            '--class' => RoleUserSeeder::class,
            '--no-interaction' => true,
        ]);
        $output = Artisan::output();

        $this->assertStringNotContainsString($password, $output);
        $this->assertDatabaseCount('users', 4);

        $expectedAccounts = [
            'admin@fasilitasqu.test' => 'admin',
            'koordinator@fasilitasqu.test' => 'koordinator',
            'petugas@fasilitasqu.test' => 'petugas',
            'masyarakat@fasilitasqu.test' => 'masyarakat',
        ];

        foreach ($expectedAccounts as $email => $role) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->assertSame($role, $user->role);
            $this->assertSame('approved', $user->account_status);
            $this->assertTrue(Hash::check($password, $user->password));
        }

        $passwordHashes = User::query()->pluck('password', 'email');
        Config::set('fasilitasqu.demo_password', 'Different-presentation-pass-83');
        Artisan::call('db:seed', [
            '--class' => RoleUserSeeder::class,
            '--no-interaction' => true,
        ]);
        $this->assertDatabaseCount('users', 4);

        foreach ($passwordHashes as $email => $passwordHash) {
            $this->assertSame($passwordHash, User::query()->where('email', $email)->value('password'));
        }

        foreach ($expectedAccounts as $email => $role) {
            $this->post(route('login.process'), [
                'email' => $email,
                'password' => $password,
                'login_as' => $role,
            ])->assertRedirect(route('dashboard'));

            $this->get(route('dashboard'))
                ->assertRedirect(route('dashboard.'.$role));
            $this->get(route('dashboard.'.$role))->assertOk();

            foreach (array_diff(array_values($expectedAccounts), [$role]) as $otherRole) {
                $this->get(route('dashboard.'.$otherRole))->assertForbidden();
            }

            $this->post(route('logout'))->assertRedirect(route('landing'));
        }

        $citizen = User::query()->where('email', 'masyarakat@fasilitasqu.test')->firstOrFail();
        $this->actingAs($citizen)->get(route('reports.create'))->assertOk();
    }

    public function test_demo_seeder_rejects_reserved_email_without_changing_existing_account(): void
    {
        Config::set('fasilitasqu.demo_password', 'Presentation-only-password-48');
        $originalPasswordHash = Hash::make('Do-not-change-this-password-94');
        $existing = User::factory()->create([
            'name' => 'Existing Staff Account',
            'email' => 'ADMIN@FASILITASQU.TEST',
            'role' => 'petugas',
            'account_status' => 'pending',
            'password' => $originalPasswordHash,
        ]);

        try {
            app(RoleUserSeeder::class)->run();
            $this->fail('RoleUserSeeder should reject an occupied demo email.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('different data', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Existing Staff Account', $existing->fresh()->name);
        $this->assertSame('petugas', $existing->fresh()->role);
        $this->assertSame('pending', $existing->fresh()->account_status);
        $this->assertSame($originalPasswordHash, $existing->fresh()->password);
    }

    public function test_facility_seeder_is_ordered_idempotent_and_does_not_overwrite_existing_facility(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);
        $category = Kategori::query()
            ->where('name', 'Toilet dan Saluran Air')
            ->firstOrFail();

        $existing = Fasilitas::create([
            'category_id' => $category->id,
            'name' => 'Toilet Contoh',
            'building' => 'Gedung Contoh',
            'description' => 'Existing facility data',
            'condition_status' => 'rusak',
        ]);

        $this->seed(FacilitySeeder::class);
        $this->seed(FacilitySeeder::class);

        $this->assertDatabaseCount('facilities', 14);
        $this->assertDatabaseCount('categories', 7);
        $this->assertSame('Existing facility data', $existing->fresh()->description);
        $this->assertSame('rusak', $existing->fresh()->condition_status);

        foreach (Kategori::query()->get() as $category) {
            $this->assertSame(2, $category->facilities()->count());
        }
    }
}
