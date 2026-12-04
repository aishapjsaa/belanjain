<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerOrder;
use App\Models\Shop;
use App\Services\CourierAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Barryvdh\DomPDF\Facade\Pdf;

class SellerController extends Controller
{
    private function shop(): Shop
    {
        return Shop::where('seller_id', auth()->id())->firstOrFail();
    }

    public function dashboard()
    {
        $shop = $this->shop();
        $pending = SellerOrder::where('shop_id', $shop->id)
            ->where('status', 'pending')
            ->whereHas('order', fn ($q) => $q->where('status', 'pending'))->count();
        $products = Product::where('shop_id', $shop->id)->where('is_archived', false)->count();
        $newComplaints = Complaint::where('shop_id', $shop->id)->where('status', 'waiting_seller')->count();
        $openComplaints = Complaint::where('shop_id', $shop->id)->where('status', '!=', 'closed')->count();
        $recentOrders = SellerOrder::with(['order.customer', 'order.payment', 'items'])
            ->where('shop_id', $shop->id)
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->latest()->limit(5)->get();
        $recentComplaints = Complaint::with(['orderItem', 'refund', 'order.customer'])
            ->where('shop_id', $shop->id)->latest()->limit(5)->get();
        return view('seller.dashboard', compact(
            'shop', 'pending', 'products', 'newComplaints', 'openComplaints',
            'recentOrders', 'recentComplaints'
        ));
    }

    public function products()
    {
        $shop = $this->shop();
        $products = $shop->products()->latest()->get();
        return view('seller.products', compact('shop', 'products'));
    }

    public function productCreate() { return $this->productForm(null); }
    public function productEdit(Product $product) { return $this->productForm($product); }
    public function productStore(Request $request) { return $this->saveProduct($request, null); }
    public function productUpdate(Request $request, Product $product) { return $this->saveProduct($request, $product); }

    private function productForm(?Product $product)
    {
        $shop = $this->shop();
        if ($product && $product->exists) {
            abort_unless((int) $product->shop_id === (int) $shop->id, 403);
        }
        return view('seller.product_form', compact('product', 'shop'));
    }

    private function saveProduct(Request $request, ?Product $product)
    {
        $shop = $this->shop();
        if ($product && $product->exists) {
            abort_unless((int) $product->shop_id === (int) $shop->id, 403);
        }
        $data = $request->validate([
            'name' => ['required','string','max:150'],
            'category' => ['required','string','max:60'],
            'unit' => ['required','string','max:30'],
            'price' => ['required','numeric','min:1','max:99999999'],
            'stock' => ['required','integer','min:0','max:999999'],
            'description' => ['nullable','string','max:3000'],
            'image' => [$product ? 'nullable' : 'required', 'image','mimes:jpeg,png,webp','max:5120'],
        ]);
        $newImage = null;
        if ($request->hasFile('image')) {
            $newImage = $request->file('image')->store('products', 'public');
            $data['image_path'] = $newImage;
        }
        unset($data['image']);
        try {
            if ($product && $product->exists) {
                $oldImage = $product->image_path;
                $product->update($data);
                if ($newImage && $oldImage) Storage::disk('public')->delete($oldImage);
            } else {
                Product::create(array_merge($data, ['shop_id' => $shop->id]));
            }
        } catch (\Throwable $e) {
            if ($newImage) Storage::disk('public')->delete($newImage);
            throw $e;
        }
        return redirect()->route('seller.products')
            ->with('success', 'Produk berhasil disimpan. Foto, harga, dan stok terbaru sudah tersedia di katalog.');
    }

    public function archive(Product $product)
    {
        abort_unless((int)$product->shop_id === (int)$this->shop()->id, 403);
        $product->update(['is_archived' => !$product->is_archived]);
        return back()->with('success', $product->is_archived ? 'Produk diarsipkan.' : 'Produk kembali aktif.');
    }

