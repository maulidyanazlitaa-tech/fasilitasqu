<?php

namespace App\Console\Commands;

use App\Models\User;
use BadMethodCallException;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Throwable;

class BootstrapAdminCommand extends Command
{
    protected $signature = 'fasilitasqu:bootstrap-admin';

    protected $description = 'Create the first FasilitasQu administrator interactively.';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command from an interactive terminal.');

            return self::FAILURE;
        }

        if (User::query()->where('role', 'admin')->exists()) {
            $this->error('An admin account already exists. Bootstrap was not run.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Admin name'));
        $email = strtolower(trim((string) $this->ask('Admin email')));

        $identityValidator = Validator::make([
            'name' => $name,
            'email' => $email,
        ], [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($identityValidator->fails()) {
            $this->error($identityValidator->errors()->first());

            return self::FAILURE;
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->error('That email already belongs to an account. Bootstrap was not run.');

            return self::FAILURE;
        }

        $password = $this->secret('Admin password (minimum 12 characters)', false);
        $passwordConfirmation = $this->secret('Confirm admin password', false);

        $passwordValidator = Validator::make([
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        if ($passwordValidator->fails()) {
            $this->error('The password must be at least 12 characters and both entries must match.');

            return self::FAILURE;
        }

        try {
            $result = Cache::lock('fasilitasqu:bootstrap-admin', 60)
                ->block(10, function () use ($name, $email, $password): string {
                    return DB::transaction(function () use ($name, $email, $password): string {
                        if (User::query()->where('role', 'admin')->exists()) {
                            return 'admin_exists';
                        }

                        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                            return 'email_exists';
                        }

                        User::create([
                            'name' => $name,
                            'email' => $email,
                            'password' => Hash::make($password),
                            'role' => 'admin',
                            'account_status' => 'approved',
                        ]);

                        return 'created';
                    });
                });
        } catch (LockTimeoutException) {
            $this->error('Another admin bootstrap is running. Wait and try again.');

            return self::FAILURE;
        } catch (QueryException) {
            $this->error('Bootstrap stopped because of a database conflict. No password was displayed.');

            return self::FAILURE;
        } catch (BadMethodCallException) {
            $this->error('Bootstrap could not acquire a supported cache lock. Configure a lock-capable cache store and try again.');

            return self::FAILURE;
        } catch (Throwable) {
            $this->error('Bootstrap failed. No password was displayed.');

            return self::FAILURE;
        }

        if ($result === 'admin_exists') {
            $this->error('An admin account already exists. Bootstrap was not run.');

            return self::FAILURE;
        }

        if ($result === 'email_exists') {
            $this->error('That email already belongs to an account. Bootstrap was not run.');

            return self::FAILURE;
        }

        $this->info('The first admin account was created successfully.');

        return self::SUCCESS;
    }
}
