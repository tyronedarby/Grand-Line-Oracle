<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use App\Services\RegisterAccount;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    private function credentials(): array
    {
        return ['username' => 'Sea_Captain', 'email' => 'TEST@example.test', 'password' => str_repeat('a long passphrase ', 7)];
    }

    public function test_empty_and_populated_catalogs_are_public(): void
    {
        $this->get('/')->assertOk()->assertSee('No open predictions yet.');
        $this->seed(DevelopmentSeeder::class);
        $this->get('/')->assertOk()->assertSee('A map hidden in the tides');
        foreach (Entry::all() as $entry) {
            $this->get('/'.$entry->section)->assertOk()->assertSee($entry->title);
            $this->get($entry->url())->assertOk()->assertSee($entry->body);
            $this->get($entry->url(), ['X-Oracle-Dialog' => 'detail'])->assertOk()->assertDontSee('<header>', false);
        }
        foreach (['/leaderboard', '/preferences', '/search?q=fictional', '/register', '/login', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_only_admins_see_the_community_pirate_count_on_the_home_page(): void
    {
        $this->get('/')->assertOk()->assertDontSeeText('Community pirates');
        $user = app(RegisterAccount::class)->create($this->credentials());
        $this->actingAs($user)->get('/')->assertOk()->assertDontSeeText('Community pirates');
        $user->forceFill(['role' => 'moderator'])->save();
        $this->get('/')->assertOk()->assertDontSeeText('Community pirates');
        $user->forceFill(['role' => 'administrator'])->save();
        $this->get('/')->assertOk()->assertSeeText('Community pirates')
            ->assertViewHas('stats', fn ($stats) => $stats['Community pirates'] === 1);
    }

    public function test_guests_cannot_read_private_data_or_write(): void
    {
        foreach (['/wallet', '/bookmarks', '/admin', '/notifications', '/settings', '/dashboard', '/theories/create'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        foreach (['/theories', '/theories/1/comments', '/entries/1/vote', '/entries/1/bookmark', '/predictions/1/commit', '/admin/entries'] as $url) {
            $this->postJson($url)->assertUnauthorized();
        }
    }

    public function test_registration_preserves_destination_and_issues_one_credit(): void
    {
        $this->post('/register', $this->credentials() + ['return_to' => '/mysteries?category=Lore', 'role' => 'administrator', 'balance' => 999999])->assertRedirect('/mysteries?category=Lore');
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('test@example.test', $user->email);
        $this->assertTrue(Hash::check($this->credentials()['password'], $user->password));
        $this->assertSame('user', $user->role);
        $this->assertEquals(10000, $user->wallet->balance);
        $this->assertEquals(10000, $user->wallet->transactions()->sole()->amount);
        $this->get('/admin')->assertForbidden();
        foreach (['/wallet', '/dashboard', '/settings', '/notifications', '/bookmarks', '/theories/create', '/predictions/suggest'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->expectException(UniqueConstraintViolationException::class);
        $user->wallet->transactions()->create(['reference' => 'starting-reward', 'amount' => 10000]);
    }

    public function test_duplicate_identity_and_reserved_names_are_rejected(): void
    {
        app(RegisterAccount::class)->create($this->credentials());
        $this->postJson('/register', ['username' => 'SEA_CAPTAIN', 'email' => 'other@example.test', 'password' => 'abc123def'])->assertUnprocessable()->assertJsonValidationErrors('username_key');
        $this->postJson('/register', ['username' => 'OtherPirate', 'email' => 'Test@Example.Test', 'password' => 'abc123def'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/register', ['username' => 'AdMiN', 'email' => 'other@example.test', 'password' => 'abc123def'])->assertUnprocessable()->assertJsonValidationErrors('username_key');
        $this->assertDatabaseCount('wallet_transactions', 1);
    }

    public function test_login_by_either_identity_and_public_profile_privacy(): void
    {
        $user = app(RegisterAccount::class)->create($this->credentials());
        foreach (['sEa_Captain', 'TEST@example.test'] as $identity) {
            $this->post('/login', ['identity' => $identity, 'password' => $this->credentials()['password']])->assertRedirect('/dashboard');
            $this->assertAuthenticatedAs($user);
            $this->post('/logout')->assertRedirect('/');
        }
        $user->wallet()->update(['balance' => 12345]);
        $profile = route('profile', $user);
        $this->get($profile)->assertOk()->assertSee('WANTED')
            ->assertSee($profile.'#wanted-poster')->assertSee('property="og:title"', false)
            ->assertSeeText('Download PNG')->assertDontSee($user->email)->assertDontSee('12,345');
        $this->postJson('/login', ['identity' => 'Sea_Captain', 'password' => 'incorrect'])->assertUnprocessable();
    }

    public function test_registration_and_login_throttles(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/register', [])->assertUnprocessable();
            $this->postJson('/login', ['identity' => 'unknown', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/register', [])->assertTooManyRequests();
        $this->postJson('/login', ['identity' => 'unknown', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_unpublished_private_and_spoiler_content_stay_off_public_surfaces(): void
    {
        $this->seed(DevelopmentSeeder::class);
        $theory = Entry::where('section', 'theories')->firstOrFail();
        $theory->update(['spoiler_chapter' => 10]);
        $mystery = Entry::where('section', 'mysteries')->firstOrFail();
        $mystery->update(['is_public' => false]);
        $this->get($mystery->url())->assertNotFound();
        $this->get($theory->url())->assertNotFound();
        foreach (['/', '/theories', '/search?q=map'] as $url) {
            $this->get($url)->assertOk()->assertDontSee($theory->title);
        }
        $this->post('/preferences', ['reader' => 'manga', 'chapter' => 10, 'warnings' => 1]);
        $this->get($theory->url())->assertOk();
        $this->post('/register', $this->credentials());
        $this->get($theory->url())->assertOk();
        $theory->update(['published_at' => null]);
        $this->get($theory->url())->assertNotFound();
    }

    public function test_participation_is_persisted_and_retries_do_not_duplicate_entries(): void
    {
        $this->seed(DevelopmentSeeder::class);
        $user = app(RegisterAccount::class)->create($this->credentials());
        $this->actingAs($user);
        $theory = Entry::where('section', 'theories')->firstOrFail();
        $this->post(route('comments.store', ['theories', $theory]), ['body' => 'Evidence from the reading circle.'])->assertRedirect();
        $this->get($theory->url())->assertSee('Evidence from the reading circle.');
        foreach (['vote', 'bookmark'] as $action) {
            $this->post(route('entries.action', [$theory, $action]))->assertRedirect();
            $this->post(route('entries.action', [$theory, $action]))->assertRedirect();
        }
        $this->assertDatabaseCount('theory_votes', 1);
        $this->get('/bookmarks')->assertSee($theory->title);
        $prediction = Entry::where('section', 'predictions')->firstOrFail();
        $url = route('predictions.commit', $prediction);
        $this->postJson($url, ['amount' => 10001, 'choice' => 'yes'])->assertUnprocessable();
        $this->post($url, ['amount' => 150, 'choice' => 'yes'])->assertRedirect($prediction->url());
        $this->postJson($url, ['amount' => 150, 'choice' => 'yes'])->assertUnprocessable();
        $this->assertEquals(9850, $user->wallet()->value('balance'));
        $this->get($prediction->url())->assertSee('100% Yes')->assertSee('data-history', false);
        $prediction->market->update(['closes_at' => now()->subMinute()]);
        $this->postJson($url, ['amount' => 1, 'choice' => 'yes'])->assertUnprocessable()->assertJsonValidationErrors('choice');
    }
}
