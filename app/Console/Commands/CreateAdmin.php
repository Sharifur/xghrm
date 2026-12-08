<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:create
                            {name : Full name}
                            {username : Unique username}
                            {email : Unique email address}
                            {password : Login password}
                            {--role=admin : admin or project-manager}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an admin account with a role';

    public function handle(): int
    {
        $role = (string) $this->option('role');

        if (! array_key_exists($role, Admin::ROLES)) {
            $this->error(sprintf(
                'Invalid role "%s". Available roles: %s',
                $role,
                implode(', ', array_keys(Admin::ROLES))
            ));

            return self::FAILURE;
        }

        $username = (string) $this->argument('username');
        $email = (string) $this->argument('email');

        if (Admin::where('username', $username)->orWhere('email', $email)->exists()) {
            $this->error('An admin with this username or email already exists.');

            return self::FAILURE;
        }

        $admin = Admin::create([
            'name' => (string) $this->argument('name'),
            'username' => $username,
            'email' => $email,
            'password' => Hash::make((string) $this->argument('password')),
            'role' => $role,
        ]);

        $this->info(sprintf(
            'Admin "%s" created with role "%s".',
            $admin->username,
            $admin->role
        ));

        return self::SUCCESS;
    }
}
