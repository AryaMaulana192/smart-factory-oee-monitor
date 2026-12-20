<?php

namespace Database\Seeders;

use App\Models\Machine;
use Illuminate\Database\Seeder;

class MachineSeeder extends Seeder
{
    public function run(): void
    {
        $mesin = [
            ['code' => 'MC-01', 'name' => 'CNC Milling', 'target_per_minute' => 12],
            ['code' => 'IM-02', 'name' => 'Injection Molding', 'target_per_minute' => 20],
            ['code' => 'PK-03', 'name' => 'Packaging Line', 'target_per_minute' => 30],
        ];

        foreach ($mesin as $data) {
            Machine::updateOrCreate(
                ['code' => $data['code']],
                $data + ['status' => 'IDLE']
            );
        }
    }
}
