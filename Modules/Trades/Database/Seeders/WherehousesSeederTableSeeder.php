<?php

namespace Modules\Trades\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;

class WarehousesSeederTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Model::unguard();

        DB::table('warehouses')->insert([
            'name' => 'default',
            'address' => 'default',
        ]);
        // $this->call("OthersTableSeeder");
    }
}
