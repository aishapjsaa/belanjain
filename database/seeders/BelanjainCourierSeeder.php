<?php

namespace Database\Seeders;

use App\Models\CourierProfile;
use App\Models\Market;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun DEMO untuk pengujian lokal. Jalankan satu kali di development.
 */
class BelanjainCourierSeeder extends Seeder
{
    public function run(): void
    {
        $market=Market::where('name','Pasar Segar Pamulang')->firstOrFail();
        foreach ([
            ['Kurir Andi','kurir1@belanjain.test'],
            ['Kurir Dimas','kurir2@belanjain.test'],
        ] as [$name,$email]) {
            $courier=User::firstOrCreate(['email'=>$email],[
                'name'=>$name,'role'=>'kurir','status'=>'active',
                'password'=>Hash::make('Demo12345!'),
            ]);
            CourierProfile::firstOrCreate(['user_id'=>$courier->id],[
                'market_id'=>$market->id,'is_available'=>true,
            ]);
        }
    }
}