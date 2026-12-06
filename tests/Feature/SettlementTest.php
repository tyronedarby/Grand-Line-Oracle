<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Services\RegisterAccount;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SettlementTest extends TestCase
{
    use RefreshDatabase;

    public static function outcomes(): array
    {
        return [
            'rounding' => ['yes', ['yes', 'yes', 'no'], [1, 2, 2], [10000, 10002, 9998], 'resolved'],
            'no winners' => ['no', ['yes', 'yes', 'yes'], [1, 2, 2], [10000, 10000, 10000], 'cancelled'],
            'cancellation' => ['cancel', ['yes', 'yes', 'no'], [1, 2, 2], [10000, 10000, 10000], 'cancelled'],
        ];
    }

    #[DataProvider('outcomes')]
    public function test_admin_settlement_is_atomic_and_conserves_the_pool($outcome, $choices, $amounts, $expected, $state): void
    {
        $this->seed(DevelopmentSeeder::class);
        $record = Entry::where('section', 'predictions')->sole();
        $players = [];
        foreach ($choices as $i => $choice) {
            $player = app(RegisterAccount::class)->create(['username' => 'Pirate_'.$i, 'email' => $i.'@example.test', 'password' => 'test password']);
            $this->actingAs($player)->post(route('predictions.commit', $record), ['choice' => $choice, 'amount' => $amounts[$i]])->assertRedirect($record->url());
            $players[] = $player;
        }
        $market = $record->market;
        $url = route('admin.settle', $market);
        $result = ['outcome' => $outcome, 'reason' => 'Recorded release evidence'];
        $this->postJson($url, $result)->assertForbidden();
        $admin = $players[0];
        $admin->forceFill(['role' => 'administrator'])->save();
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->postJson($url, $result)->assertUnprocessable();
        $this->post(route('admin.lock', $market))->assertRedirect();
        $this->post($url, $result)->assertRedirect();
        $this->postJson($url, $result)->assertUnprocessable();
        $this->assertSame($state, $market->fresh()->state);
        foreach ($players as $i => $player) {
            $this->assertEquals($expected[$i], $player->wallet()->value('balance'));
            $this->assertEquals($expected[$i], $player->wallet->transactions()->sum('amount'));
        }
    }
}
