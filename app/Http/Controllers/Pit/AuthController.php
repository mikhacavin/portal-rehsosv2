<?php

namespace App\Http\Controllers\Pit;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Urutan halaman PIT untuk landing setelah login.
     * Key = route name, value = permission key.
     *
     * @var array<string, string>
     */
    protected array $landingOrder = [
        'pit.dashboard' => 'dashboard.view',
        'pit.target-anggaran' => 'budgets.view',
        'pit.timeline' => 'timeline.view',
        'pit.direktori-tautan' => 'links.view',
        'pit.pusat-dokumen' => 'documents.view',
        'pit.direktori-pejabat' => 'officials.view',
    ];

    /**
     * Tampilkan halaman login.
     * Jika pengguna sudah terautentikasi dan layak,
     * arahkan ke halaman landing yang diizinkan.
     */
    public function showLogin(Request $request)
    {
        $user = Auth::guard('web')->user();

        if ($user && app(\App\Services\Pit\AccessControl::class)->isEligible($user)) {
            $landing = $this->findLandingPage($user);

            if ($landing) {
                return redirect()->route($landing);
            }

            return view('pit.auth.no-access');
        }

        return view('pit.auth.login');
    }

    /**
     * Proses autentikasi login.
     */
    public function login(Request $request)
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge([
                'email' => strtolower(trim($email)),
            ]);
        }

        $credentials = $request->validate([
            'email' => 'required|email:filter|max:255',
            'password' => 'required|string',
        ]);

        $ip = $request->ip();

        $keyEmailIp = 'pit.login:email-ip:' . hash(
            'sha256',
            $credentials['email'] . '|' . $ip
        );

        $keyIp = 'pit.login:ip:' . $ip;

        foreach ([
            [$keyEmailIp, 5],
            [$keyIp, 30],
        ] as [$key, $maxAttempts]) {

            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $seconds = RateLimiter::availableIn($key);

                throw ValidationException::withMessages([
                    'email' => 'Terlalu banyak percobaan login. '
                        . 'Silakan coba lagi dalam '
                        . $seconds . ' detik.',
                ]);
            }
        }

        $password = $credentials['password'];
        $validBcryptInput = strlen($password) <= 72 && !str_contains($password, "\0");
        $authenticated = (config('hashing.driver') !== 'bcrypt' || $validBcryptInput)
            && Auth::guard('web')->attemptWhen(
                $credentials,
                fn (User $user) => Gate::forUser($user)->allows('pit.enter'),
            );

        if (!$authenticated) {
            RateLimiter::hit($keyEmailIp, 60);
            RateLimiter::hit($keyIp, 60);

            throw ValidationException::withMessages([
                'email' => 'Email, password, atau akun Anda '
                    . 'tidak valid atau tidak aktif.',
            ]);
        }

        RateLimiter::clear($keyEmailIp);

        $request->session()->regenerate();

        $user = Auth::guard('web')->user();
        $landing = $this->findLandingPage($user);

        if ($landing) {
            return redirect()->route($landing);
        }

        return view('pit.auth.no-access');
    }

    /**
     * Proses logout.
     */
    public function logout(Request $request)
    {
        if (!Auth::guard('web')->check()) {
            return redirect()->route('pit.login');
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('pit.login');
    }

    /**
     * Cari halaman landing pertama yang diizinkan untuk pengguna.
     */
    protected function findLandingPage(User $user): ?string
    {
        foreach ($this->landingOrder as $routeName => $permissionKey) {
            if (Gate::forUser($user)->allows('pit.permission', [$permissionKey])) {
                return $routeName;
            }
        }

        return null;
    }
}