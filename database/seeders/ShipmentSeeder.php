<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Hub;
use App\Models\Shipment;
use App\Models\ShipmentLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ShipmentSeeder extends Seeder
{
    public function run(): void
    {
        $customers = User::whereIn('role', ['customer', 'merchant'])->get();
        $riders    = User::where('role', 'rider')->get();
        $branches  = Branch::all();
        $hubs      = Hub::all();
        $admin     = User::where('role', 'admin')->first();

        $senderNames = [
            'Rina Parvin', 'Arif Hossain', 'Sabina Yasmin', 'Mizanur Rahman',
            'Sultana Razia', 'Mamun Rashid', 'Nusrat Jahan', 'Kawsar Ahmed',
            'Rubel Hossain', 'Sharmin Akter',
        ];

        $recipientNames = [
            'Hasibul Hasan', 'Parveen Sultana', 'Atikur Rahman', 'Dilruba Akter',
            'Shahinur Islam', 'Rokeya Begum', 'Kamruzzaman', 'Lipi Akter',
            'Zahirul Islam', 'Mousumi Khatun', 'Rafiqul Islam', 'Jahanara Begum',
        ];

        $addresses = [
            'Dhaka'      => ['House 12, Road 5, Banani', 'Flat 3B, Green Road, Farmgate', '54 Mirpur Road, Pallabi', '18/A Jigatola, Dhanmondi', 'Block C, Bashundhara R/A'],
            'Chittagong' => ['42 Agrabad, Chittagong', '15 CDA Avenue, Nasirabad', '7 Dampara, Chittagong', '89 Pahartali, Chittagong'],
            'Sylhet'     => ['12 Zindabazar, Sylhet', '5 Ambarkhana, Sylhet', '23 Bondor Bazar, Sylhet'],
            'Khulna'     => ['8 KDA Avenue, Khulna', '34 Boyra, Khulna', '12 Sonadanga, Khulna'],
            'Rajshahi'   => ['45 Saheb Bazar, Rajshahi', '23 Boalia, Rajshahi', '67 Uposhahar, Rajshahi'],
            'Barisal'    => ['12 Sadar Road, Barisal', '5 Band Road, Barisal'],
            'Comilla'    => ['34 Kandirpar, Comilla', '12 Tomsom Bridge, Comilla'],
        ];

        $statuses = ['pending', 'pending', 'assigned', 'out_for_delivery', 'out_for_delivery', 'delivered', 'delivered', 'delivered', 'cancelled'];
        $types    = ['document', 'parcel', 'parcel', 'parcel', 'box'];
        $modes    = ['standard', 'standard', 'standard', 'express', 'overnight'];
        $payments = ['prepaid', 'prepaid', 'cod'];
        $cities   = array_keys($addresses);

        for ($i = 0; $i < 60; $i++) {
            $customer    = $customers->random();
            $rider       = $riders->random();
            $branch      = $branches->random();
            $hub         = $hubs->where('branch_id', $branch->id)->first() ?? $hubs->first();
            $status      = $statuses[array_rand($statuses)];
            $type        = $types[array_rand($types)];
            $mode        = $modes[array_rand($modes)];
            $payment     = $payments[array_rand($payments)];
            $weight      = round(mt_rand(5, 80) / 10, 1); // 0.5 to 8.0 kg
            $originCity  = $branch->city;
            $destCity    = $cities[array_rand($cities)];
            $codAmount   = $payment === 'cod' ? mt_rand(200, 5000) : 0;

            $baseRates   = ['standard' => 60, 'express' => 108, 'overnight' => 210];
            $base        = $baseRates[$mode];
            $weightCharge = $weight > 1.0 ? ceil($weight - 1.0) * 20 : 0;
            $charge      = $base + $weightCharge;

            $originAddrs = $addresses[$originCity] ?? $addresses['Dhaka'];
            $destAddrs   = $addresses[$destCity]   ?? $addresses['Dhaka'];

            $senderName    = $senderNames[array_rand($senderNames)];
            $recipientName = $recipientNames[array_rand($recipientNames)];

            $createdAt = now()->subDays(mt_rand(1, 45))->subHours(mt_rand(0, 23));

            $shipment = Shipment::create([
                'tracking_number'   => 'SW-' . now()->year . '-' . strtoupper(Str::random(4)) . mt_rand(100, 999),
                'sender_name'       => $senderName,
                'sender_phone'      => '017' . str_pad((string)mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
                'sender_address'    => $originAddrs[array_rand($originAddrs)],
                'sender_email'      => strtolower(str_replace(' ', '.', $senderName)) . '@gmail.com',
                'recipient_name'    => $recipientName,
                'recipient_phone'   => '018' . str_pad((string)mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
                'recipient_address' => $destAddrs[array_rand($destAddrs)],
                'recipient_city'    => $destCity,
                'recipient_postal_code' => (string)mt_rand(1000, 9000),
                'weight'            => $weight,
                'type'              => $type,
                'delivery_mode'     => $mode,
                'payment_method'    => $payment,
                'cod_amount'        => $codAmount,
                'shipping_charge'   => $charge,
                'status'            => $status,
                'notes'             => $i % 5 === 0 ? 'Handle with care. Fragile items inside.' : null,
                'rider_id'          => in_array($status, ['assigned', 'out_for_delivery', 'delivered']) ? $rider->id : null,
                'created_by'        => $customer->id,
                'origin_branch_id'  => $branch->id,
                'current_hub_id'    => $hub->id,
                'otp_code'          => $status === 'out_for_delivery' ? str_pad((string)mt_rand(100000, 999999), 6, '0', STR_PAD_LEFT) : null,
                'otp_verified_at'   => $status === 'delivered' ? $createdAt->addHours(mt_rand(4, 24)) : null,
                'picked_up_at'      => in_array($status, ['out_for_delivery', 'delivered']) ? $createdAt->addHours(2) : null,
                'delivered_at'      => $status === 'delivered' ? $createdAt->addHours(mt_rand(6, 30)) : null,
                'created_at'        => $createdAt,
                'updated_at'        => $createdAt,
            ]);

            // Create logs for each shipment
            $logUser = $admin;
            ShipmentLog::create([
                'shipment_id' => $shipment->id,
                'status'      => 'pending',
                'location'    => $originCity,
                'notes'       => 'Shipment booked at ' . $branch->name . '.',
                'user_id'     => $customer->id,
                'created_at'  => $createdAt,
                'updated_at'  => $createdAt,
            ]);

            if (in_array($status, ['assigned', 'out_for_delivery', 'delivered', 'cancelled'])) {
                ShipmentLog::create([
                    'shipment_id' => $shipment->id,
                    'status'      => 'assigned',
                    'location'    => $hub->name,
                    'notes'       => "Assigned to rider {$rider->name} for delivery.",
                    'user_id'     => $logUser?->id,
                    'created_at'  => $createdAt->copy()->addHour(),
                    'updated_at'  => $createdAt->copy()->addHour(),
                ]);
            }

            if (in_array($status, ['out_for_delivery', 'delivered'])) {
                ShipmentLog::create([
                    'shipment_id' => $shipment->id,
                    'status'      => 'out_for_delivery',
                    'location'    => $destCity,
                    'notes'       => "Picked up by rider {$rider->name}. Out for delivery.",
                    'user_id'     => $rider->id,
                    'created_at'  => $createdAt->copy()->addHours(2),
                    'updated_at'  => $createdAt->copy()->addHours(2),
                ]);
            }

            if ($status === 'delivered') {
                ShipmentLog::create([
                    'shipment_id' => $shipment->id,
                    'status'      => 'delivered',
                    'location'    => $shipment->recipient_address,
                    'notes'       => "Delivered successfully to {$recipientName}. OTP confirmed.",
                    'user_id'     => $rider->id,
                    'created_at'  => $createdAt->copy()->addHours(mt_rand(6, 28)),
                    'updated_at'  => $createdAt->copy()->addHours(mt_rand(6, 28)),
                ]);
            }

            if ($status === 'cancelled') {
                ShipmentLog::create([
                    'shipment_id' => $shipment->id,
                    'status'      => 'cancelled',
                    'location'    => $originCity,
                    'notes'       => 'Shipment cancelled by customer request.',
                    'user_id'     => $customer->id,
                    'created_at'  => $createdAt->copy()->addHours(1),
                    'updated_at'  => $createdAt->copy()->addHours(1),
                ]);
            }
        }
    }
}
