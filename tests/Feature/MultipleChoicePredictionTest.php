<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use App\Services\RegisterAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MultipleChoicePredictionTest extends TestCase
{
    use RefreshDatabase;

    private function pirate(string $username): User
    {
        return app(RegisterAccount::class)->create([
            'username' => $username, 'email' => $username.'@example.test', 'password' => 'a long passphrase',
        ]);
    }

    private function question(): array
    {
        return [
            'title' => 'Which port will the crew visit first?', 'summary' => 'Predict the next stop.',
            'body' => 'Choose a port.', 'category' => 'Voyages', 'chapters' => '12–14',
            'criteria' => 'The first named port in the official release.', 'closes_at' => now()->addDay()->toDateTimeString(),
            'options' => ['North Port', '', 'East Port', 'West Port', null, null],
        ];
    }

    public static function outcomes(): array
    {
        return [
            'third answer wins' => ['c', 'resolved', 9930, 10070],
            'answer without stakes' => ['b', 'cancelled', 10000, 10000],
            'explicit refund' => ['cancel', 'cancelled', 10000, 10000],
        ];
    }

    #[DataProvider('outcomes')]
    public function test_answer_selection_history_and_settlement(string $outcome, string $state, int $firstBalance, int $secondBalance): void
    {
        $first = $this->pirate('Navigator');
        $second = $this->pirate('Lookout');
        $this->actingAs($first)->get('/predictions/create')->assertSeeText('Multiple-choice answers (optional)');
        $this->post('/predictions', $this->question())->assertSessionHasNoErrors()->assertRedirect('/predictions');
        $entry = Entry::sole();
        $market = $entry->market;
        $this->assertSame(['North Port', 'East Port', 'West Port'], $market->options);
        $url = route('predictions.commit', $entry);
        $this->postJson($url, ['choice' => 'yes', 'amount' => 70])->assertUnprocessable()->assertJsonValidationErrors('choice');
        $this->get($entry->url().'?choice=c')->assertOk()->assertSee('type="radio"', false);
        $this->post($url, ['choice' => 'a', 'amount' => 70])->assertRedirect($entry->url());
        $this->postJson($url, ['choice' => 'b', 'amount' => 25])->assertUnprocessable();
        $this->actingAs($second)->post($url, ['choice' => 'c', 'amount' => 30])->assertRedirect($entry->url());
        $this->get($entry->url())->assertOk()->assertSeeText('Your entry · West Port · 30 berries');
        $this->post('/logout');
        $this->get('/predictions')->assertOk()->assertSeeText('North Port 70%')->assertSeeText('East Port 0%')->assertSeeText('West Port 30%');
        $this->get($entry->url(), ['X-Oracle-Dialog' => 'detail'])->assertOk()->assertSeeText('West Port 30%')->assertSee('data-history', false);
        $this->postJson($url, ['choice' => 'a', 'amount' => 1])->assertUnauthorized();

        $admin = $this->pirate('Captain');
        $admin->forceFill(['role' => 'administrator'])->save();
        $this->actingAs($admin)->post(route('admin.lock', $market))->assertRedirect();
        $this->get('/admin')->assertOk()->assertSee('<option value="c">West Port</option>', false);
        $settle = route('admin.settle', $market);
        $this->postJson($settle, ['outcome' => 'yes', 'reason' => 'Release checked'])->assertUnprocessable()->assertJsonValidationErrors('outcome');
        $this->assertSame('locked', $market->fresh()->state);
        $result = ['outcome' => $outcome, 'reason' => 'Release checked'];
        $this->post($settle, $result)->assertRedirect();
        $this->postJson($settle, $result)->assertUnprocessable();
        $this->assertSame($state, $market->fresh()->state);
        $this->get($entry->url())->assertSeeText('Result · '.($state === 'resolved' ? 'West Port' : 'Cancelled'));
        $this->assertEquals($firstBalance, $first->wallet()->value('balance'));
        $this->assertEquals($secondBalance, $second->wallet()->value('balance'));
    }

    public function test_authoring_validates_options_and_defaults_to_binary(): void
    {
        $this->actingAs($this->pirate('Scholar'));
        $question = $this->question();
        foreach ([['Only one'], ['Port', ' port '], range('a', 'g'), [str_repeat('x', 81), 'Short'], 'invalid'] as $invalid) {
            $this->postJson('/predictions', array_replace($question, ['options' => $invalid]))->assertUnprocessable();
        }
        $this->assertDatabaseCount('markets', 0);
        $this->post('/predictions', array_replace($question, ['options' => ['', '', null]]))->assertSessionHasNoErrors();
        $this->assertSame(['yes' => 'Yes', 'no' => 'No'], Entry::sole()->market->answers());
    }
}
