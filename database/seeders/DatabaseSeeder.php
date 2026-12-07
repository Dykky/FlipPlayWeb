<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Buat akun Creator melalui CreatorSeeder
        $this->call(CreatorSeeder::class);

        // 2. Buat akun User biasa (role default: 'user')
        $alice = User::create([
            'name' => 'Alice',
            'email' => 'alice@flipplay.id',
            'password' => Hash::make('password123'),
        ]);

        $bob = User::create([
            'name' => 'Bob',
            'email' => 'bob@flipplay.id',
            'password' => Hash::make('password123'),
        ]);

        // 3. Buat Media FlipPlay (Anime, Manga, Movie)
        $m1 = Media::create([
            'title' => 'Langit Biru',
            'type' => 'Anime',
            'genre' => 'Aksi',
            'rating' => 9.2,
            'release_year' => 2026,
            'description' => 'Petualangan fantasi epik di atas awan kerajaan langit.',
            'is_available' => true,
        ]);

        $m2 = Media::create([
            'title' => 'Robot Kecil Rani',
            'type' => 'Anime',
            'genre' => 'Komedi',
            'rating' => 8.5,
            'release_year' => 2025,
            'description' => 'Kisah persahabatan anak perempuan dengan robot penemu serba bisa.',
            'is_available' => true,
        ]);

        $m3 = Media::create([
            'title' => 'Pedang Senja',
            'type' => 'Anime',
            'genre' => 'Fantasi',
            'rating' => 8.9,
            'release_year' => 2026,
            'description' => 'Pertarungan kesatria bayangan demi melindungi kota pusaka.',
            'is_available' => false,
        ]);

        $m4 = Media::create([
            'title' => 'Sang Penjaga',
            'type' => 'Manga',
            'genre' => 'Fantasi',
            'rating' => 9.0,
            'release_year' => 2024,
            'description' => 'Manga petualangan magis karya Raka Pratama.',
            'is_available' => true,
        ]);

        $m5 = Media::create([
            'title' => 'Dapur Kecil Nara',
            'type' => 'Manga',
            'genre' => 'Slice of Life',
            'rating' => 8.7,
            'release_year' => 2025,
            'description' => 'Kisah memasak yang hangat dan inspiratif di kota kecil.',
            'is_available' => true,
        ]);

        $m6 = Media::create([
            'title' => 'Inception',
            'type' => 'Movie',
            'genre' => 'Sci-Fi',
            'rating' => 8.8,
            'release_year' => 2010,
            'description' => 'Pencuri ulung menyusup ke alam bawah sadar targetnya.',
            'is_available' => true,
        ]);

        // 4. Pasangkan Koleksi Awal (Relasi Many-to-Many via pivot media_user)
        $alice->media()->attach([$m1->id, $m5->id]);
        $bob->media()->attach([$m1->id, $m6->id]);
    }
}
