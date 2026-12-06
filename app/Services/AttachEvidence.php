<?php

namespace App\Services;

use App\Models\Entry;
use App\Models\EvidenceImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AttachEvidence
{
    /** Called inside the publishing transaction or with the existing entry locked. */
    public function attach(Entry $entry, array $files): void
    {
        if ($files === []) {
            return;
        }

        if ($entry->evidenceImages()->count() + count($files) > EvidenceImage::MAX_PER_ENTRY) {
            throw ValidationException::withMessages(['evidence' => 'Each post can have up to three evidence images.']);
        }

        $disk = Storage::disk('local');
        foreach ($files as $file) {
            $path = $file->hashName('evidence/'.$entry->id);
            DB::afterRollBack(fn () => $disk->delete($path));
            if (! $disk->putFileAs(dirname($path), $file, basename($path), 'private')) {
                throw new RuntimeException('Could not save the evidence image.');
            }
            $entry->evidenceImages()->create(['path' => $path]);
        }
    }
}
