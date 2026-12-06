<x-layout title="Preferences"><x-heading :title="request()->routeIs('settings') ? 'Settings' : 'Spoiler preferences'" />
    <form class="card fields" method="post" action="{{ route('preferences.save') }}">@csrf
        <h2>Spoiler protection</h2>
        <label>Reading preference<select name="reader"><option value="manga">Manga reader</option><option value="anime" @selected(($prefs['reader'] ?? '')==='anime')>Anime-only viewer</option></select></label>
        <label>Latest completed chapter<input name="chapter" type="number" min="0" value="{{ $prefs['chapter'] ?? 0 }}"></label>
        <label>Latest completed episode<input name="episode" type="number" min="0" value="{{ $prefs['episode'] ?? 0 }}"></label>
        <input type="hidden" name="warnings" value="0"><label><input type="checkbox" name="warnings" value="1" @checked($prefs['warnings'] ?? true)> Hide entries beyond my progress</label>
        <button class="gold">Save preferences</button>
    </form>
    @if(request()->routeIs('settings'))
        <form class="card fields" method="post" enctype="multipart/form-data" action="{{ route('settings.update') }}">@csrf
            <h2>Profile</h2><label>Biography<textarea name="bio" maxlength="1000">{{ old('bio',auth()->user()->bio) }}</textarea></label>
            <label>Avatar (JPEG, PNG or WebP, up to 2 MB)<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label><button class="gold">Save profile</button>
        </form>
        <details class="card"><summary>Delete my account</summary><form class="fields" method="post" action="{{ route('settings.delete') }}">@csrf @method('DELETE')
            <p>Deletion permanently removes your profile and account access. An anonymous transaction history is retained.</p><label>Current password<input name="password" type="password" autocomplete="current-password" required></label><button class="no">Permanently delete account</button>
        </form></details>
    @endif
</x-layout>
