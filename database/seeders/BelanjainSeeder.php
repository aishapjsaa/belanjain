<?php

namespace Database\Seeders;

use App\Models\Market;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BelanjainSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['Admin Belanjain','admin@belanjain.test','admin'],
            ['Nadia Putri','pelanggan@belanjain.test','pelanggan'],
            ['Pak Budi','penjual1@belanjain.test','penjual'],
            ['Bu Sari','penjual2@belanjain.test','penjual'],
        ] as [$name,$email,$role]) {
            User::updateOrCreate(['email'=>$email],[
                'name'=>$name,'role'=>$role,'status'=>'active','password'=>Hash::make('Demo12345!'),
            ]);
        }
        $markets=[
            ['name'=>'Pasar Segar Pamulang','address'=>'Pamulang, Tangerang Selatan','area'=>'Pamulang','latitude'=>-6.342,'longitude'=>106.731],
            ['name'=>'Pasar Depok','address'=>'Depok, Jawa Barat','area'=>'Depok','latitude'=>-6.396,'longitude'=>106.822],
            ['name'=>'Pasar Ciputat','address'=>'Ciputat, Tangerang Selatan','area'=>'Ciputat','latitude'=>-6.308,'longitude'=>106.750],
        ];
        foreach($markets as $m) Market::updateOrCreate(['name'=>$m['name']],$m);
        $pamulang=Market::where('name','Pasar Segar Pamulang')->firstOrFail();
        $budi=User::where('email','penjual1@belanjain.test')->firstOrFail();
        $sari=User::where('email','penjual2@belanjain.test')->firstOrFail();
        $shop1=Shop::updateOrCreate(['name'=>'Lapak Pak Budi'],['market_id'=>$pamulang->id,'seller_id'=>$budi->id,'category'=>'Sayuran & Bumbu','is_active'=>true]);
        $shop2=Shop::updateOrCreate(['name'=>'Lapak Bu Sari'],['market_id'=>$pamulang->id,'seller_id'=>$sari->id,'category'=>'Buah & Protein','is_active'=>true]);
        $items=[
            [$shop1,'Bayam Hijau Segar','Sayuran','ikat',6000,24],
            [$shop1,'Wortel Lokal','Sayuran','kg',14000,18],
            [$shop1,'Cabai Merah Keriting','Bumbu','250 g',12500,9],
            [$shop1,'Tomat Merah','Sayuran','kg',12000,15],
            [$shop1,'Kangkung Segar','Sayuran','ikat',5000,28],
            [$shop2,'Jeruk Manis','Buah','kg',22000,20],
            [$shop2,'Pisang Cavendish','Buah','sisir',24000,11],
            [$shop2,'Telur Ayam Negeri','Protein','10 butir',29000,16],
            [$shop2,'Daging Ayam Segar','Protein','kg',42000,7],
        ];
        foreach($items as [$shop,$name,$category,$unit,$price,$stock]) {
            Product::updateOrCreate(['shop_id'=>$shop->id,'name'=>$name],[
                'category'=>$category,'unit'=>$unit,'price'=>$price,'stock'=>$stock,'description'=>'Pilihan segar dari pedagang pasar tradisional.',
                'is_archived'=>false,
            ]);
        }
    }
}
