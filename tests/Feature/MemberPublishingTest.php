<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Services\RegisterAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MemberPublishingTest extends TestCase
{
    use RefreshDatabase;

    public static function sections(): array
    {
        return [
            'prediction' => ['predictions', 'prediction', 'Public'],
            'mystery' => ['mysteries', 'mystery', 'Unresolved'],
            'chapter discussion' => ['chapters', 'chapter discussion', 'Public'],
        ];
    }

    private function fields(): array
    {
        return [
            'title' => 'Will the lighthouse appear again?', 'summary' => 'Discuss the voyage.',
            'category' => 'Lore', 'body' => 'The map shows a light on the coast.',
        ];
    }

    private function signIn()
    {
        $user = app(RegisterAccount::class)->create([
            'username' => 'LighthouseKeeper', 'email' => 'keeper@example.test', 'password' => 'look to the horizon',
        ]);
        $this->actingAs($user);

        return $user;
    }

    #[DataProvider('sections')]
    public function test_a_member_can_publish_from_each_catalog(string $section, string $label, string $status): void
    {
        $form = "/{$section}/create";
        $this->get("/{$section}")->assertOk()->assertSeeText('Create '.$label)
            ->assertSee(route('login', ['return_to' => $form]));
        $this->get($form)->assertRedirect('/login');
        $this->postJson("/{$section}", $this->fields())->assertUnauthorized();

        $user = $this->signIn();
        $this->get("/{$section}")->assertSee(route($section.'.create'));
        $page = $this->get($form)->assertOk()->assertSee(route($section.'.publish'))->assertSeeText('Publish '.$label);
        $data = $this->fields() + ['author_id' => 99999, 'section' => 'crews', 'status' => 'Resolved', 'state' => 'resolved'];
        if ($section === 'predictions') {
            $page->assertSee('name="criteria"', false);
            $data += ['criteria' => 'Confirm against the official release.', 'chapters' => '10–12', 'closes_at' => now()->addDay()->format('Y-m-d\TH:i')];
        } else {
            $page->assertDontSee('name="criteria"', false);
        }
        $this->post("/{$section}", $data)->assertSessionHasNoErrors()->assertRedirect("/{$section}");
        $entry = Entry::sole();
        $this->assertDatabaseHas('entries', ['id' => $entry->id, 'section' => $section, 'author_id' => $user->id, 'status' => $status]);
        if ($section === 'predictions') {
            $this->assertDatabaseHas('markets', ['entry_id' => $entry->id, 'state' => 'open', 'chapters' => $data['chapters'], 'criteria' => $data['criteria']]);
            $this->post(route('admin.lock', $entry->market))->assertForbidden();
            $this->post(route('admin.settle', $entry->market), ['outcome' => 'yes', 'reason' => 'Confirmed'])->assertForbidden();
            $this->assertDatabaseCount('prediction_entries', 0);
        } else {
            $this->assertDatabaseCount('markets', 0);
        }
        $this->post('/logout');
        $this->get("/{$section}")->assertOk()->assertSeeText($entry->title);
        $this->get($entry->url())->assertOk()->assertSeeText($entry->body)->assertSeeText($user->username);
    }

    public function test_publishers_choose_from_the_same_categories_and_keep_their_selection_after_an_error(): void
    {
        $user = $this->signIn();
        $page = $this->get('/theories/create')->assertOk()->assertSee('<select name="category" required>', false);
        foreach (['Battle', 'Lore'] as $category) {
            $page->assertSee('value="'.$category.'"', false);
        }
        $this->postJson('/theories', array_replace($this->fields(), ['category' => 'Unlisted topic']))
            ->assertUnprocessable()->assertJsonValidationErrors('category');
        $this->from('/theories/create')->post('/theories', ['category' => 'Battle'])->assertSessionHasErrors('title');
        $this->get('/theories/create')->assertSee('value="Battle" selected', false);

        $user->forceFill(['role' => 'administrator'])->save();
        $this->get('/admin')->assertOk()->assertSee('<select name="category" required>', false);
    }

    public function test_invalid_market_details_do_not_publish_partial_entries(): void
    {
        $this->signIn();
        $this->postJson('/predictions', $this->fields())->assertUnprocessable()->assertJsonValidationErrors(['criteria', 'chapters', 'closes_at']);
        $this->postJson('/predictions', $this->fields() + ['chapters' => '1', 'criteria' => 'Official release', 'closes_at' => now()->subDay()])
            ->assertUnprocessable()->assertJsonValidationErrors('closes_at');
        $this->assertDatabaseCount('entries', 0);
        $this->assertDatabaseCount('markets', 0);
    }

    public function test_spoiler_tagged_discussion_respects_guest_progress(): void
    {
        $this->signIn();
        $this->post('/chapters', $this->fields() + ['spoiler_chapter' => 12])->assertRedirect('/chapters');
        $entry = Entry::sole();
        $this->post('/logout');
        $this->get('/chapters')->assertDontSeeText($entry->title);
        $this->get($entry->url())->assertNotFound();
        $this->post('/preferences', ['reader' => 'manga', 'chapter' => 12, 'warnings' => 1]);
        $this->get($entry->url())->assertOk();
    }
}
