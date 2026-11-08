<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use App\Models\User;
use App\Services\FaceVerificationServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    protected FaceVerificationServiceInterface $faceService;

    public function __construct(FaceVerificationServiceInterface $faceService)
    {
        $this->faceService = $faceService;
    }

    /**
     * Show login form (No public registration allowed)
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Authenticate via Email/Password
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $throttleKey = Str::lower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            
            LoginLog::create([
                'email_attempted' => $credentials['email'],
                'login_method' => 'password',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'locked',
                'failure_reason' => "Rate limited: too many failed attempts. Locked for {$seconds}s.",
            ]);

            return back()->withErrors([
                'email' => "Too many login attempts. Please wait {$seconds} seconds before trying again.",
            ]);
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password']], $remember)) {
            $request->session()->regenerate();
            RateLimiter::clear($throttleKey);

            $user = Auth::user();

            if ($user->status !== 'active') {
                Auth::logout();
                return back()->withErrors(['email' => 'Your institutional account has been suspended or deactivated. Contact Registrar.']);
            }

            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
                'login_attempts' => 0,
            ]);

            LoginLog::create([
                'user_id' => $user->id,
                'email_attempted' => $credentials['email'],
                'login_method' => 'password',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'success',
            ]);

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, 300);

        LoginLog::create([
            'email_attempted' => $credentials['email'],
            'login_method' => 'password',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'failed',
            'failure_reason' => 'Invalid email or password credentials.',
        ]);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our institutional records.',
        ])->onlyInput('email');
    }

    /**
     * Show optional Face Verification login page
     */
    public function showFaceLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.face-login');
    }

    /**
     * Process face verification login
     */
    public function faceLogin(Request $request)
    {
        $request->validate([
            'embedding' => ['required', 'string'],
            'liveness_score' => ['required', 'numeric', 'min:0', 'max:1'],
            'email_hint' => ['nullable', 'string', 'email'],
        ]);

        $liveness = (float) $request->input('liveness_score');
        $embedding = $request->input('embedding');
        $emailHint = $request->input('email_hint');

        $user = $this->faceService->authenticateFace($embedding, $liveness, $emailHint);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Facial verification failed. Ensure natural lighting, look directly into the camera, or sign in with your password.',
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Account is deactivated. Contact University Administration.',
            ], 403);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        LoginLog::create([
            'user_id' => $user->id,
            'email_attempted' => $user->email,
            'login_method' => 'face',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'success',
        ]);

        return response()->json([
            'success' => true,
            'redirect_url' => route('dashboard'),
            'message' => 'Biometric authentication verified.',
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'You have been securely signed out of Twin Campus.');
    }
}

