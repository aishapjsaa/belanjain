# Pemetaan Use Case final → Activity / Sequence → Moduler Laravel

| Use Case final | Activity / Sequence | Implementasi Laravel | Controller |
|---|---|---|---|
| Registrasi Akun Pelanggan | 01 | Form registrasi publik (hanya pelanggan) | AuthController |
| Login & Logout | 02 | Autentikasi tiga peran dan sesi | AuthController |
| Kelola Pasar, Lapak & Aktivasi Penjual | 09,15,16 | Pasar, daftar pedagang, undangan aktivasi, lapak | AdminController, AuthController |
| Pilih Pasar Terdekat & Telusuri Produk | 03 | Area/GPS opsional, katalog produk satu pasar | MarketController |
| Kelola Keranjang | 04 | Cart / CartItem satu pasar | CartController |
| Checkout & Pembayaran | 05 | Order multi-lapak, pembayaran COD/QRIS/VA simulasi | CheckoutController |
| Lihat, Lacak & Batalkan Pesanan | 06 | Riwayat, status dan pembatalan awal | OrderController |
| Kelola Produk & Stok | 10 | Foto, harga, stok, arsip produk | SellerController |
| Proses Pesanan & Pengiriman | 11,12 | Penjual per lapak, pengiriman langsung tanpa Admin | SellerController |
| Kelola Komplain & Refund | 07,08,13,18 | Permintaan pelanggan, tawaran penjual, respons, putusan Admin | ComplaintController |
| Kelola Monitoring Transaksi & Laporan Penjualan | 14,17 | Monitoring Admin dan laporan per lapak mingguan/bulanan | AdminController, SellerController |

Gambar ERD/LRS laporan memuat **10 tabel inti**. Source Laravel menambahkan **4 tabel pendukung**: `seller_invitations`, `carts`, `cart_items`, `seller_orders`. Dokumentasikan tambahan ini pada revisi rancangan database dan BAB IV, dan pastikan dapat dijelaskan saat bimbingan.

Model hubungan penting:

- Market 1:N Shop, Shop 1:N Product, User (seller) 1:N Shop
- User (pelanggan) 1:1 Cart, Cart 1:N CartItem
- Order 1:N SellerOrder, SellerOrder 1:N OrderItem (satu order lintas lapak, satu pasar)
- Order 1:1 Payment, Order 1:1 Shipment
- OrderItem 1:0..1 Complaint, Complaint 1:0..1 Refund
- SellerInvitation terkait User penjual; Admin tidak mengetahui password baru
