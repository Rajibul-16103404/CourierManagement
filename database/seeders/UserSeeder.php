<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Hub;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $dhaka     = Branch::where('city', 'Dhaka')->first();
        $ctg       = Branch::where('city', 'Chittagong')->first();
        $sylhet    = Branch::where('city', 'Sylhet')->first();
        $rajshahi  = Branch::where('city', 'Rajshahi')->first();
        $khulna    = Branch::where('city', 'Khulna')->first();

        $dhakaHub1  = Hub::where('name', 'Dhaka North Hub')->first();
        $dhakaHub2  = Hub::where('name', 'Dhaka South Hub')->first();
        $dhakaHub3  = Hub::where('name', 'Dhaka East Hub')->first();
        $ctgHub1    = Hub::where('name', 'CXB Port Hub')->first();
        $ctgHub2    = Hub::where('name', 'Nasirabad Hub')->first();
        $sylhetHub  = Hub::where('name', 'Sylhet City Hub')->first();

        $password = Hash::make('password');

        // ── Super Admin ──────────────────────────────────────────────────────
        User::create([
            'name'      => 'Tanvir Ahmed',
            'email'     => 'superadmin@swiftship.com',
            'password'  => $password,
            'role'      => 'super_admin',
            'phone'     => '01700-000001',
            'is_active' => true,
        ]);

        // ── Admin / Manager ──────────────────────────────────────────────────
        User::create([
            'name'      => 'Rafiqul Islam',
            'email'     => 'admin@swiftship.com',
            'password'  => $password,
            'role'      => 'admin',
            'phone'     => '01700-000002',
            'is_active' => true,
        ]);

        // ── Branch Managers ──────────────────────────────────────────────────
        User::create([
            'name'      => 'Mahmudul Hasan',
            'email'     => 'manager.dhaka@swiftship.com',
            'password'  => $password,
            'role'      => 'branch_manager',
            'phone'     => '01700-100001',
            'branch_id' => $dhaka?->id,
            'is_active' => true,
        ]);

        User::create([
            'name'      => 'Farida Akter',
            'email'     => 'manager.ctg@swiftship.com',
            'password'  => $password,
            'role'      => 'branch_manager',
            'phone'     => '01700-100002',
            'branch_id' => $ctg?->id,
            'is_active' => true,
        ]);

        User::create([
            'name'      => 'Nurul Islam',
            'email'     => 'manager.sylhet@swiftship.com',
            'password'  => $password,
            'role'      => 'branch_manager',
            'phone'     => '01700-100003',
            'branch_id' => $sylhet?->id,
            'is_active' => true,
        ]);

        // ── Hub Managers ─────────────────────────────────────────────────────
        User::create([
            'name'      => 'Kabir Hossain',
            'email'     => 'hub.dhnorth@swiftship.com',
            'password'  => $password,
            'role'      => 'hub_manager',
            'phone'     => '01700-200001',
            'branch_id' => $dhaka?->id,
            'hub_id'    => $dhakaHub1?->id,
            'is_active' => true,
        ]);

        User::create([
            'name'      => 'Shirin Sultana',
            'email'     => 'hub.dhsouth@swiftship.com',
            'password'  => $password,
            'role'      => 'hub_manager',
            'phone'     => '01700-200002',
            'branch_id' => $dhaka?->id,
            'hub_id'    => $dhakaHub2?->id,
            'is_active' => true,
        ]);

        User::create([
            'name'      => 'Alamgir Khan',
            'email'     => 'hub.ctgport@swiftship.com',
            'password'  => $password,
            'role'      => 'hub_manager',
            'phone'     => '01700-200003',
            'branch_id' => $ctg?->id,
            'hub_id'    => $ctgHub1?->id,
            'is_active' => true,
        ]);

        // ── Riders ───────────────────────────────────────────────────────────
        $riders = [
            ['name' => 'Monir Hossain',  'email' => 'rider1@swiftship.com', 'phone' => '01711-301001', 'branch_id' => $dhaka?->id,  'hub_id' => $dhakaHub1?->id],
            ['name' => 'Ruhul Amin',     'email' => 'rider2@swiftship.com', 'phone' => '01711-301002', 'branch_id' => $dhaka?->id,  'hub_id' => $dhakaHub1?->id],
            ['name' => 'Saiful Islam',   'email' => 'rider3@swiftship.com', 'phone' => '01711-301003', 'branch_id' => $dhaka?->id,  'hub_id' => $dhakaHub2?->id],
            ['name' => 'Jakir Hossain',  'email' => 'rider4@swiftship.com', 'phone' => '01711-301004', 'branch_id' => $dhaka?->id,  'hub_id' => $dhakaHub2?->id],
            ['name' => 'Milon Ahmed',    'email' => 'rider5@swiftship.com', 'phone' => '01711-301005', 'branch_id' => $dhaka?->id,  'hub_id' => $dhakaHub3?->id],
            ['name' => 'Taslima Begum',  'email' => 'rider6@swiftship.com', 'phone' => '01711-301006', 'branch_id' => $ctg?->id,    'hub_id' => $ctgHub1?->id],
            ['name' => 'Kamal Uddin',    'email' => 'rider7@swiftship.com', 'phone' => '01711-301007', 'branch_id' => $ctg?->id,    'hub_id' => $ctgHub2?->id],
            ['name' => 'Sumaiya Khatun', 'email' => 'rider8@swiftship.com', 'phone' => '01711-301008', 'branch_id' => $sylhet?->id, 'hub_id' => $sylhetHub?->id],
            ['name' => 'Belal Hossain',  'email' => 'rider9@swiftship.com', 'phone' => '01711-301009', 'branch_id' => $sylhet?->id, 'hub_id' => $sylhetHub?->id],
            ['name' => 'Nasreen Akter',  'email' => 'rider10@swiftship.com','phone' => '01711-301010', 'branch_id' => $dhaka?->id,  'hub_id' => $dhakaHub1?->id],
        ];

        foreach ($riders as $rider) {
            User::create([...$rider, 'password' => $password, 'role' => 'rider', 'is_active' => true]);
        }

        // ── Customers ────────────────────────────────────────────────────────
        $customers = [
            ['name' => 'Rina Parvin',      'email' => 'customer@swiftship.com',    'phone' => '01811-401001'],
            ['name' => 'Arif Hossain',     'email' => 'arif@gmail.com',            'phone' => '01811-401002'],
            ['name' => 'Sabina Yasmin',    'email' => 'sabina@gmail.com',           'phone' => '01811-401003'],
            ['name' => 'Mizanur Rahman',   'email' => 'mizan@gmail.com',            'phone' => '01811-401004'],
            ['name' => 'Sultana Razia',    'email' => 'razia@yahoo.com',            'phone' => '01811-401005'],
            ['name' => 'Mamun Or Rashid',  'email' => 'mamun@outlook.com',          'phone' => '01811-401006'],
            ['name' => 'Nusrat Jahan',     'email' => 'nusrat@gmail.com',           'phone' => '01811-401007'],
            ['name' => 'Kawsar Ahmed',     'email' => 'kawsar@gmail.com',           'phone' => '01811-401008'],
            ['name' => 'Rubel Hossain',    'email' => 'rubel@hotmail.com',          'phone' => '01811-401009'],
            ['name' => 'Sharmin Akter',    'email' => 'sharmin@gmail.com',          'phone' => '01811-401010'],
            ['name' => 'Shakil Ahmed',     'email' => 'shakil.ahmed@gmail.com',     'phone' => '01811-401011'],
            ['name' => 'Farhana Islam',    'email' => 'farhana.islam@yahoo.com',    'phone' => '01811-401012'],
            ['name' => 'Imran Hossain',    'email' => 'imran.h@gmail.com',          'phone' => '01811-401013'],
            ['name' => 'Nasima Begum',     'email' => 'nasima.b@gmail.com',         'phone' => '01811-401014'],
            ['name' => 'Tariqul Islam',    'email' => 'tariq.islam@gmail.com',      'phone' => '01811-401015'],
        ];

        foreach ($customers as $customer) {
            User::create([
                'name'      => $customer['name'],
                'email'     => $customer['email'],
                'phone'     => $customer['phone'],
                'password'  => $password,
                'role'      => 'customer',
                'is_active' => true,
            ]);
        }
    }
}
