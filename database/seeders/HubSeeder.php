<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Hub;
use Illuminate\Database\Seeder;

class HubSeeder extends Seeder
{
    public function run(): void
    {
        $hubs = [
            // Dhaka hubs
            ['name' => 'Dhaka North Hub', 'city' => 'Dhaka', 'address' => 'Uttara Sector-7, Dhaka-1230', 'phone' => '01700-111001'],
            ['name' => 'Dhaka South Hub', 'city' => 'Dhaka', 'address' => 'Dhanmondi-27, Dhaka-1209', 'phone' => '01700-111002'],
            ['name' => 'Dhaka East Hub',  'city' => 'Dhaka', 'address' => 'Rampura, Dhaka-1219', 'phone' => '01700-111003'],
            // Chittagong hubs
            ['name' => 'CXB Port Hub',   'city' => 'Chittagong', 'address' => 'Patenga, Chittagong-4204', 'phone' => '01700-222001'],
            ['name' => 'Nasirabad Hub',  'city' => 'Chittagong', 'address' => 'Nasirabad, Chittagong-4210', 'phone' => '01700-222002'],
            // Sylhet hub
            ['name' => 'Sylhet City Hub', 'city' => 'Sylhet', 'address' => 'Ambarkhana, Sylhet-3100', 'phone' => '01700-333001'],
            // Rajshahi hub
            ['name' => 'Rajshahi Central Hub', 'city' => 'Rajshahi', 'address' => 'Boalia, Rajshahi-6000', 'phone' => '01700-444001'],
            // Khulna hub
            ['name' => 'Khulna Central Hub', 'city' => 'Khulna', 'address' => 'Sonadanga, Khulna-9000', 'phone' => '01700-555001'],
        ];

        foreach ($hubs as $hub) {
            $city = $hub['city'];
            unset($hub['city']);
            $branch = Branch::where('city', $city)->first();
            if ($branch) {
                Hub::create([...$hub, 'branch_id' => $branch->id, 'is_active' => true]);
            }
        }
    }
}