    public function productDestroy(Product $product)
    {
        abort_unless((int)$product->shop_id === (int)$this->shop()->id, 403);
        $usedInOrders = DB::table('order_items')->where('product_id', $product->id)->exists();
        $usedInCarts = DB::table('cart_items')->where('product_id', $product->id)->exists();
        if ($usedInOrders || $usedInCarts) {
            return back()->withErrors(['produk' => 'Produk tidak bisa dihapus permanen karena masih ada dalam riwayat pesanan atau keranjang pelanggan. Gunakan Arsipkan agar riwayat tetap aman.']);
        }
        $imagePath = $product->image_path;
        $product->delete();
        if ($imagePath) Storage::disk('public')->delete($imagePath);
        return back()->with('success', 'Produk yang belum pernah dipesan berhasil dihapus permanen.');
    }

    public function orders()
    {
        $shop = $this->shop();
        $sellerOrders = SellerOrder::with('order.payment','order.shipment','order.sellerOrders','items')
            ->where('shop_id', $shop->id)->latest()->get();
        return view('seller.orders', compact('shop', 'sellerOrders'));
    }

    public function orderDetail(SellerOrder $sellerOrder)
    {
        $shop = $this->shop();
        abort_unless((int)$sellerOrder->shop_id === (int)$shop->id, 403);
        $sellerOrder->load('items','order.customer','order.market','order.payment',
            'order.shipment','order.sellerOrders.shop');
        return view('seller.order_show', compact('sellerOrder', 'shop'));
    }

    public function progress(SellerOrder $sellerOrder, CourierAssignmentService $dispatcher)
    {
        abort_unless((int)$sellerOrder->shop_id === (int)$this->shop()->id, 403);
        $marketId = DB::transaction(function () use ($sellerOrder) {
            $order = Order::whereKey($sellerOrder->order_id)->lockForUpdate()->firstOrFail();
            $part = SellerOrder::whereKey($sellerOrder->id)->lockForUpdate()->firstOrFail();
            $allowed = $order->payment_method === 'cod' || $order->payment?->status === 'paid_simulated';
            abort_unless($allowed && $order->status === 'pending', 403, 'Pesanan belum dibayar atau tidak aktif.');
            $next = match ($part->status) {
                'pending' => 'preparing',
                'preparing' => 'ready',
                default => null,
            };
            abort_unless($next !== null, 403, 'Status tidak dapat dinaikkan.');
            $part->update(['status' => $next]);
            return (int)$order->market_id;
        }, 3);
        $dispatcher->assignWaitingForMarket($marketId);
        return back()->with('success', 'Status pesanan berhasil diperbarui. Kurir ditugaskan otomatis setelah semua lapak siap.');
    }

    private function reportData(Request $request): array
    {
        $shop = $this->shop();
        $period = in_array($request->query('period', 'month'), ['day','week','month'], true)
            ? $request->query('period', 'month') : 'month';
        $start = match($period) {'day' => now()->startOfDay(), 'week' => now()->startOfWeek(), default => now()->startOfMonth()};
        $end = match($period) {'day' => now()->endOfDay(), 'week' => now()->endOfWeek(), default => now()->endOfMonth()};
        $sellerOrders = SellerOrder::with('order','items')->where('shop_id', $shop->id)
            ->whereHas('order', fn ($q) => $q->where('status', 'delivered')
                ->whereBetween('delivered_at', [$start, $end]))->get();
        $gross = $sellerOrders->sum(fn($so) => $so->items->sum('subtotal'));
        $sold = $sellerOrders->sum(fn($so) => $so->items->sum('quantity'));
        $refund = DB::table('refunds')->join('complaints', 'refunds.complaint_id', '=', 'complaints.id')
            ->where('complaints.shop_id', $shop->id)
            ->whereIn('refunds.status', ['approved_simulated', 'approved_pending_payment', 'paid'])
            ->whereBetween('refunds.decided_at', [$start, $end])
            ->sum('refunds.final_amount');
        return compact('shop','period','start','end','sellerOrders','gross','sold','refund')
            + ['net' => $gross - $refund];
    }

