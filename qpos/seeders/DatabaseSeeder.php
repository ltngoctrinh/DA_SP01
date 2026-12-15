<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->call([StartUpSeeder::class, VietnamStoreSeeder::class]);
        });
        $this->call(SampleProductImageSeeder::class);
    }
}
