<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Symfony\Component\Console\Formatter\OutputFormatter;

class PromoteAdministrator extends Command
{
    protected $signature = 'admin:promote {email : Email address of the existing account} {--force : Skip confirmation}';

    protected $description = 'Promote an existing user to administrator';

    public function handle(): int
    {
        $email = Str::lower(trim($this->argument('email')));
        $user = User::where('email', $email)->first(['id', 'email', 'role']);

        if (! $user) {
            $this->error('No user was found with that email address.');

            return self::FAILURE;
        }

        if ($user->role === User::ROLE_ADMINISTRATOR) {
            $this->info('This user is already an administrator.');

            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            if (! $this->input->isInteractive()) {
                $this->error('Use --force to promote a user in a non-interactive session.');

                return self::FAILURE;
            }

            if (! $this->confirm('Promote '.OutputFormatter::escape($user->email).' to administrator?')) {
                $this->info('Promotion cancelled.');

                return self::FAILURE;
            }
        }

        $account = User::whereKey($user->id)->where('email', $email);
        $promoted = (clone $account)->where('role', $user->role)->update(['role' => User::ROLE_ADMINISTRATOR]);
        if ($promoted) {
            $this->info('User promoted to administrator.');

            return self::SUCCESS;
        }

        if ($account->where('role', User::ROLE_ADMINISTRATOR)->exists()) {
            $this->info('This user is already an administrator.');

            return self::SUCCESS;
        }

        $this->error('The account changed during promotion. Run the command again.');

        return self::FAILURE;
    }
}