    public function report(Request $request)
    {
        return view('seller.report', $this->reportData($request));
    }

    public function reportPdf(Request $request)
    {
        abort_unless(class_exists(Pdf::class) && class_exists(\Dompdf\Dompdf::class), 503,
            'Paket PDF belum dipasang. Jalankan: composer require barryvdh/laravel-dompdf');
        $data = $this->reportData($request);
        return Pdf::loadView('seller.report_pdf', $data)
            ->setPaper('a4','landscape')
            ->download('belanjain-laporan-'.$data['period'].'-'.now()->format('Ymd').'.pdf');
    }

    public function reportExcel(Request $request)
    {
        abort_unless(class_exists(Spreadsheet::class), 503,
            'Paket Excel belum dipasang. Jalankan: composer require phpoffice/phpspreadsheet');
        $data = $this->reportData($request);
        $sheetFile = new Spreadsheet();
        $sheet = $sheetFile->getActiveSheet();
        $sheet->setTitle('Laporan Penjualan');
        $sheet->fromArray([
            ['LAPORAN PENJUALAN BELANJAIN'],
            ['Lapak', $data['shop']->name],
            ['Periode', $data['start']->format('d/m/Y').' - '.$data['end']->format('d/m/Y')],
            ['Total penjualan produk (Rp)', (float)$data['gross']],
            ['Jumlah produk terjual', (int)$data['sold']],
            ['Refund disetujui (Rp)', (float)$data['refund']],
            ['Pendapatan bersih estimasi (Rp)', (float)$data['net']],
            [],
            ['Kode pesanan','Tanggal selesai','Produk terjual','Subtotal lapak (Rp)'],
        ], null, 'A1');
        $row = 10;
        foreach ($data['sellerOrders'] as $orderPart) {
            $sheet->fromArray([
                'BLJ-'.$orderPart->order_id,
                optional($orderPart->order->delivered_at)->format('d/m/Y H:i'),
                $orderPart->items->sum('quantity'),
                (float)$orderPart->items->sum('subtotal'),
            ], null, 'A'.$row++);
        }
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(17);
        $sheet->getStyle('A9:D9')->getFont()->setBold(true);
        $sheet->getStyle('A9:D9')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFE7F1E8');
        foreach (['A'=>24,'B'=>24,'C'=>24,'D'=>28] as $col=>$width) $sheet->getColumnDimension($col)->setWidth($width);
        $sheet->getStyle('B4:B7')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('D10:D'.max(10,$row))->getNumberFormat()->setFormatCode('#,##0');
        $file = 'belanjain-laporan-'.$data['period'].'-'.now()->format('Ymd').'.xlsx';

        // Simpan sebagai workbook XLSX yang utuh di disk sebelum mengirim file.
        // Mengirim langsung ke php://output dapat rusak bila ada keluaran debug/warning.
        $directory = storage_path('app/belanjain-temp-reports');
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            abort(500, 'Folder sementara laporan tidak dapat dibuat.');
        }
        $tempPath = $directory.'/'.Str::random(24).'.xlsx';

        try {
            (new Xlsx($sheetFile))->save($tempPath);
            $sheetFile->disconnectWorksheets();

            if (!is_file($tempPath) || filesize($tempPath) < 500) {
                throw new \RuntimeException('File Excel gagal dibuat.');
            }
            $zip = new \ZipArchive();
            if ($zip->open($tempPath) !== true) {
                throw new \RuntimeException('Berkas Excel tidak memiliki struktur ZIP yang valid.');
            }
            $valid = $zip->locateName('[Content_Types].xml') !== false;
            $zip->close();
            if (!$valid) {
                throw new \RuntimeException('Isi workbook XLSX tidak valid.');
            }

            return response()->download($tempPath, $file, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store, max-age=0',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
            throw $e;
        }
    }
}