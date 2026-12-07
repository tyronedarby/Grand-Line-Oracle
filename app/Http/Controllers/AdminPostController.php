<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Services\SettleMarket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminPostController
{
    public function index(Request $request)
    {
        $types = Entry::MEMBER_ENTRY_TYPES;
        $filters = $request->validate([
            'section' => ['nullable', 'string', Rule::in(array_keys($types))],
            'q' => 'nullable|string|max:180',
        ]);
        $section = $filters['section'] ?? '';
        $search = $filters['q'] ?? '';
        $term = Str::lower($search);
        $posts = Entry::query()->whereIn('section', array_keys($types))->with(['author', 'market'])
            ->when($section !== '', fn ($query) => $query->where('section', $section))
            ->when($term !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->whereRaw('instr(lower(title), ?) > 0', [$term])
                ->orWhereHas('author', fn ($author) => $author->whereRaw('instr(username_key, ?) > 0', [$term]))))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.posts', compact('types', 'section', 'search', 'posts'));
    }

    public function destroy(Request $request, int $entry, SettleMarket $settlement)
    {
        $admin = $request->user();
        $section = DB::transaction(function () use ($entry, $admin, $settlement) {
            $post = Entry::whereIn('section', array_keys(Entry::MEMBER_ENTRY_TYPES))->lockForUpdate()->findOrFail($entry);

            if ($post->section === 'predictions') {
                $market = $post->market()->lockForUpdate()->first();
                if ($market && in_array($market->state, ['draft', 'open', 'locked'], true)) {
                    $market->update(['state' => 'locked']);
                    $settlement->run($market, $admin, 'cancel', 'Prediction deleted by an administrator.');
                }
            }

            $post->deleted_by = $admin->id;
            $post->save();
            $post->delete();

            return $post->section;
        }, 3);

        return to_route('admin.posts', ['section' => $section])
            ->with('status', ucfirst(Entry::MEMBER_ENTRY_TYPES[$section]).' deleted.');
    }
}
