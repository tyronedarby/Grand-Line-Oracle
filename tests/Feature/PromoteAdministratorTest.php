<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RegisterAccount;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoteAdministratorTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        return app(RegisterAccount::class)->create([
            'username' => 'Navigator', 'email' => 'navigator@example.test', 'password' => 'follow the compass',
        ]);
    }

    public function test_force_promotes_the_matching_email_without_changing_account_assets(): void
    {
        $user = $this->member();
        $user->forceFill(['bounty' => 120_000])->save();
        $user->wallet()->update(['balance' => 12_345]);
        $password = $user->getAuthPassword();

        $this->artisan('admin:promote', ['email' => ' NAVIGATOR@EXAMPLE.TEST ', '--force' => true, '--no-interaction' => true])
            ->expectsOutput('User promoted to administrator.')->assertSuccessful();

        $user->refresh();
        $this->assertSame(User::ROLE_ADMINISTRATOR, $user->role);
        $this->assertSame($password, $user->getAuthPassword());
        $this->assertEquals(120_000, $user->bounty);
        $this->assertEquals(12_345, $user->wallet->balance);
        $this->assertDatabaseCount('wallet_transactions', 1);
        $this->actingAs($user)->get('/admin')->assertOk();
    }

    public function test_confirming_or_declining_controls_whether_a_user_is_promoted(): void
    {
        $user = $this->member();
        $arguments = ['email' => $user->email];
        $question = 'Promote navigator@example.test to administrator?';

        $this->artisan('admin:promote', $arguments)->expectsConfirmation($question, 'no')
            ->expectsOutput('Promotion cancelled.')->assertExitCode(Command::FAILURE);
        $this->assertSame('user', $user->fresh()->role);

        $this->artisan('admin:promote', $arguments)->expectsConfirmation($question, 'yes')->assertSuccessful();
        $this->assertSame(User::ROLE_ADMINISTRATOR, $user->fresh()->role);

        $this->artisan('admin:promote', $arguments)->expectsOutput('This user is already an administrator.')->assertSuccessful();
    }

    public function test_missing_users_and_unconfirmed_noninteractive_promotions_fail(): void
    {
        $user = $this->member();
        $this->artisan('admin:promote', ['email' => 'missing@example.test', '--force' => true])
            ->expectsOutput('No user was found with that email address.')->assertExitCode(Command::FAILURE);
        $this->artisan('admin:promote', ['email' => $user->email, '--no-interaction' => true])
            ->expectsOutput('Use --force to promote a user in a non-interactive session.')->assertExitCode(Command::FAILURE);
        $this->assertSame('user', $user->fresh()->role);
        $this->assertDatabaseCount('users', 1);
    }
}
