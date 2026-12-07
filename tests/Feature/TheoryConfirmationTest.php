<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use App\Services\RegisterAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TheoryConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $name): User
    {
        return app(RegisterAccount::class)->create(['username' => $name, 'email' => $name.'@example.test', 'password' => 'a sailors password']);
    }

    private function theory(User $author, array $fields = []): Entry
    {
        return Entry::create($fields + [
            'section' => 'theories', 'author_id' => $author->id, 'status' => 'Unconfirmed', 'title' => 'Whose map is it?',
            'summary' => 'An old signature', 'body' => 'Look at the signature.', 'category' => 'Lore', 'published_at' => now(),
        ]);
    }

    public function test_an_admin_can_confirm_a_members_theory_and_reward_them_once(): void
    {
        config(['bounty.confirmed_theory' => 2500]);
        $author = $this->member('Navigator');
        $author->forceFill(['bounty' => 750])->save();
        $balance = $author->wallet->balance;
        $admin = $this->member('Admiral');
        $admin->forceFill(['role' => 'administrator'])->save();
        $theory = $this->theory($author, ['status' => 'Partially Confirmed']);
        $target = route('admin.theories.confirm', $theory);
        $review = route('admin.theories');
        $this->get($review)->assertRedirect('/login');
        $this->get($theory->url())->assertDontSee($target);
        $this->post($target)->assertRedirect('/login');
        $this->actingAs($author)->get($review)->assertForbidden();
        $this->post($target)->assertForbidden();
        $this->assertSame('Partially Confirmed', $theory->fresh()->status);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee($review)->assertDontSee($target);
        $this->get($review)->assertOk()->assertSee($target)->assertSeeText($theory->title);
        $this->get($theory->url())->assertSee($target);
        $this->from($review)->post($target)->assertRedirect($review);
        $this->post($target)->assertSessionHas('status', 'This theory was already confirmed.');
        $this->get($review)->assertDontSee($target)->assertSeeText('No member theories are awaiting confirmation.');
        $this->get($theory->url())->assertSeeText('Confirmed')->assertDontSee($target);
        $this->assertSame('Confirmed', $theory->fresh()->status);
        $this->assertEquals(3250, $author->fresh()->bounty);
        $this->assertEquals($balance, $author->wallet()->value('balance'));
        $this->assertDatabaseHas('theory_confirmations', ['entry_id' => $theory->id, 'author_id' => $author->id, 'confirmed_by' => $admin->id, 'bounty_awarded' => 2500]);
        $this->assertEquals(1, $author->notifications()->count());
        $this->actingAs($author)->get('/notifications')->assertOk()->assertSeeText($theory->title)->assertSeeText('2,500');
    }

    public function test_review_only_accepts_published_member_theories_awaiting_confirmation(): void
    {
        $author = $this->member('Navigator');
        $admin = $this->member('Admiral');
        $admin->forceFill(['role' => 'administrator'])->save();
        $this->actingAs($admin);
        foreach ([['section' => 'mysteries'], ['author_id' => null], ['published_at' => now()->addDay()], ['is_public' => false], ['status' => 'Debunked']] as $fields) {
            $entry = $this->theory($author, $fields);
            $url = route('admin.theories.confirm', $entry);
            $this->get(route('admin.theories'))->assertOk()->assertDontSee($url);
            $this->post($url)->assertStatus(isset($fields['status']) ? 409 : 404);
        }
        $this->assertDatabaseCount('theory_confirmations', 0);
        $this->assertEquals(0, $author->fresh()->bounty);
    }
}
