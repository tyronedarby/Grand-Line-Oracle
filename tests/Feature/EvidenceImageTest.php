<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\EvidenceImage;
use App\Services\RegisterAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EvidenceImageTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+XoZkAAAAASUVORK5CYII=';

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('my-map.png', base64_decode(self::PNG));
    }

    private function signIn(string $name = 'Navigator'): void
    {
        $user = app(RegisterAccount::class)->create(['username' => $name, 'email' => $name.'@example.test', 'password' => 'my long passphrase']);
        $this->actingAs($user);
    }

    private function postFields(): array
    {
        return ['title' => 'Reading the chart', 'summary' => 'Follow the route.', 'body' => 'My observations.', 'category' => 'Navigation'];
    }

    public static function sections(): array
    {
        return [['theories'], ['chapters'], ['mysteries']];
    }

    #[DataProvider('sections')]
    public function test_evidence_can_be_published_and_read_by_guests(string $section): void
    {
        $disk = Storage::fake('local');
        $this->signIn();
        $this->get("/$section/create")->assertOk()->assertSee('name="evidence[]"', false)->assertSee('multipart/form-data', false);
        $this->post("/$section", $this->postFields() + ['evidence' => [$this->image(), $this->image()]])->assertSessionHasNoErrors();
        $entry = Entry::sole();
        $this->assertCount(2, $entry->evidenceImages);
        $image = $entry->evidenceImages->first();
        $disk->assertExists($image->path);
        $url = route('evidence.show', [$section, $entry, $image]);
        $this->post('/logout');
        foreach ([[], ['X-Oracle-Dialog' => 'detail']] as $headers) {
            $this->get($entry->url(), $headers)->assertOk()->assertSee($url)->assertDontSeeText('Upload images');
        }
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame(base64_decode(self::PNG), $response->streamedContent());
        $this->get("/storage/$image->path")->assertForbidden();
    }

    public function test_only_authors_can_append_to_their_post_and_the_limit_is_per_post(): void
    {
        $disk = Storage::fake('local');
        $this->signIn();
        $this->post('/theories', $this->postFields())->assertSessionHasNoErrors();
        $entry = Entry::sole();
        $url = route('evidence.store', ['theories', $entry]);
        $this->get($entry->url())->assertSeeText('Add evidence');
        $this->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('evidence');
        $this->post($url, ['evidence' => [$this->image(), $this->image()]])->assertRedirect($entry->url().'#evidence');
        $this->postJson($url, ['evidence' => [$this->image(), $this->image()]])->assertUnprocessable();
        $this->post($url, ['evidence' => [$this->image()]])->assertSessionHasNoErrors();
        $this->get($entry->url())->assertDontSeeText('Upload images');
        $this->post('/logout');
        $this->postJson($url, ['evidence' => [$this->image()]])->assertUnauthorized();
        $this->signIn('Lookout');
        $this->postJson($url, ['evidence' => [$this->image()]])->assertForbidden();
        $this->assertCount(3, $disk->allFiles());
    }

    public function test_direct_image_requests_obey_the_entry_and_reader_visibility(): void
    {
        Storage::fake('local');
        $this->signIn();
        $this->post('/chapters', $this->postFields() + ['spoiler_chapter' => 12, 'evidence' => [$this->image()]])->assertSessionHasNoErrors();
        $entry = Entry::sole();
        $image = EvidenceImage::sole();
        $this->post('/chapters', $this->postFields())->assertSessionHasNoErrors();
        $other = Entry::latest('id')->first();
        $this->post('/logout');
        $url = route('evidence.show', ['chapters', $entry, $image]);
        $this->get($url)->assertNotFound();
        $this->get(route('evidence.show', ['chapters', $other, $image]))->assertNotFound();
        $this->post('/preferences', ['reader' => 'manga', 'chapter' => 12, 'warnings' => 1]);
        $this->get($url)->assertOk();
        $entry->update(['is_public' => false]);
        $this->get($url)->assertNotFound();
        $entry->update(['is_public' => true, 'published_at' => null]);
        $this->get($url)->assertNotFound();
    }

    public function test_invalid_files_and_unsupported_sections_do_not_store_uploads(): void
    {
        $disk = Storage::fake('local');
        $this->signIn();
        foreach ([
            [UploadedFile::fake()->createWithContent('diagram.png', 'This is plain text.')],
            [UploadedFile::fake()->createWithContent('diagram.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')],
            [$this->image()->size(2049)],
            [$this->image(), $this->image(), $this->image(), $this->image()],
        ] as $files) {
            $this->postJson('/mysteries', $this->postFields() + ['evidence' => $files])->assertUnprocessable();
        }
        $this->get('/predictions/create')->assertDontSee('name="evidence[]"', false);
        $this->postJson('/predictions', $this->postFields() + ['evidence' => [$this->image()]])->assertJsonValidationErrors('evidence');
        $this->assertDatabaseCount('entries', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_failed_attachment_rolls_back_files_and_post(): void
    {
        $disk = Storage::fake('local');
        $this->signIn();
        EvidenceImage::creating(fn () => throw new \RuntimeException('Simulated storage metadata failure.'));
        $this->post('/theories', $this->postFields() + ['evidence' => [$this->image()]])->assertServerError();
        $this->assertDatabaseCount('entries', 0);
        $this->assertDatabaseCount('evidence_images', 0);
        $this->assertSame([], $disk->allFiles());
    }
}
