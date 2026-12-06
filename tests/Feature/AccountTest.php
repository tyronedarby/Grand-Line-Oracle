<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use App\Services\RegisterAccount;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function pirate(): User
    {
        return app(RegisterAccount::class)->create(['username' => 'Voyager', 'email' => 'voyager@example.test', 'password' => 'my first password']);
    }

    public function test_reset_links_are_single_use_and_do_not_disclose_membership(): void
    {
        Notification::fake();
        $user = $this->pirate();
        $message = 'If an account matches that address, you will receive a password reset link.';
        foreach (['Unknown@example.test', 'VOYAGER@example.test'] as $email) {
            $this->post('/forgot-password', ['email' => $email])->assertSessionHas('status', $message);
        }
        Notification::assertSentTo($user, ResetPassword::class);
        $token = Notification::sent($user, ResetPassword::class)->first()->token;
        $this->get('/reset-password/'.$token)->assertOk();
        $data = ['email' => $user->email, 'token' => $token, 'password' => 'replacement passphrase'];
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $this->post('/login', ['identity' => $user->username, 'password' => $data['password'], 'return_to' => '//example.test'])->assertRedirect('/dashboard');
    }

    public function test_publication_profile_and_account_changes(): void
    {
        $user = $this->pirate();
        $this->actingAs($user)->post('/theories', [
            'title' => 'A published idea', 'summary' => 'A short summary', 'body' => 'An escaped <b>clue</b>.', 'category' => 'General Lore',
        ])->assertRedirect('/theories');
        $record = Entry::sole();
        $this->get($record->url())->assertSee('An escaped <b>clue</b>.')->assertDontSee('<b>clue</b>', false);
        $this->post(route('entries.action', [$record, 'vote']))->assertForbidden();
        $this->post('/settings', ['bio' => 'Reader and theorist.'])->assertRedirect();
        $this->get(route('profile', $user))->assertSee('Reader and theorist.');
        $this->delete('/settings', ['password' => 'incorrect'])->assertSessionHasErrors('password');
        $this->delete('/settings', ['password' => 'my first password'])->assertRedirect('/');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseHas('wallets', ['user_id' => null]);
        $this->assertDatabaseHas('wallet_transactions', ['reference' => 'starting-reward', 'amount' => 10000]);
        $this->get($record->url())->assertOk();
    }

    public function test_only_admins_publish_through_the_admin_dashboard_and_guests_see_the_result(): void
    {
        $user = $this->pirate();
        $market = ['section' => 'predictions', 'title' => 'Will the expedition depart?', 'summary' => 'Departure poll', 'body' => 'A hypothetical market.',
            'category' => 'Voyages', 'chapters' => '1–2', 'criteria' => 'Official story reference', 'closes_at' => now()->addDay()->toDateTimeString()];
        $this->actingAs($user)->postJson('/admin/entries', $market)->assertForbidden();
        $user->forceFill(['role' => 'administrator'])->save();
        $this->post('/admin/entries', $market)->assertRedirect('/admin');
        $this->post('/logout');
        $this->get('/predictions')->assertOk()->assertSee($market['title']);
        $this->assertDatabaseHas('markets', ['criteria' => $market['criteria'], 'state' => 'open']);
    }
}
