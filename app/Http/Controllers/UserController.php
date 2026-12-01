<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /** Only staff (cashiers) are listed; administrator accounts are never shown here. */
    public function index(Request $request)
    {
        $query = User::query()->where('role', '!=', 'admin');

        if ($search = trim((string) $request->input('q'))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }

        $users = $query->orderBy('is_approved')->orderBy('name')->paginate(10)->withQueryString();

        $staff = User::where('role', '!=', 'admin');
        $cashiers = (clone $staff)->count();
        $pending = (clone $staff)->where('is_approved', false)->count();
        $resetRequests = (clone $staff)->whereNotNull('reset_requested_at')->count();

        return view('users.index', compact('users', 'cashiers', 'pending', 'resetRequests'));
    }

    public function approve(User $user)
    {
        $this->staffOnly($user);

        $user->update(['is_approved' => true]);
        Pos::log(null, 'auth', 'Approved user '.$user->name);

        return back()->with('success', "{$user->name} approved. They can log in now.");
    }

    public function resetPassword(User $user)
    {
        $this->staffOnly($user);

        // 8 easy-to-type characters: 6 lowercase letters + 2 digits.
        $temp = Str::lower(Str::random(6)).random_int(10, 99);

        $user->forceFill([
            'password' => Hash::make($temp),
            'reset_requested_at' => null,
            'remember_token' => Str::random(60),
        ])->save();

        Pos::log(null, 'auth', 'Reset password of '.$user->name);

        return back()
            ->with('success', "Password of {$user->name} was reset.")
            ->with('temp_password', ['name' => $user->name, 'email' => $user->email, 'password' => $temp]);
    }

    public function update(Request $request, User $user)
    {
        $this->staffOnly($user);

        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'suffix' => 'nullable|string|max:10',
            'cashier_id' => 'nullable|string|max:30|unique:users,cashier_id,'.$user->id,
            'gender' => 'nullable|in:Male,Female',
            'email' => 'required|email|max:255|unique:users,email,'.$user->id,
            'phone' => 'nullable|string|max:30',
            'birthday' => 'nullable|date|before:today|after:1900-01-01',
            'address' => 'nullable|string|max:255',
            'role' => 'required|in:admin,cashier',
        ]);

        $user->update($data);
        Pos::log(null, 'auth', 'Updated user '.$user->name);

        return back()->with('success', "User \"{$user->name}\" updated.");
    }

    public function destroy(User $user)
    {
        $this->staffOnly($user);

        $name = $user->name;
        $user->delete();
        Pos::log(null, 'auth', 'Deleted user '.$name);

        return back()->with('success', "User \"{$name}\" deleted.");
    }

    /** Administrator accounts cannot be managed from the Users page. */
    private function staffOnly(User $user): void
    {
        abort_if($user->isAdmin(), 404);
    }
}
