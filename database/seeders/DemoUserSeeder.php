<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        // Seeder hanya boleh digunakan secara lokal
        if (!app()->environment('local')) {
            throw new \RuntimeException('Seeder khusus pengujian lokal.');
        }

        $accounts = [
            [
                'name' => 'Admin RuangKas',
                'email' => 'admin@ruangkas.test',
                'role' => 'admin',
            ],
            [
                'name' => 'Owner RuangKas',
                'email' => 'owner@ruangkas.test',
                'role' => 'owner',
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrNew([
                'email' => $account['email'],
            ]);

            if (!$user->exists) {
                $user->name = $account['name'];
                $user->password = Hash::make('RuangKas123!');
                $user->role = $account['role'];
                $user->save();
            }
        }
    }
}