<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Pos;
use Illuminate\Http\Request;

class ForgotPasswordController extends Controller
{
    public function show()
    {
        return view('auth.forgot');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255']);

        $user = User::where('email', $data['email'])->first();
        if ($user) {
            $user->forceFill(['reset_requested_at' => now()])->save();
            Pos::log(null, 'auth', 'Password reset requested by '.$user->name);
        }

        return back()->with('status', 'Request sent to the administrator. Please wait for them to give you a new password, then change it in Settings.');
    }
}
