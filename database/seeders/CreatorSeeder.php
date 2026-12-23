<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CreatorSeeder extends Seeder
{

    public function run(): void
    {
        $creator = User::firstOrNew(['email' => 'creator@flipplay.id']);
        $creator->name = 'Creator FlipPlay';
        $creator->password = Hash::make('password123');
        $creator->role = 'creator';
        $creator->save();
    }
}
