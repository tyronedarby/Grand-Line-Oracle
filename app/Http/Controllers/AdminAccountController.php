<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Wallet;
use Brick\Math\BigInteger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminAccountController
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:24',
            'status' => ['nullable', Rule::in(['active', 'frozen'])],
        ]);
        $search = $filters['q'] ?? '';
        $status = $filters['status'] ?? '';
        $accounts = User::with('wallet:id,user_id,balance')
            ->when($search !== '', fn ($query) => $query->whereRaw('instr(username_key, ?) > 0', [Str::lower($search)]))
            ->when($status !== '', fn ($query) => $query->where('suspended', $status === 'frozen'))
            ->orderBy('username_key')->paginate(20, ['id', 'username', 'role', 'suspended'])->withQueryString();

        return view('admin.accounts', compact('accounts', 'search', 'status'));
    }

    public function creditWallet(Request $request, int $account)
    {
        $data = $request->validate([
            'amount' => ['bail', 'required', 'regex:/^[0-9]+$/D', 'integer', 'min:1'],
            'grant_id' => 'required|uuid',
        ]);
        $amount = (int) $data['amount'];
        $reference = 'admin-credit-'.$request->user()->id.'-'.Str::lower($data['grant_id']);

        $username = DB::transaction(function () use ($account, $amount, $reference) {
            $target = User::lockForUpdate()->findOrFail($account);
            $wallet = $target->wallet()->lockForUpdate()->firstOrFail();
            $existing = $wallet->transactions()->where('reference', $reference)->first();

            if ($existing) {
                if ((int) $existing->amount !== $amount) {
                    throw ValidationException::withMessages(['amount' => 'This form already credited a different amount. Reload the account page to make another grant.']);
                }

                return $target->username;
            }

            if (BigInteger::of($wallet->balance)->plus($amount)->isGreaterThan(PHP_INT_MAX)) {
                throw ValidationException::withMessages(['amount' => 'This grant would exceed the maximum wallet balance.']);
            }

            $wallet->increment('balance', $amount);
            $wallet->transactions()->create(['reference' => $reference, 'amount' => $amount]);

            return $target->username;
        }, 3);

        return back()->with('status', 'Credited '.Wallet::formatBerries($amount).' berries to '.$username.'.');
    }

    public function update(Request $request, int $account)
    {
        $data = $request->validate(['status' => ['required', 'string', Rule::in(['active', 'frozen'])]]);
        $freeze = $data['status'] === 'frozen';
        $adminId = $request->user()->id;

        $username = DB::transaction(function () use ($account, $adminId, $freeze) {
            $users = User::whereKey([$adminId, $account])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $admin = $users->get($adminId);
            abort_unless($admin && ! $admin->suspended && $admin->can('administer'), 403);
            $target = $users->get($account);
            abort_unless($target, 404);

            if ($target->suspended !== $freeze) {
                $target->suspended = $freeze;
                if ($freeze) {
                    $target->setRememberToken(Str::random(60));
                    DB::table('sessions')->where('user_id', $target->id)->delete();
                }
                $target->save();
                DB::table('account_status_changes')->insert([
                    'account_id' => $target->id,
                    'changed_by' => $adminId,
                    'suspended' => $freeze,
                    'created_at' => now(),
                ]);
            }

            return $target->username;
        }, 3);

        if ($account === $adminId && $freeze) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('home')->with('status', 'Your account is now frozen.');
        }

        return back()->with('status', $username.($freeze ? ' is now frozen.' : ' is now active.'));
    }
}
