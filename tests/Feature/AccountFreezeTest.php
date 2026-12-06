<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RegisterAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountFreezeTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $name, string $role = 'user'): User
    {
        $user = app(RegisterAccount::class)->create([
            'username' => $name, 'email' => $name.'@example.test', 'password' => 'follow the compass',
        ]);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    public function test_an_admin_can_freeze_and_restore_an_account_without_reviving_its_sessions(): void
    {
        $admin = $this->member('Admiral', 'administrator');
        $target = $this->member('Sea_Pirate');
        $other = $this->member('SeaXPirate');
        $target->forceFill(['remember_token' => 'previous-token'])->save();
        foreach ([$target, $other] as $user) {
            DB::table('sessions')->insert(['id' => 'device-'.$user->id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        }

        $url = route('admin.accounts.update', $target);
        $this->actingAs($admin)->get('/admin')->assertSee(route('admin.accounts'));
        $this->get('/admin/accounts?q=SEA_P')->assertOk()->assertSeeText($target->username)->assertDontSeeText($other->username);
        $this->post($url, ['status' => 'invalid'])->assertSessionHasErrors('status');
        $this->post($url, ['status' => 'frozen'])->assertRedirect();
        $token = $target->fresh()->getRememberToken();
        $this->assertNotSame('previous-token', $token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
        $this->assertDatabaseHas('sessions', ['user_id' => $other->id]);
        $this->post($url, ['status' => 'frozen'])->assertRedirect();
        $this->assertDatabaseCount('account_status_changes', 1);
        $this->assertDatabaseHas('account_status_changes', ['changed_by' => $admin->id, 'account_id' => $target->id, 'suspended' => true]);
        $this->get('/admin/accounts?status=frozen')->assertSeeText('Unfreeze account')->assertDontSeeText($other->username);
        $this->actingAs($target->fresh())->get('/dashboard')->assertForbidden();
        $this->assertGuest();
        $credentials = ['identity' => $target->username, 'password' => 'follow the compass'];
        $this->post('/login', $credentials)->assertSessionHasErrors('identity');
        $this->assertGuest();

        $this->actingAs($admin)->post($url, ['status' => 'active'])->assertRedirect();
        $this->post($url, ['status' => 'active'])->assertRedirect();
        $this->assertDatabaseCount('account_status_changes', 2);
        $this->assertFalse($target->fresh()->suspended);
        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
        $this->post('/logout');
        $this->post('/login', $credentials)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($target);
    }

    public function test_guests_members_and_moderators_cannot_manage_accounts(): void
    {
        $target = $this->member('Captain');
        $url = route('admin.accounts.update', $target);
        $this->get('/admin/accounts')->assertRedirect('/login');
        $this->post($url, ['status' => 'frozen'])->assertRedirect('/login');
        foreach ([$target, $this->member('Lookout', 'moderator')] as $actor) {
            $this->actingAs($actor)->get('/admin/accounts')->assertForbidden();
            $this->post($url, ['status' => 'frozen'])->assertForbidden();
            $this->post($url, ['status' => 'active'])->assertForbidden();
        }
        $this->assertDatabaseCount('account_status_changes', 0);
    }

    public function test_an_administrator_can_freeze_their_own_account_and_another_can_restore_it(): void
    {
        $admin = $this->member('Admiral', 'administrator');
        $backup = $this->member('Commodore', 'administrator');
        $url = route('admin.accounts.update', $admin);
        $this->actingAs($admin)->get('/admin/accounts')->assertSeeText('Freezing your own account signs you out.');
        $this->post($url, ['status' => 'frozen'])->assertRedirect('/');
        $this->assertGuest();
        $this->assertTrue($admin->fresh()->suspended);
        $this->actingAs($backup)->post($url, ['status' => 'active'])->assertRedirect();
        $this->assertFalse($admin->fresh()->suspended);
    }
}
