<?php

namespace Database\Seeders;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Two demo users so the "cannot touch another user's miner" rule can be tried by hand. Password: "password". */
    public function run(): void
    {
        $alice = User::factory()->create(['name' => 'Alice', 'email' => 'alice@example.com']);
        $bob = User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com']);

        Miner::factory()->for($alice)->create(['name' => 'Alice S19 #1', 'ip_address' => '192.168.10.11']);
        Miner::factory()->for($alice)->create(['name' => 'Alice S19 #2', 'ip_address' => '192.168.10.12']);
        Miner::factory()->for($bob)->create(['name' => 'Bob M30 #1', 'ip_address' => '10.0.0.21']);
    }
}
