<?php

namespace App\Http\Controllers;

use App\Models\PredictionEntry;
use App\Models\User;
use App\Services\PublicCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AccountController
{
    public function __construct(private PublicCatalog $catalog) {}

    public function dashboard(Request $request)
    {
        $user = $request->user();

        return view('dashboard', [
            'records' => $this->catalog->entries('theories')->cards()->where('author_id', $user->id)->latest()->get(),
            'predictions' => $this->catalog->entries('predictions')->cards()
                ->whereHas('market.bets', fn ($q) => $q->where('user_id', $user->id))->latest()->get(),
        ]);
    }

    public function bookmarks(Request $request)
    {
        return view('bookmarks', ['records' => $this->catalog->entries('theories')->cards()
            ->whereIn('id', DB::table('bookmarks')->select('entry_id')->where('user_id', $request->user()->id))->latest()->paginate(12)]);
    }

    public function settings(Request $request)
    {
        return view('settings', ['prefs' => $this->catalog->preferences()]);
    }

    public function spoilers(Request $request)
    {
        $prefs = $request->validate(['reader' => 'required|in:manga,anime', 'chapter' => 'nullable|integer|min:0|max:100000',
            'episode' => 'nullable|integer|min:0|max:100000', 'warnings' => 'required|boolean']);
        $prefs['warnings'] = $request->boolean('warnings');
        $request->session()->put('spoilers', $prefs);
        $request->user()?->update(['spoiler_preferences' => $prefs]);

        return back()->with('status', 'Spoiler preferences saved.');
    }

    public function update(Request $request)
    {
        $data = $request->validate(['bio' => 'nullable|string|max:1000', 'avatar' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048|dimensions:max_width=3000,max_height=3000']);
        $old = $request->user()->avatar;
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        } else {
            unset($data['avatar']);
        }
        $request->user()->update($data);
        if (isset($data['avatar']) && $old) {
            Storage::disk('public')->delete($old);
        }

        return to_route('profile', $request->user())->with('status', 'Profile saved.');
    }

    public function delete(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);
        $user = $request->user();
        $avatar = $user->avatar;
        DB::transaction(function () use ($user) {
            User::lockForUpdate()->findOrFail($user->id);
            if (PredictionEntry::where('user_id', $user->id)->whereHas('market', fn ($q) => $q->whereIn('state', ['open', 'locked']))->exists()) {
                throw ValidationException::withMessages(['account' => 'Your account has unsettled predictions. Wait for settlement before deleting it.']);
            }
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->notifications()->delete();
            $user->delete();
        });
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($avatar) {
            Storage::disk('public')->delete($avatar);
        }

        return to_route('home')->with('status', 'Account deleted.');
    }
}
