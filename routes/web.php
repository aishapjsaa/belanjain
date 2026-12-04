<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CourierController;
use App\Http\Controllers\AdminCourierController;
use App\Http\Controllers\CourierActivationController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SellerController;
use Illuminate\Support\Facades\Route;


// HALAMAN PUBLIK

Route::redirect('/', '/pasar');

Route::get('/pasar', [MarketController::class, 'index'])
    ->name('markets.index');

Route::get('/pasar/{market}/produk', [MarketController::class, 'catalog'])
    ->name('markets.catalog');

Route::get('/produk/{product}', [MarketController::class, 'product'])
    ->name('products.show');


// AUTENTIKASI

Route::get('/login', [AuthController::class, 'loginForm'])
    ->name('login')
    ->middleware('guest');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.submit')
    ->middleware('guest');

Route::get('/register', [AuthController::class, 'registerForm'])
    ->name('register')
    ->middleware('guest');

Route::post('/register', [AuthController::class, 'register'])
    ->name('register.submit')
    ->middleware('guest');

Route::get('/aktivasi/{token}', [AuthController::class, 'activationForm'])
    ->name('activation.form');

Route::post('/aktivasi/{token}', [AuthController::class, 'activate'])
    ->name('activation.submit');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');


// PELANGGAN

Route::middleware(['auth', 'role:pelanggan'])->group(function () {

    Route::get('/keranjang', [CartController::class, 'index'])
        ->name('cart.index');

    Route::post('/keranjang/tambah/{product}', [CartController::class, 'add'])
        ->name('cart.add');

    Route::patch('/keranjang/{item}', [CartController::class, 'update'])
        ->name('cart.update');

    Route::delete('/keranjang/{item}', [CartController::class, 'remove'])
        ->name('cart.remove');

    Route::delete('/keranjang', [CartController::class, 'clear'])
        ->name('cart.clear');

    Route::get('/checkout', [CheckoutController::class, 'form'])
        ->name('checkout.form');

    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->name('checkout.store');

    Route::post('/pembayaran/{order}/konfirmasi-demo', [CheckoutController::class, 'simulatePayment'])
        ->name('payments.simulate');

    Route::get('/pesanan', [OrderController::class, 'index'])
        ->name('orders.index');

    Route::get('/pesanan/{order}', [OrderController::class, 'show'])
        ->name('orders.show');

    Route::post('/pesanan/{order}/batal', [OrderController::class, 'cancel'])
        ->name('orders.cancel');

    Route::post('/pesanan/{order}/diterima-lama', [OrderController::class, 'confirmLegacyReceived'])
        ->name('orders.received.legacy');

    Route::get('/komplain-saya', [ComplaintController::class, 'customerIndex'])
        ->name('complaints.index');

    Route::get('/komplain/buat/{item}', [ComplaintController::class, 'create'])
        ->name('complaints.create');

    Route::post('/komplain/buat/{item}', [ComplaintController::class, 'store'])
        ->name('complaints.store');

    Route::post('/komplain/{complaint}/respons', [ComplaintController::class, 'customerReply'])
        ->name('complaints.customer.reply');

});


// PENJUAL

