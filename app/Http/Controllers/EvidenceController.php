<?php

namespace App\Http\Controllers;

use App\Models\EvidenceImage;
use App\Services\AttachEvidence;
use App\Services\PublicCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EvidenceController
{
    public function __construct(private PublicCatalog $catalog) {}

    public function show(string $section, int $entry, int $image)
    {
        $record = $this->catalog->entries($section)->findOrFail($entry, ['id']);
        $attachment = $record->evidenceImages()->findOrFail($image);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->path), 404);

        return $disk->response($attachment->path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function store(Request $request, string $section, int $entry, AttachEvidence $evidence)
    {
        $record = $this->catalog->entries($section)->findOrFail($entry);
        abort_unless($record->author_id === $request->user()->id, 403);
        $data = $request->validate([
            'evidence' => ['required', 'array', 'min:1', 'max:'.EvidenceImage::MAX_PER_ENTRY],
            'evidence.*' => EvidenceImage::FILE_RULES,
        ]);

        DB::transaction(function () use ($record, $data, $evidence) {
            $locked = $this->catalog->entries($record->section)->lockForUpdate()->findOrFail($record->id);
            $evidence->attach($locked, $data['evidence']);
        });

        return redirect($record->url().'#evidence')->with('status', 'Evidence added.');
    }
}
