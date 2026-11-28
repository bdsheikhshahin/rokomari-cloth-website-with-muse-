<?php

namespace Database\Seeders;

use App\Models\CourierAccount;
use Illuminate\Database\Seeder;

class CourierAccountSeeder extends Seeder
{
    public function run(): void
    {
        // Test account only — keys intentionally empty, disabled (status 0).
        CourierAccount::updateOrCreate(
            ['name' => 'Steadfast Test'],
            [
                'provider' => 'steadfast',
                'api_key' => '',
                'secret_key' => '',
                'base_url' => 'https://portal.steadfast.com.bd/api/v1',
                'status' => 0,
            ]
        );
    }
}