Route::middleware(['auth', 'role:penjual'])
    ->prefix('penjual')
    ->name('seller.')
    ->group(function () {

        Route::get('/', [SellerController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/produk', [SellerController::class, 'products'])
            ->name('products');

        Route::get('/produk/tambah', [SellerController::class, 'productCreate'])
            ->name('product.create');

        Route::post('/produk', [SellerController::class, 'productStore'])
            ->name('product.store');

        Route::get('/produk/{product}/edit', [SellerController::class, 'productEdit'])
            ->name('product.edit');

        Route::put('/produk/{product}', [SellerController::class, 'productUpdate'])
            ->name('product.update');

        Route::post('/produk/{product}/arsip', [SellerController::class, 'archive'])
            ->name('product.archive');

        Route::delete('/produk/{product}', [SellerController::class, 'productDestroy'])
            ->name('product.destroy');

        Route::get('/pesanan', [SellerController::class, 'orders'])
            ->name('orders');

        Route::get('/pesanan/{sellerOrder}', [SellerController::class, 'orderDetail'])
            ->name('orders.show');

        Route::post('/pesanan/{sellerOrder}/proses', [SellerController::class, 'progress'])
            ->name('orders.progress');

        Route::get('/laporan', [SellerController::class, 'report'])
            ->name('report');

        Route::get('/laporan/ekspor/pdf', [SellerController::class, 'reportPdf'])
            ->name('report.pdf');

        Route::get('/laporan/ekspor/excel', [SellerController::class, 'reportExcel'])
            ->name('report.excel');

        Route::get('/komplain', [ComplaintController::class, 'sellerIndex'])
            ->name('complaints');

        Route::post('/komplain/{complaint}/tawar', [ComplaintController::class, 'offer'])
            ->name('complaints.offer');

    });


// ADMIN

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/', [AdminController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/pasar', [AdminController::class, 'markets'])
            ->name('markets');

        Route::post('/pasar', [AdminController::class, 'storeMarket'])
            ->name('markets.store');

        Route::post('/pasar/{market}/status', [AdminController::class, 'toggleMarket'])
            ->name('markets.toggle');

        Route::get('/pedagang', [AdminController::class, 'sellers'])
            ->name('sellers');

        Route::post('/pedagang', [AdminController::class, 'inviteSeller'])
            ->name('sellers.invite');

        Route::post('/pedagang/{seller}/undang-ulang', [AdminController::class, 'resendSellerInvitation'])
            ->name('sellers.resend');

        Route::post('/lapak/{shop}/status', [AdminController::class, 'toggleShop'])
            ->name('shops.toggle');


        // KELOLA KURIR

        Route::get('/kurir', [AdminCourierController::class, 'index'])
            ->name('couriers');

        Route::post('/kurir', [AdminCourierController::class, 'store'])
            ->name('couriers.store');

        Route::post('/kurir/{courier}/undang-ulang', [AdminCourierController::class, 'resendCourierInvitation'])
            ->name('couriers.resend');

        // Aktifkan dan nonaktifkan akun kurir.

        Route::post('/kurir/{courier}/status', [AdminCourierController::class, 'toggleCourier'])
            ->name('couriers.toggle');


        // TRANSAKSI DAN KOMPLAIN

        Route::get('/transaksi', [AdminController::class, 'orders'])
            ->name('orders');

        Route::get('/komplain', [ComplaintController::class, 'adminIndex'])
            ->name('complaints');

        Route::post('/komplain/{complaint}/putusan', [ComplaintController::class, 'decide'])
            ->name('complaints.decide');

    });


// DETAIL KOMPLAIN

Route::get('/komplain/{complaint}', [ComplaintController::class, 'show'])
    ->middleware('auth')
    ->name('complaints.show');


// AKTIVASI KURIR

Route::get('/aktivasi-kurir/{token}', [CourierActivationController::class, 'form'])
    ->name('courier.activation.form');

Route::post('/aktivasi-kurir/{token}', [CourierActivationController::class, 'activate'])
    ->name('courier.activation.submit');


// DASHBOARD KURIR

Route::middleware(['auth', 'role:kurir'])
    ->prefix('kurir')
    ->name('courier.')
    ->group(function () {

        Route::get('/', [CourierController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/riwayat', [CourierController::class, 'history'])
            ->name('history');

        Route::get('/penghasilan', [CourierController::class, 'earnings'])
            ->name('earnings');

        Route::post('/status', [CourierController::class, 'availability'])
            ->name('availability');

        Route::get('/tugas/{shipment}', [CourierController::class, 'show'])
            ->name('show');

        Route::post('/tugas/{shipment}/ambil/{sellerOrder}', [CourierController::class, 'pickup'])
            ->name('pickup');

        Route::post('/tugas/{shipment}/kirim', [CourierController::class, 'startShipping'])
            ->name('start');

        Route::post('/tugas/{shipment}/selesai', [CourierController::class, 'finish'])
            ->middleware('throttle:5,1')
            ->name('finish');

    });