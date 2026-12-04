<?php

namespace App\Http\Controllers;

use App\Models\CourierProfile;
use App\Models\Order;
use App\Models\SellerOrder;
use App\Models\Shipment;
use App\Services\CourierAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CourierController extends Controller
{
    private function profile(): CourierProfile
    {
        return CourierProfile::with('market')->where('user_id',auth()->id())->firstOrFail();
    }

    public function dashboard(CourierAssignmentService $dispatcher)
    {
        $profile = $this->profile();
        // Saat halaman kurir dibuka, coba lagi pesanan yang sudah siap dan belum kebagian kurir.
        if ($profile->is_available) $dispatcher->assignWaitingForMarket($profile->market_id);
        $tasks = Shipment::with(['order.customer','order.market','order.sellerOrders.shop'])
            ->where('courier_id',auth()->id())->latest()->limit(30)->get();
        return view('courier.dashboard',compact('profile','tasks'));
    }

    /** Pesanan selesai tetap bisa dilihat, tetapi tidak bisa diubah lagi. */
    public function history()
    {
        $shipments = Shipment::with(['order.customer', 'order.market', 'order.sellerOrders'])
            ->where('courier_id', auth()->id())
            ->where('status', 'delivered')
            ->whereHas('order', fn ($query) => $query->where('status', 'delivered'))
            ->latest('updated_at')
            ->paginate(10);

        return view('courier.history', compact('shipments'));
    }

    /**
     * Belum ada tabel pembagian komisi atau pencairan dana pada starter.
     * Oleh sebab itu yang ditampilkan adalah total ONGKIR pesanan selesai,
     * sebagai estimasi (sementara diasumsikan seluruh ongkir menjadi hak kurir).
     * Jangan menyebut angka ini saldo yang telah ditransfer.
     */
    public function earnings(Request $request)
    {
        $period = in_array($request->query('period'), ['day', 'week', 'month', 'all'], true)
            ? $request->query('period')
            : 'month';

        $start = match ($period) {
            'day' => now()->startOfDay(),
            'week' => now()->startOfWeek(),
            'month' => now()->startOfMonth(),
            default => null,
        };
        $end = match ($period) {
            'day' => now()->endOfDay(),
            'week' => now()->endOfWeek(),
            'month' => now()->endOfMonth(),
            default => null,
        };

        $query = Shipment::with(['order.customer', 'order.market'])
            ->where('courier_id', auth()->id())
            ->where('status', 'delivered')
            ->whereHas('order', function ($orderQuery) use ($start, $end) {
                $orderQuery->where('status', 'delivered');
                if ($start && $end) {
                    $orderQuery->whereBetween('delivered_at', [$start, $end]);
                }
            });

        $shipments = $query->latest('updated_at')->get();
        $totalOngkir = $shipments->sum(fn ($shipment) => (float) $shipment->order->shipping_cost);
        $jumlahPengiriman = $shipments->count();

        return view('courier.earnings', compact(
            'shipments', 'period', 'start', 'end', 'totalOngkir', 'jumlahPengiriman'
        ));
    }

    public function show(Shipment $shipment)
    {
        abort_unless((int)$shipment->courier_id===(int)auth()->id(),403);
        $shipment->load(['order.customer','order.market','order.payment','order.sellerOrders.shop','order.sellerOrders.items']);
        return view('courier.show',compact('shipment'));
    }

    public function pickup(Shipment $shipment,SellerOrder $sellerOrder)
    {
        DB::transaction(function() use($shipment,$sellerOrder) {
            $shipment = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            abort_unless((int)$shipment->courier_id===(int)auth()->id(),403);
            abort_unless(in_array($shipment->status,['assigned','collecting'],true),403);
            $part = SellerOrder::whereKey($sellerOrder->id)->lockForUpdate()->firstOrFail();
            abort_unless((int)$part->order_id===(int)$shipment->order_id,403);
            abort_unless($part->status==='ready',403,'Lapak belum siap diambil.');
            abort_unless($part->picked_up_at===null,403,'Barang sudah dicatat diambil.');
            $part->update(['picked_up_at'=>now()]);
            $remaining = SellerOrder::where('order_id',$shipment->order_id)
                ->whereNull('picked_up_at')->count();
            $shipment->update([
                'status'=>$remaining===0?'collected':'collecting',
                'picked_up_at'=>$remaining===0?now():null,
            ]);
        },3);
        return back()->with('success','Pengambilan barang dari lapak dicatat.');
    }

    public function startShipping(Shipment $shipment)
    {
        DB::transaction(function() use($shipment) {
            $shipment=Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            abort_unless((int)$shipment->courier_id===(int)auth()->id(),403);
            abort_unless($shipment->status==='collected',403,'Semua barang harus diambil dari lapak.');
            $order=Order::whereKey($shipment->order_id)->lockForUpdate()->firstOrFail();
            abort_unless($order->status==='pending',403);
            $shipment->update(['status'=>'shipped']);
            $order->update(['status'=>'shipped','shipped_at'=>now()]);
        },3);
        return back()->with('success','Pengiriman dimulai. Pelanggan dapat melihat statusnya.');
    }

    public function finish(Request $request,Shipment $shipment,CourierAssignmentService $dispatcher)
    {
        // Tagihan COD hanya wajib dikonfirmasi untuk pembayaran COD.
        // Pesanan QRIS/VA tidak memakai field cod_paid sama sekali.
        $shipment->loadMissing('order');
        $rules = ['delivery_code' => ['required', 'digits:6']];

        if ($shipment->order?->payment_method === 'cod') {
            $rules['cod_paid'] = ['required', 'accepted'];
        }

        $data = $request->validate($rules);
        $marketId=DB::transaction(function() use($shipment,$data) {
            $shipment=Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            abort_unless((int)$shipment->courier_id===(int)auth()->id(),403);
            abort_unless($shipment->status==='shipped',403,'Pengiriman belum aktif atau sudah selesai.');
            if (!$shipment->delivery_code_encrypted ||
                !hash_equals(Crypt::decryptString($shipment->delivery_code_encrypted),(string)$data['delivery_code'])) {
                throw ValidationException::withMessages(['delivery_code'=>'Kode penerimaan tidak cocok.']);
            }
            $order=Order::whereKey($shipment->order_id)->lockForUpdate()->firstOrFail();
            abort_unless($order->status==='shipped',403);
            $order->update(['status'=>'delivered','delivered_at'=>now()]);
            $order->sellerOrders()->update(['status'=>'completed']);
            $shipment->update(['status'=>'delivered','delivery_code_encrypted'=>null]);
            if ($order->payment_method==='cod') {
                $order->payment()->update(['status'=>'paid_cod','paid_at'=>now()]);
            }
            CourierProfile::where('user_id',auth()->id())->update(['is_available'=>true]);
            return (int)$order->market_id;
        },3);
        // Setelah kurir kembali tersedia, coba pesanan tertua yang menunggu.
        $dispatcher->assignWaitingForMarket($marketId);
        return redirect()->route('courier.dashboard')->with('success','Kode benar. Pesanan selesai dan kurir kembali tersedia.');
    }

    public function availability(Request $request,CourierAssignmentService $dispatcher)
    {
        $data=$request->validate(['is_available'=>'required|boolean']);
        $profile=$this->profile();
        $hasTask=Shipment::where('courier_id',auth()->id())
            ->whereIn('status',['assigned','collecting','collected','shipped'])->exists();
        abort_if($hasTask,403,'Selesaikan tugas aktif terlebih dahulu.');
        $profile->update(['is_available'=>(bool)$data['is_available']]);
        if ($profile->is_available) $dispatcher->assignWaitingForMarket($profile->market_id);
        return back()->with('success','Ketersediaan kurir diperbarui.');
    }
}