<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            [
                'name'      => 'Dhaka Central Branch',
                'city'      => 'Dhaka',
                'address'   => 'House 12, Road 5, Banani, Dhaka-1213',
                'phone'     => '02-9852341',
                'email'     => 'dhaka@swiftship.com.bd',
                'is_active' => true,
            ],
            [
                'name'      => 'Chittagong Port Branch',
                'city'      => 'Chittagong',
                'address'   => '45 Agrabad Commercial Area, Chittagong-4100',
                'phone'     => '031-715234',
                'email'     => 'chittagong@swiftship.com.bd',
                'is_active' => true,
            ],
            [
                'name'      => 'Sylhet Branch',
                'city'      => 'Sylhet',
                'address'   => 'Zindabazar, Sylhet-3100',
                'phone'     => '0821-712345',
                'email'     => 'sylhet@swiftship.com.bd',
                'is_active' => true,
            ],
            [
                'name'      => 'Rajshahi Branch',
                'city'      => 'Rajshahi',
                'address'   => 'Saheb Bazar, Rajshahi-6000',
                'phone'     => '0721-772345',
                'email'     => 'rajshahi@swiftship.com.bd',
                'is_active' => true,
            ],
            [
                'name'      => 'Khulna Branch',
                'city'      => 'Khulna',
                'address'   => 'KDA Avenue, Khulna-9000',
                'phone'     => '041-724567',
                'email'     => 'khulna@swiftship.com.bd',
                'is_active' => true,
            ],
        ];

        foreach ($branches as $branch) {
            Branch::create($branch);
        }
    }
}
