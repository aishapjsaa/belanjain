<?php

namespace App\Http\Controllers;

use App\Models\SellerInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function loginForm()
    {
        return view('auth.login');
    }

    public function registerForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
            'phone' => 'nullable|string|max:25',
            'password' => 'required|string|min:8|confirmed',
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'pelanggan',
            'status' => 'active',
        ]);

        return redirect()
            ->route('login')
            ->with(
                'success',
                'Registrasi berhasil, silakan login.'
            );
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
            'status' => 'active',
        ])) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah, atau akun belum aktif.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route(match (Auth::user()->role) {
            'admin' => 'admin.dashboard',
            'penjual' => 'seller.dashboard',
            'kurir' => 'courier.dashboard',
            default => 'markets.index',
        });
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('markets.index');
    }

    public function activationForm(string $token)
    {
        $invite = SellerInvitation::with('seller')
            ->where('token_hash', hash('sha256', $token))
            ->first();

        abort_unless(
            $invite &&
            !$invite->used_at &&
            $invite->expires_at->isFuture(),
            404,
            'Undangan sudah tidak berlaku.'
        );

        return view(
            'auth.activate',
            compact('invite', 'token')
        );
    }

    public function activate(Request $request, string $token)
    {
        $data = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        DB::transaction(function () use ($data, $token) {

            $invite = SellerInvitation::where(
                'token_hash',
                hash('sha256', $token)
            )
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $invite->used_at ||
                $invite->expires_at->isPast(),
                403,
                'Undangan sudah tidak berlaku.'
            );

            $seller = $invite->seller;

            abort_unless(
                $seller && $seller->role === 'penjual',
                403,
                'Akun bukan penjual.'
            );

            $seller->update([
                'password' => Hash::make($data['password']),
                'status' => 'active',
            ]);

            $invite->update([
                'used_at' => now(),
            ]);

        }, 3);

        // Keluar dari sesi akun sebelumnya.
        if (Auth::check()) {
            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Langsung menuju halaman login.
        return redirect()
            ->route('login')
            ->with(
                'success',
                'Aktivasi akun pedagang berhasil! Silakan masuk menggunakan email dan password baru.'
            );
    }
}