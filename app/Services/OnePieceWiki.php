<?php

namespace App\Services;

use App\Exceptions\WikiUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OnePieceWiki
{
    private const SITE = 'https://onepiece.fandom.com';

    public static function articleUrl(int $pageId): string
    {
        return self::SITE.'/?curid='.$pageId;
    }

    public function search(string $term): array
    {
        return Cache::remember('onepiece-wiki:search:'.hash('sha256', $term), now()->addMinutes(15), function () use ($term) {
            $rows = $this->query(['list' => 'prefixsearch', 'psnamespace' => 0, 'pslimit' => 8, 'pssearch' => $term], 'prefixsearch');
            $results = [];
            foreach ($rows as $row) {
                if ($page = $this->article($row)) {
                    $results[] = $page;
                }
            }

            return $results;
        });
    }

    public function resolve(string $title): ?array
    {
        return Cache::remember('onepiece-wiki:title:'.hash('sha256', $title), now()->addHour(), function () use ($title) {
            $rows = $this->query(['titles' => $title, 'redirects' => 1], 'pages');

            return count($rows) === 1 ? $this->article($rows[0]) : null;
        });
    }

    private function article(mixed $row): ?array
    {
        if (! is_array($row) || ($row['ns'] ?? null) !== 0 || ! is_int($row['pageid'] ?? null)
            || $row['pageid'] < 1 || ! is_string($row['title'] ?? null) || $row['title'] === '' || mb_strlen($row['title']) > 255) {
            return null;
        }

        return ['id' => $row['pageid'], 'title' => $row['title'], 'url' => self::articleUrl($row['pageid'])];
    }

    private function query(array $parameters, string $resultKey): array
    {
        try {
            $response = Http::acceptJson()->withUserAgent('GrandLineOracle/1.0 (One Piece community reference lookup)')
                ->connectTimeout(3)->timeout(6)->withoutRedirecting()->get(self::SITE.'/api.php', [
                    'action' => 'query', 'format' => 'json', 'formatversion' => 2,
                ] + $parameters);
        } catch (ConnectionException $exception) {
            throw new WikiUnavailable('Could not reach the One Piece Wiki.', previous: $exception);
        }

        $data = $response->json();
        $rows = $data['query'][$resultKey] ?? null;
        if (! $response->successful() || isset($data['error']) || ! is_array($rows) || ! array_is_list($rows)) {
            throw new WikiUnavailable('Unexpected response from the One Piece Wiki.');
        }

        return $rows;
    }
}
