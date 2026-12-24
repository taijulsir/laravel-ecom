<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\LoginRequest;
use App\Http\Requests\Shop\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): UserResource
    {
        $this->ensureSession($request);

        $user = User::create($request->validated());

        $this->startSession($request, $user);

        return new UserResource($user);
    }

    public function login(LoginRequest $request): UserResource
    {
        $this->ensureSession($request);

        if (! Auth::guard('web')->validate($request->validated())) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $user = User::where('email', $request->input('email'))->firstOrFail();

        if (! $user->is_active) {
            abort(403, 'This account has been deactivated.');
        }

        $this->startSession($request, $user);

        return new UserResource($user);
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    private function ensureSession(Request $request): void
    {
        // Only requests from the storefront's own origin get a session.
        if (! $request->hasSession()) {
            abort(403, 'Sign in is only available from the storefront origin.');
        }
    }

    private function startSession(Request $request, User $user): void
    {
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
    }
}
