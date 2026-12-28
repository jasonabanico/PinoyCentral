<?php

namespace App\Http\Controllers\Account;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Site\ContentType;
use App\Site\Editor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Sign-in for the public site, with a session. Same users table as the admin's JWT sign-in
 * (/api/auth/login), so one account works for both. Joining also makes the member's public profile.
 */
class AuthController extends Controller
{
    /** Usernames that would clash with addresses or read as official. */
    public const RESERVED_USERNAMES = ['me', 'admin', 'account', 'pinoycentral', 'pinoy-central', 'ambassador', 'ambassadors', 'support', 'help', 'login', 'register'];

    public function showLogin(): View
    {
        return view('account.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'That email and password do not match an account.']);
        }
        $request->session()->regenerate();

        return redirect()->intended('/account');
    }

    public function showRegister(): View
    {
        return view('account.register');
    }

    public function register(Request $request, Editor $editor): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'not_in:'.implode(',', self::RESERVED_USERNAMES)],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'username.regex' => 'Use lowercase letters and numbers, with hyphens between words.',
            'username.not_in' => 'That username is reserved. Choose another.',
        ]);
        if ($editor->slugTaken(ContentType::PROFILE, $input['username'], null)) {
            throw ValidationException::withMessages(['username' => 'That username is taken.']);
        }

        $user = DB::transaction(function () use ($input, $editor) {
            $user = User::create(['name' => $input['name'], 'email' => $input['email'], 'password' => $input['password']]);
            $editor->create(ContentType::PROFILE, [
                'title' => $input['name'],
                'slug' => $input['username'],
                'summary' => null,
                'status' => ItemStatus::Published,
            ], $user);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/account')->with('status', 'Welcome to Pinoy Central. Your profile is ready.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
