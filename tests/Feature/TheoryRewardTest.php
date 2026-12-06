<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use App\Services\RegisterAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TheoryRewardTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $username): User
    {
        return app(RegisterAccount::class)->create([
            'username' => $username, 'email' => $username.'@example.test', 'password' => 'follow the compass',
        ]);
    }

    private function theory(User $author, string $title): Entry
    {
        return Entry::create([
            'author_id' => $author->id, 'section' => 'theories', 'title' => $title,
            'summary' => 'A map.', 'body' => 'Look at the compass.', 'category' => 'Lore',
            'published_at' => now(), 'status' => 'Unconfirmed',
        ]);
    }

    public function test_bounty_rank_boundaries(): void
    {
        $user = new User;
        foreach ([
            0 => 'Rookie', 49_999 => 'Rookie', 50_000 => 'Pirate', 99_999 => 'Pirate',
            100_000 => 'Captain', 499_999 => 'Captain', 500_000 => 'Supernova',
            999_999 => 'Supernova', 1_000_000 => 'Yonko Commander', 2_999_999 => 'Yonko Commander',
            3_000_000 => 'Yonko', 4_999_999 => 'Yonko', 5_000_000 => 'Pirate King',
        ] as $bounty => $rank) {
            $user->bounty = $bounty;
            $this->assertSame($rank, $user->rank());
        }
    }

    public function test_each_voter_rewards_the_author_once_per_theory_even_when_votes_change(): void
    {
        $author = $this->member('Cartographer');
        $author->forceFill(['bounty' => 40_000])->save();
        $reader = $this->member('Sailor');
        $another = $this->member('Lookout');
        $theory = $this->theory($author, 'First map');
        $url = route('entries.action', [$theory, 'vote']);
        $this->actingAs($author)->post($url, ['direction' => 'up'])->assertForbidden();
        $this->actingAs($reader)->post($url, ['direction' => 'down'])->assertRedirect();
        $this->assertEquals(40_000, $author->fresh()->bounty);
        $this->assertEquals(10_000, $author->wallet()->value('balance'));

        $this->post($url, ['direction' => 'up'])->assertRedirect();
        $this->assertSame('Pirate', $author->fresh()->rank());
        foreach ([['direction' => 'up'], ['direction' => 'down'], ['direction' => 'up'], ['remove' => 1], []] as $data) {
            $this->post($url, $data)->assertRedirect();
            $this->assertEquals(50_000, $author->fresh()->bounty);
            $this->assertEquals(11_000, $author->wallet()->value('balance'));
        }
        $this->post(route('entries.action', [$this->theory($author, 'Second map'), 'vote']), ['direction' => 'up'])->assertRedirect();
        $this->actingAs($another)->post($url, ['direction' => 'up'])->assertRedirect();
        $this->assertEquals(70_000, $author->fresh()->bounty);
        $this->assertEquals(13_000, $author->wallet()->value('balance'));
        $this->assertEquals(3, $author->wallet->transactions()->where('amount', 1000)->count());
        $this->assertEquals(13_000, $author->wallet->transactions()->sum('amount'));
        $this->actingAs($author)->get('/wallet')->assertOk()->assertSeeText('Thumbs-up on theory #'.$theory->id);
        $this->assertEquals(0, $reader->fresh()->bounty);
        $this->assertEquals(10_000, $reader->wallet()->value('balance'));
    }

    public function test_replaying_a_preexisting_upvote_does_not_create_a_reward(): void
    {
        $author = $this->member('Cartographer');
        $reader = $this->member('Lookout');
        $theory = $this->theory($author, 'First map');
        $theory->voters()->attach($reader->id);
        $this->actingAs($reader)->post(route('entries.action', [$theory, 'vote']), ['direction' => 'up'])->assertRedirect();
        $this->assertEquals(0, $author->fresh()->bounty);
        $this->assertEquals(10_000, $author->wallet()->value('balance'));
    }
}
