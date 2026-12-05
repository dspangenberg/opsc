<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\OneTimePasswords\Enums\ConsumeOneTimePasswordResult;


class OtpController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function request(): Response
    {
        return Inertia::render('Auth/OtpLoginCreate', [
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function create(Request $request): Response
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();
        if ($user) {
            $user->sendOneTimePassword();
        }

        return Inertia::render('Auth/OtpLoginStore', [
            'email' => $user->email,
        ]);

    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();
        if ($user) {
            $result = $user->attemptLoginUsingOneTimePassword($request->otp);
            dump($result);
            if ($result->isOk()) {
                // it is best practice to regenerate the session id after a login
                $request->session()->regenerate();

                return redirect()->intended('app');
            }
        }

        return redirect('otp.request');


    }
}
