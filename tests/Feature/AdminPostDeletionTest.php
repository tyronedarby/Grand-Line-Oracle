<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use App\Services\RegisterAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPostDeletionTest extends TestCase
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

    private function publish(User $author, string $section, string $title): Entry
    {
        $this->actingAs($author)->post('/'.$section, [
            'title' => $title, 'summary' => 'Chart notes', 'body' => 'Check the charts.', 'category' => 'Lore',
            'chapters' => '100–110', 'criteria' => 'Check the official release.', 'closes_at' => now()->addDay()->toDateTimeString(),
        ])->assertSessionHasNoErrors();

        return Entry::where('title', $title)->sole();
    }

    public function test_only_administrators_can_delete_and_deleted_posts_leave_the_catalog(): void
    {
        $author = $this->member('Cartographer');
        $admin = $this->member('Admiral', 'administrator');
        $posts = [];
        foreach (array_keys(Entry::MEMBER_ENTRY_TYPES) as $section) {
            $posts[] = $this->publish($author, $section, 'Cartographer '.$section);
        }
        $other = $this->publish($admin, 'theories', 'Independent theory');
        $this->post('/logout');
        $url = route('admin.posts.destroy', $posts[0]);
        $this->deleteJson($url)->assertUnauthorized();
        $this->actingAs($author)->deleteJson($url)->assertForbidden();
        $this->actingAs($this->member('Lookout', 'moderator'))->get('/admin/posts')->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        $this->actingAs($admin)->get('/admin')->assertSee(route('admin.posts'));
        $this->get('/admin/posts?q=Cartographer&section=chapters')->assertOk()
            ->assertSee($posts[3]->title)->assertDontSee($posts[0]->title)->assertDontSee($other->title);

        foreach ($posts as $post) {
            $delete = route('admin.posts.destroy', $post);
            $this->get($post->url())->assertOk()->assertSee($delete);
            $this->delete($delete)->assertRedirect(route('admin.posts', ['section' => $post->section]));
            $this->assertSoftDeleted($post);
            $this->assertDatabaseHas('entries', ['id' => $post->id, 'deleted_by' => $admin->id]);
            $this->get($post->url())->assertNotFound();
            $this->delete($delete)->assertNotFound();
        }
        $this->post('/logout');
        $this->getJson('/search?q=Cartographer')->assertExactJson([]);
        $this->get($other->url())->assertOk();
    }

    public function test_deleting_predictions_refunds_unsettled_stakes_once_and_preserves_payouts(): void
    {
        $author = $this->member('Cartographer');
        $admin = $this->member('Admiral', 'administrator');
        foreach ([false, true] as $settled) {
            $post = $this->publish($author, 'predictions', $settled ? 'Settled forecast' : 'Open forecast');
            $market = $post->market;
            $this->actingAs($admin)->post(route('predictions.commit', $post), ['choice' => 'yes', 'amount' => 250])
                ->assertRedirect($post->url());
            if ($settled) {
                $this->post(route('admin.lock', $market))->assertRedirect();
                $this->post(route('admin.settle', $market), ['outcome' => 'yes', 'reason' => 'Official result'])->assertSessionHasNoErrors();
            } else {
                $this->assertEquals(9750, $admin->wallet()->value('balance'));
            }

            $delete = route('admin.posts.destroy', $post);
            $this->delete($delete)->assertRedirect();
            $this->delete($delete)->assertNotFound();
            $this->assertEquals(10_000, $admin->wallet()->value('balance'));
            $this->assertSame($settled ? 'resolved' : 'cancelled', $market->fresh()->state);
            $this->assertDatabaseHas('wallet_transactions', [
                'wallet_id' => $admin->wallet->id, 'reference' => ($settled ? 'payout-' : 'refund-').$market->id, 'amount' => 250,
            ]);
        }
        $this->assertEquals(10_000, $admin->wallet->transactions()->sum('amount'));
    }
}
