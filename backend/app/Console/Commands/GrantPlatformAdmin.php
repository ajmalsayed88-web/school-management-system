<?php

namespace App\\Console\\Commands;

use App\\Models\\AuditLog;
use App\\Models\\PlatformAdmin;
use App\\Models\\User;
use Illuminate\\Console\\Command;
use Illuminate\\Support\\Str;

class GrantPlatformAdmin extends Command
{
    protected $signature = 'platform-admin:grant {email : Email address of an existing user}';

    protected $description = 'Grant Platform Super Admin access to an existing user (CLI only).';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A valid email address is required.');

            return self::INVALID;
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $user) {
            $this->error('No existing user was found. Create the user through the approved account process first.');

            return self::FAILURE;
        }

        if (PlatformAdmin::query()->where('user_id', $user->id)->exists()) {
            $this->info('This user is already a Platform Super Admin.');

            return self::SUCCESS;
        }

        PlatformAdmin::create([
            'user_id' => $user->id,
            'created_by' => null,
        ]);

        AuditLog::create([
            'actor_user_id' => null,
            'event' => 'platform.admin.granted',
            'subject_type' => User::class,
            'subject_id' => (string) $user->id,
            'metadata' => [
                'user_email' => $user->email,
                'provisioning_method' => 'artisan_cli',
            ],
        ]);

        $this->info("Platform Super Admin access granted to {$user->email}.");

        return self::SUCCESS;
    }
}
