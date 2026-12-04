<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title','Belanjain') — Belanjain</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/belanjain.css') }}?v=20261203-KURIR-KATEGORI-EXCEL-3">

    <script defer src="{{ asset('js/belanjain.js') }}?v=20261203-KURIR-KATEGORI-EXCEL-3"></script>
</head>

<body data-belanjain-theme="PROTOTYPE-FINAL-4" class="customer-mode">

    <div class="market-ticker">
        Dari pasar tradisional, untuk rumah yang lebih segar
    </div>

    <header class="navbar">
        <a class="brand" href="{{ route('markets.index') }}">
            belanjain
        </a>
    </header>

    <main class="wrap">

        @if(session('success'))
            <div class="alert flash-message"
                 role="status"
                 aria-live="polite">

                <span>{{ session('success') }}</span>

                <button type="button"
                        class="flash-close"
                        data-dismiss-flash
                        aria-label="Tutup">
                    ×
                </button>

            </div>
        @endif

        @if($errors->any())
            <div class="alert error" role="alert">

                <strong>Periksa kembali:</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>
        @endif

        @yield('content')

    </main>

    <footer class="footer">
        <span>
            © Belanjain — Belanja bahan pasar tradisional dengan lebih mudah.
        </span>

        <span>
            Pembayaran QRIS/VA masih pengujian, belum menerima uang sungguhan.
        </span>
    </footer>

</body>
</html>