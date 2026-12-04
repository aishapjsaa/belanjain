<?php

namespace App\Http\Controllers;

use App\Models\CourierInvitation;
use App\Models\CourierProfile;
use App\Services\CourierAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CourierActivationController extends Controller
{
    public function form(string $token)
    {
        $invite = CourierInvitation::with('courier')
            ->where('token_hash', hash('sha256', $token))
            ->first();

        abort_unless(
            $invite &&
            !$invite->used_at &&
            $invite->expires_at->isFuture(),
            404,
            'Tautan tidak berlaku.'
        );

        return view(
            'auth.activate_courier',
            compact('invite', 'token')
        );
    }

    public function activate(
        Request $request,
        string $token,
        CourierAssignmentService $dispatcher
    ) {
        $data = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $result = DB::transaction(function () use ($token, $data) {

            $invite = CourierInvitation::where(
                'token_hash',
                hash('sha256', $token)
            )
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $invite->used_at ||
                $invite->expires_at->isPast(),
                403,
                'Tautan tidak berlaku.'
            );

            $courier = $invite->courier;

            abort_unless(
                $courier && $courier->role === 'kurir',
                403,
                'Akun bukan kurir.'
            );

            $courier->update([
                'password' => Hash::make($data['password']),
                'status' => 'active',
            ]);

            $profile = CourierProfile::where(
                'user_id',
                $courier->id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $profile->update([
                'is_available' => true,
            ]);

            $invite->update([
                'used_at' => now(),
            ]);

            return [
                'courier_id' => $courier->id,
                'market_id' => (int) $profile->market_id,
            ];

        }, 3);

        // Kurir dapat menerima tugas yang menunggu.
        $dispatcher->assignWaitingForMarket(
            $result['market_id']
        );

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
                'Aktivasi akun kurir berhasil! Silakan masuk menggunakan email dan password baru.'
            );
    }
}