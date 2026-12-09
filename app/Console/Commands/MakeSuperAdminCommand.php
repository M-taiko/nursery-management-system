<?php

namespace App\Console\Commands;

use App\Auditing\AuditLogger;
use App\Models\User;
use Illuminate\Console\Command;

/** Gives an account the keys to the platform, or takes them back. */
class MakeSuperAdminCommand extends Command
{
    protected $signature = 'user:super-admin {email : the account\'s email} {--revoke : take the platform access back instead}';

    protected $description = 'Make the account with this email a platform owner (super admin), across every nursery';

    public function handle(): int
    {
        $email = strtolower((string) $this->argument('email'));
        $user = User::allTenants()->where('email', $email)->first();

        if ($user === null) {
            $this->error("No account has the email {$email}.");

            return self::FAILURE;
        }

        $revoke = (bool) $this->option('revoke');
        $user->update(['is_super_admin' => ! $revoke]);

        AuditLogger::event('updated', ($revoke ? 'سُحبت صلاحيات المنصة من ' : 'أُعطيت صلاحيات المنصة لـ ') . $user->name, $user->tenant);

        $this->info($revoke ? "{$user->name} is no longer a platform owner." : "{$user->name} is now a platform owner.");
        $this->line("They get it the next time they sign in.");

        return self::SUCCESS;
    }
}
