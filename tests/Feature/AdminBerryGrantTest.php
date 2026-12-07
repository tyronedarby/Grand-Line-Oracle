<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RegisterAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminBerryGrantTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $username, string $role = 'user'): User
    {
        $user = app(RegisterAccount::class)->create([
            'username' => $username, 'email' => $username.'@example.test', 'password' => 'follow the compass',
        ]);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    public function test_only_admins_can_credit_wallets_and_each_grant_is_counted_once(): void
    {
        $recipient = $this->member('Cartographer');
        $admin = $this->member('Admiral', 'administrator');
        $url = route('admin.accounts.credit', $recipient);
        $grant = ['amount' => '9007199254740993', 'grant_id' => (string) Str::uuid()];

        $this->postJson($url, $grant)->assertUnauthorized();
        $this->actingAs($recipient)->postJson($url, $grant)->assertForbidden();
        $this->actingAs($this->member('Lookout', 'moderator'))->postJson($url, $grant)->assertForbidden();
        $this->actingAs($admin)->get('/admin/accounts?q=Cartographer')->assertOk()->assertSee($url);
        $this->post($url, $grant)->assertSessionHas('status', 'Credited 9,007,199,254,740,993 berries to Cartographer.');
        $this->post($url, $grant)->assertSessionHasNoErrors();
        $this->postJson($url, array_replace($grant, ['amount' => '5']))->assertJsonValidationErrors('amount');
        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $recipient->wallet->id,
            'amount' => $grant['amount'],
            'reference' => 'admin-credit-'.$admin->id.'-'.$grant['grant_id'],
        ]);
        $this->assertEquals(2, $recipient->wallet->transactions()->count());
        $this->assertSame('9007199254750993', (string) $recipient->wallet()->value('balance'));
        $this->assertEquals(10_000, $admin->wallet()->value('balance'));
        $this->actingAs($recipient)->get('/wallet')->assertOk()->assertSeeText('9,007,199,254,750,993')
            ->assertSeeText('Berry grant from administration');
    }

    public function test_validates_positive_whole_amounts_and_prevents_overflow(): void
    {
        $recipient = $this->member('Cartographer');
        $this->actingAs($this->member('Admiral', 'administrator'));
        $url = route('admin.accounts.credit', $recipient);

        foreach (['0', '-1', '1.5', '1e3', '9223372036854775808'] as $amount) {
            $this->postJson($url, ['amount' => $amount, 'grant_id' => (string) Str::uuid()])->assertJsonValidationErrors('amount');
        }
        $this->post($url, ['amount' => (string) (PHP_INT_MAX - 10_000), 'grant_id' => (string) Str::uuid()])->assertSessionHasNoErrors();
        $this->postJson($url, ['amount' => '1', 'grant_id' => (string) Str::uuid()])->assertJsonValidationErrors('amount');
        $this->assertSame((string) PHP_INT_MAX, (string) $recipient->wallet()->value('balance'));
        $this->assertEquals(2, $recipient->wallet->transactions()->count());
    }
}
