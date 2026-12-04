<?php

namespace App\Http\Controllers;

use App\Models\Market;
use App\Models\Complaint;
use App\Models\SellerOrder;
use App\Models\Order;
use App\Models\SellerInvitation;
use App\Models\Shop;
use App\Models\User;
use App\Services\InvitationSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        $markets = Market::count();
        $shops = Shop::count();
        $orders = Order::count();
        $pendingSellers = User::where('role', 'penjual')->where('status', 'pending')->count();
        $waitingAdmin = Complaint::where('status', 'waiting_admin')->count();
        $openComplaints = Complaint::where('status', '!=', 'closed')->count();
        $preparingOrders = SellerOrder::where('status', 'preparing')->count();
        $recentOrders = Order::with(['customer','market','shipment','sellerOrders'])->latest()->limit(6)->get();
        $recentComplaints = Complaint::with(['shop','orderItem','refund'])->latest()->limit(6)->get();
        return view('admin.dashboard', compact(
            'markets','shops','orders','pendingSellers','waitingAdmin',
            'openComplaints','preparingOrders','recentOrders','recentComplaints'
        ));
    }

    public function markets()
    {
        $markets = Market::with(['shops' => function ($query) {
            $query->with('seller')->withCount('products')->orderBy('name');
        }])->withCount('shops')->latest()->get();
        return view('admin.markets', compact('markets'));
    }

    public function storeMarket(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'address' => 'required|string|max:255',
            'area' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);
        Market::create($data);
        return back()->with('success', 'Pasar baru berhasil disimpan. Daftarkan lapak untuk mulai menampilkan produk.');
    }

    public function toggleMarket(Market $market)
    {
        $market->update(['is_active' => !$market->is_active]);
        return back()->with('success', 'Status pasar diperbarui.');
    }

    public function sellers()
    {
        $markets = Market::where('is_active', true)->orderBy('name')->get();
        $shops = Shop::with('seller','market')->latest()->get();
        return view('admin.sellers', compact('markets','shops'));
    }

    public function inviteSeller(Request $request, InvitationSender $sender)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:190|unique:users,email',
            'phone' => 'nullable|string|max:25',
            'shop_name' => 'required|string|max:150',
            'category' => 'required|string|max:70',
            'market_id' => 'required|exists:markets,id',
        ]);
        abort_unless(Market::whereKey($data['market_id'])->where('is_active',true)->exists(), 403);
        $token = Str::random(64);
        $seller = DB::transaction(function () use ($data,$token) {
            $seller = User::create([
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
                'password' => Hash::make(Str::random(48)), 'role' => 'penjual', 'status' => 'pending',
            ]);
            Shop::create([
                'market_id' => $data['market_id'], 'seller_id' => $seller->id,
                'name' => $data['shop_name'], 'category' => $data['category'], 'is_active' => true,
            ]);
            SellerInvitation::create([
                'seller_id' => $seller->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours(48),
            ]);
            return $seller;
        });
        $url = rtrim(config('app.url'), '/') . route('activation.form', $token, false);
        return back()->with('success', $sender->send($seller, $url, 'penjual'))
            ->with('invitation_url', $url);
    }

    public function resendSellerInvitation(User $seller, InvitationSender $sender)
    {
        abort_unless($seller->role === 'penjual' && $seller->status === 'pending', 403);
        $token = Str::random(64);
        DB::transaction(function () use ($seller,$token) {
            SellerInvitation::where('seller_id', $seller->id)->whereNull('used_at')
                ->update(['expires_at' => now()->subSecond()]);
            SellerInvitation::create([
                'seller_id' => $seller->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours(48),
            ]);
        });
        $url = rtrim(config('app.url'), '/') . route('activation.form', $token, false);
        return back()->with('success', $sender->send($seller, $url, 'penjual'))
            ->with('invitation_url', $url);
    }

    public function toggleShop(Shop $shop)
    {
        $shop->update(['is_active' => !$shop->is_active]);
        return back()->with('success', 'Status lapak diperbarui.');
    }

    public function orders()
    {
        $orders = Order::with('customer','market','shipment','payment','sellerOrders')->latest()->get();
        return view('admin.orders', compact('orders'));
    }
}