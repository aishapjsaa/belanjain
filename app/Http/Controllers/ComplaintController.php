<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ComplaintController extends Controller
{
    public function create(OrderItem $item)
    {
        $order=$item->sellerOrder->order;
        abort_unless($order->user_id===auth()->id() && $order->status==='delivered',403);
        abort_if($item->complaint()->exists(),403,'Produk ini sudah pernah dikomplain.');
        return view('complaints.create',compact('item','order'));
    }
    public function store(Request $request,OrderItem $item)
    {
        $order=$item->sellerOrder->order;
        abort_unless($order->user_id===auth()->id() && $order->status==='delivered' && !$item->complaint()->exists(),403);
        $data=$request->validate([
            'reason'=>'required|string|max:150','description'=>'required|string|max:2000',
            'requested_amount'=>'required|numeric|min:0','evidence'=>'required|image|mimes:jpeg,png,webp|max:5120'
        ]);
        if($data['requested_amount']>$item->subtotal) return back()->withErrors(['requested_amount'=>'Maksimal refund Rp'.number_format($item->subtotal,0,',','.')]);
        $path=$request->file('evidence')->store('complaints','public');
        $complaint=DB::transaction(function() use($item,$order,$data,$path){
            $c=Complaint::create(['order_id'=>$order->id,'order_item_id'=>$item->id,'user_id'=>auth()->id(),
                'shop_id'=>$item->sellerOrder->shop_id,'reason'=>$data['reason'],'description'=>$data['description'],
                'evidence_path'=>$path,'status'=>'waiting_seller']);
            Refund::create(['complaint_id'=>$c->id,'requested_amount'=>$data['requested_amount'],'status'=>'requested']);
            return $c;
        });
        return redirect()->route('complaints.show',$complaint)->with('success','Komplain dikirim ke penjual.');
    }
    public function show(Complaint $complaint)
    {
        $role=auth()->user()->role;
        $ok=match($role){
            'admin'=>true,
            'pelanggan'=>$complaint->user_id===auth()->id(),
            'penjual'=>$complaint->shop->seller_id===auth()->id(),
            default=>false
        };
        abort_unless($ok,403);
        $complaint->load('order','orderItem','shop','refund');
        return view('complaints.show',compact('complaint'));
    }
    public function customerIndex()
    {
        $complaints = Complaint::with(['orderItem','shop','refund'])
            ->where('user_id', auth()->id())->latest()->get();
        return view('complaints.index', compact('complaints'));
    }

    public function sellerIndex()
    {
        $shop=auth()->user()->shops()->firstOrFail();
        $complaints=Complaint::with('refund','orderItem')->where('shop_id',$shop->id)->latest()->get();
        return view('seller.complaints',compact('complaints'));
    }
    public function offer(Request $request,Complaint $complaint)
    {
        abort_unless(auth()->user()->role==='penjual' && $complaint->shop->seller_id===auth()->id(),403);
        $data=$request->validate(['offered_amount'=>'required|numeric|min:0', 'seller_response'=>'required|string|max:2000']);
        DB::transaction(function() use($complaint,$data){
            $complaint=Complaint::whereKey($complaint->id)->lockForUpdate()->firstOrFail();
            abort_unless($complaint->status==='waiting_seller',403,'Penawaran hanya boleh satu kali.');
            abort_unless($data['offered_amount']<=$complaint->orderItem->subtotal,422,'Nominal melebihi harga produk.');
            $complaint->refund()->update(['offered_amount'=>$data['offered_amount'],
                'seller_response'=>$data['seller_response'],'status'=>'offered']);
            $complaint->update(['status'=>'waiting_customer']);
        });
        return back()->with('success','Penawaran telah dikirim kepada pelanggan.');
    }
    public function customerReply(Request $request,Complaint $complaint)
    {
        abort_unless(auth()->user()->role==='pelanggan' && $complaint->user_id===auth()->id(),403);
        $data=$request->validate(['decision'=>'required|in:accept,reject']);
        DB::transaction(function() use($complaint,$data){
            $complaint=Complaint::whereKey($complaint->id)->lockForUpdate()->firstOrFail();
            abort_unless($complaint->status==='waiting_customer',403);
            if ($data['decision']==='accept') {
                $refund=$complaint->refund;
                $refund->update([
                    'customer_response'=>'accept',
                    'final_amount'=>$refund->offered_amount,
                    'status'=>'approved_pending_payment',
                    'decided_at'=>now(),
                ]);
                $complaint->update(['status'=>'closed']);
            } else {
                $complaint->refund()->update(['customer_response'=>'reject','status'=>'disputed']);
                $complaint->update(['status'=>'waiting_admin']);
            }
        });
        return back()->with('success','Tanggapan disimpan. Jika penawaran diterima, refund disetujui tanpa Admin; pengembalian dana nyata masih perlu diproses.');
    }
    public function adminIndex()
    {
        $complaints=Complaint::with('orderItem','shop','refund')->latest()->get();
        return view('admin.complaints',compact('complaints'));
    }
    public function decide(Request $request,Complaint $complaint)
    {
        abort_unless(auth()->user()->role==='admin',403);
        $data=$request->validate(['final_amount'=>'required|numeric|min:0','admin_note'=>'required|string|max:2000']);
        DB::transaction(function() use($complaint,$data){
            $complaint=Complaint::whereKey($complaint->id)->lockForUpdate()->firstOrFail();
            abort_unless($complaint->status==='waiting_admin',403,'Keputusan hanya setelah pelanggan menanggapi.');
            abort_unless($data['final_amount']<=$complaint->orderItem->subtotal,422,'Refund melebihi subtotal produk.');
            $complaint->refund()->update(['final_amount'=>$data['final_amount'],'admin_note'=>$data['admin_note'],
                'status'=>$data['final_amount']>0?'approved_simulated':'rejected','decided_at'=>now()]);
            $complaint->update(['status'=>'closed']);
        });
        return back()->with('success','Keputusan refund berhasil disimpan.');
    }
}