<?php

namespace App\Http\Controllers;

use App\Models\CourierInvitation;
use App\Models\CourierProfile;
use App\Models\Market;
use App\Models\User;
use App\Models\Shipment;
use App\Services\InvitationSender;
use App\Services\CourierAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminCourierController extends Controller
{
    public function index()
    {
        $markets = Market::where('is_active', true)
            ->orderBy('name')
            ->get();

        $couriers = CourierProfile::with([
            'user' => function ($query) {
                $query->withExists([
                    'deliveryShipments as has_active_task' => function ($query) {
                        $query->whereIn('status', [
                            'assigned',
                            'collecting',
                            'collected',
                            'shipped',
                        ]);
                    },
                ]);
            },
            'market',
        ])->latest()->get();

        return view(
            'admin.couriers',
            compact('markets', 'couriers')
        );
    }

    public function store(
        Request $request,
        InvitationSender $sender
    ) {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
            'phone' => 'nullable|string|max:25',
            'market_id' => 'required|exists:markets,id',
        ]);

        abort_unless(
            Market::whereKey($data['market_id'])
                ->where('is_active', true)
                ->exists(),
            403
        );

        $token = Str::random(64);

        $courier = DB::transaction(function () use ($data, $token) {

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make(Str::random(48)),
                'role' => 'kurir',
                'status' => 'pending',
            ]);

            CourierProfile::create([
                'user_id' => $user->id,
                'market_id' => $data['market_id'],
                'is_available' => false,
            ]);

            CourierInvitation::create([
                'courier_id' => $user->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours(48),
            ]);

            return $user;
        });

        $url = rtrim(config('app.url'), '/')
            . route('courier.activation.form', $token, false);

        return back()
            ->with(
                'success',
                $sender->send($courier, $url, 'kurir')
            )
            ->with('courier_invitation_url', $url);
    }

    public function resendCourierInvitation(
        User $courier,
        InvitationSender $sender
    ) {
        abort_unless(
            $courier->role === 'kurir' &&
            $courier->status === 'pending',
            403
        );

        $token = Str::random(64);

        DB::transaction(function () use ($courier, $token) {

            CourierInvitation::where(
                'courier_id',
                $courier->id
            )
                ->whereNull('used_at')
                ->update([
                    'expires_at' => now()->subSecond(),
                ]);

            CourierInvitation::create([
                'courier_id' => $courier->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours(48),
            ]);
        });

        $url = rtrim(config('app.url'), '/')
            . route('courier.activation.form', $token, false);

        return back()
            ->with(
                'success',
                $sender->send($courier, $url, 'kurir')
            )
            ->with('courier_invitation_url', $url);
    }

    public function toggleCourier(
        User $courier,
        CourierAssignmentService $dispatcher
    ) {
        abort_unless($courier->role === 'kurir', 403);

        $result = DB::transaction(function () use ($courier) {

            $profile = CourierProfile::where(
                'user_id',
                $courier->id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $user = User::whereKey($courier->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->status === 'pending') {
                return [
                    'error' => 'Kurir belum menyelesaikan aktivasi akun.',
                ];
            }

            // Nonaktifkan akun kurir.
            if ($user->status === 'active') {

                $activeTask = Shipment::where(
                    'courier_id',
                    $user->id
                )
                    ->whereIn('status', [
                        'assigned',
                        'collecting',
                        'collected',
                        'shipped',
                    ])
                    ->lockForUpdate()
                    ->first();

                if ($activeTask) {
                    return [
                        'error' => 'Kurir masih memiliki tugas aktif. Selesaikan pengiriman terlebih dahulu.',
                    ];
                }

                $user->update([
                    'status' => 'inactive',
                ]);

                $profile->update([
                    'is_available' => false,
                ]);

                return [
                    'success' => 'Akun kurir '
                        . $user->name
                        . ' berhasil dinonaktifkan.',
                    'activated' => false,
                ];
            }

            // Aktifkan kembali akun kurir.
            if ($user->status === 'inactive') {

                $user->update([
                    'status' => 'active',
                ]);

                $profile->update([
                    'is_available' => true,
                ]);

                return [
                    'success' => 'Akun kurir '
                        . $user->name
                        . ' berhasil diaktifkan kembali.',
                    'activated' => true,
                    'market_id' => (int) $profile->market_id,
                ];
            }

            return [
                'error' => 'Status akun kurir tidak valid.',
            ];

        }, 3);

        if (isset($result['error'])) {
            return back()->withErrors([
                'courier' => $result['error'],
            ]);
        }

        // Kurir yang aktif kembali dapat menerima
        // pesanan yang sedang menunggu pengiriman.
        if ($result['activated']) {
            $dispatcher->assignWaitingForMarket(
                $result['market_id']
            );
        }

        return back()->with(
            'success',
            $result['success']
        );
    }
}