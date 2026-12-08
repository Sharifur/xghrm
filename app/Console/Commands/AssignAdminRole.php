<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;

class AssignAdminRole extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:role
                            {username : Admin username or email}
                            {role : admin or project-manager}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign a role (admin or project-manager) to an admin account';

    public function handle(): int
    {
        $role = (string) $this->argument('role');

        if (! array_key_exists($role, Admin::ROLES)) {
            $this->error(sprintf(
                'Invalid role "%s". Available roles: %s',
                $role,
                implode(', ', array_keys(Admin::ROLES))
            ));

            return self::FAILURE;
        }

        $username = (string) $this->argument('username');

        $admin = Admin::where('username', $username)
            ->orWhere('email', $username)
            ->first();

        if (! $admin) {
            $this->error(sprintf('No admin found for "%s". Use admin:create to create one first.', $username));

            return self::FAILURE;
        }

        $admin->update(['role' => $role]);

        $this->info(sprintf(
            'Role "%s" assigned to %s (%s).',
            $role,
            $admin->name,
            $admin->username
        ));

        return self::SUCCESS;
    }
}
