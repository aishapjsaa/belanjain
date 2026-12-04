@extends('layouts.app')
@section('title','Beranda & Pilih Pasar')
@section('content')
<section class="hero" aria-label="Selamat datang di Belanjain">
    <div class="hero-text">
        <div class="kicker">✳ &nbsp; BELANJAIN — PASAR DI DEKATMU</div>
        <h1>Segar dari<br><em>pasar,</em><br>untuk rumah.</h1>
        <p class="lead">Sayur, buah, bumbu dan kebutuhan dapur dari lapak pedagang pasar tradisional. Belanja dari beberapa lapak dengan satu pesanan.</p>
        <a href="#pilih-pasar" class="btn">Jelajahi pasar terdekat &nbsp; ↗</a>
    </div>
    <div class="hero-photo"><div class="photo-label"><small>FRESH FROM THE MARKET</small>Belanja harian, <br>rasa yang istimewa.</div></div>
</section>
<section class="bj-promise" aria-label="Keunggulan Belanjain">
    <article><span class="bj-promise-icon">✳</span><div><strong>Dari pasar tradisional</strong><span>Produk dari pedagang pasar lokal</span></div></article>
    <article><span class="bj-promise-icon">♧</span><div><strong>Banyak lapak, satu pesanan</strong><span>Satu pasar dan satu ongkos kirim</span></div></article>
    <article><span class="bj-promise-icon">⌁</span><div><strong>Pantau setiap proses</strong><span>Dari persiapan sampai barang diterima</span></div></article>
</section>
<section class="bj-category" aria-label="Pilihan bahan pangan">
    <div class="bj-category-top"><div><div class="kicker">KURASI PASAR TRADISIONAL</div><h2>Yang segar untuk hari ini.</h2></div><p>Kategori bahan pangan pilihan dari berbagai pedagang.</p></div>
    <div class="bj-category-grid">
        <a class="bj-category-card" href="#pilih-pasar"><img src="{{ asset('images/sayur-prototype.jpg') }}" alt="Sayuran segar dari pasar"><span class="bj-category-label"><small>SEGAR SETIAP HARI</small>Sayur-mayur ↗</span></a>
        <a class="bj-category-card" href="#pilih-pasar"><img src="{{ asset('images/bumbu-prototype.jpg') }}" alt="Bumbu dapur segar"><span class="bj-category-label"><small>HARUM & PILIHAN</small>Bumbu dapur ↗</span></a>
        <a class="bj-category-card" href="#pilih-pasar"><img src="{{ asset('images/buah-prototype.jpg') }}" alt="Buah segar dari pasar"><span class="bj-category-label"><small>MANIS DARI PASAR</small>Buah-buahan ↗</span></a>
        <a class="bj-category-card" href="#pilih-pasar"><img src="{{ asset('images/ikan-prototype.jpg') }}" alt="Ikan segar dari pasar"><span class="bj-category-label"><small>PROTEIN HARIAN</small>Ikan & lauk ↗</span></a>
    </div>
</section>
<section id="pilih-pasar" class="section">
    <div class="page-head"><div><div class="kicker">LANGKAH PERTAMA / PILIH PASAR</div><h2>Temukan pasar di sekitarmu.</h2><p class="lead">Pilih satu pasar terlebih dahulu. Setelah itu kamu bisa melihat seluruh produk dari lapak yang aktif di pasar tersebut.</p></div></div>
    <div class="bj-filterbar"><button type="button" class="btn" id="nearby">⌖ &nbsp; Cari Pasar Terdekat</button><label for="area" class="small">Atau pilih area</label><select id="area"><option value="">Semua area</option>@foreach($markets->pluck('area')->unique() as $area)<option value="{{ $area }}">{{ $area }}</option>@endforeach</select><span id="gps-status" class="small muted" role="status"></span></div>
    <div class="grid" id="market-grid">
    @forelse($markets as $market)
        <article class="card marketcard" data-area="{{ $market->area }}" data-lat="{{ $market->latitude }}" data-lng="{{ $market->longitude }}">
            <img class="market-photo" src="{{ asset('images/'.($loop->index%2===0?'pasar-hero-prototype.jpg':'sayur-prototype.jpg')) }}" alt="Suasana pasar tradisional">
            <div class="market-info"><div class="kicker">📍 &nbsp; {{ strtoupper($market->area ?: 'PASAR LOKAL') }}</div><h3>{{ $market->name }}</h3><p class="muted small">{{ $market->address }}</p><p class="small muted distance"></p><a class="btn" href="{{ route('markets.catalog',$market) }}">Masuk ke Pasar &nbsp; ↗</a></div>
        </article>
    @empty
        <div class="card empty">Belum ada pasar aktif. Coba lagi setelah Admin menambahkan pasar.</div>
    @endforelse
    </div>
</section>
<script>
const grid=document.getElementById('market-grid'),cards=[...grid.children];
document.getElementById('area').addEventListener('change',e=>{
  const chosen=e.target.value.toLowerCase(); cards.forEach(card=>{card.style.display=(!chosen||card.dataset.area.toLowerCase()===chosen)?'':'none';});
});
function distanceKm(a,b,c,d){const r=Math.PI/180,dl=(d-b)*r,da=(c-a)*r,k=Math.sin(da/2)**2+Math.cos(a*r)*Math.cos(c*r)*Math.sin(dl/2)**2;return 6371*2*Math.asin(Math.sqrt(k));}
document.getElementById('nearby').addEventListener('click',()=>{
 const status=document.getElementById('gps-status');
 if(!navigator.geolocation){status.textContent='GPS tidak didukung. Pilih area manual.';return;}
 status.textContent='Meminta izin lokasi...';
 navigator.geolocation.getCurrentPosition(pos=>{
   cards.forEach(card=>{
    const lat=Number(card.dataset.lat),lng=Number(card.dataset.lng);
    const d=card.dataset.lat!==''&&card.dataset.lng!==''?distanceKm(pos.coords.latitude,pos.coords.longitude,lat,lng):Infinity;
    card.dataset.distance=String(d);card.querySelector('.distance').textContent=Number.isFinite(d)?`Perkiraan ${d.toFixed(1)} km dari lokasi kamu`:'Koordinat pasar belum tersedia';
   });
   cards.sort((a,b)=>Number(a.dataset.distance)-Number(b.dataset.distance));cards.forEach(card=>grid.appendChild(card));
   document.getElementById('area').value='';cards.forEach(card=>card.style.display='');status.textContent='Pasar diurutkan dari terdekat.';
 },()=>{status.textContent='Lokasi belum diizinkan. Gunakan pilihan area manual.';},{enableHighAccuracy:false,timeout:8000});
});
</script>
@endsection
