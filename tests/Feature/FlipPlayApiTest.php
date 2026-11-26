<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * 1. GET /api/media (Index with pagination & search)
     */
    public function test_can_list_media_with_pagination_and_search(): void
    {
        $response = $this->getJson('/api/media');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'type',
                        'genre',
                        'rating',
                        'release_year',
                        'is_available',
                    ]
                ],
                'links',
                'meta',
            ]);

        // Uji query pencarian berdasarkan judul
        $searchResponse = $this->getJson('/api/media?search=Langit');
        $searchResponse->assertStatus(200);
        $this->assertEquals('Langit Biru', $searchResponse->json('data.0.title'));
    }

    /**
     * 2. POST /api/media (Happy Path: 201 Created)
     */
    public function test_can_create_new_media_happy_path(): void
    {
        $payload = [
            'title' => 'Chainsaw Man',
            'type' => 'Anime',
            'genre' => 'Aksi / Dark Fantasy',
            'rating' => 8.6,
            'release_year' => 2022,
            'description' => 'Kisah pemuda pemburu iblis bernama Denji.',
            'is_available' => true,
        ];

        $response = $this->postJson('/api/media', $payload);
        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Chainsaw Man')
            ->assertJsonPath('data.type', 'Anime');

        $this->assertDatabaseHas('media', ['title' => 'Chainsaw Man']);
    }

    /**
     * 3. POST /api/media (Failure Path: 422 Unprocessable Entity)
     */
    public function test_create_media_validation_failure_422(): void
    {
        // Uji 1: Judul kosong
        $response = $this->postJson('/api/media', [
            'type' => 'Anime',
            'genre' => 'Aksi',
            'release_year' => 2026,
        ]);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);

        // Uji 2: Judul duplikat
        $duplicateResponse = $this->postJson('/api/media', [
            'title' => 'Langit Biru', // sudah ada dari seeder
            'type' => 'Anime',
            'genre' => 'Aksi',
            'release_year' => 2026,
        ]);
        $duplicateResponse->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    /**
     * 4. GET /api/media/{id} (Happy Path: 200 with whenLoaded users)
     */
    public function test_can_show_media_detail_with_users_eager_loaded(): void
    {
        $media = Media::where('title', 'Langit Biru')->first();

        $response = $this->getJson("/api/media/{$media->id}");
        $response->assertStatus(200)
            ->assertJsonPath('data.id', $media->id)
            ->assertJsonPath('data.title', 'Langit Biru')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'users' => [
                        '*' => ['id', 'name', 'email']
                    ]
                ]
            ]);
    }

    /**
     * 5. PATCH /api/media/{id} (Happy Path: 200 OK)
     */
    public function test_can_update_media_partially(): void
    {
        $media = Media::where('title', 'Langit Biru')->first();

        $response = $this->patchJson("/api/media/{$media->id}", [
            'rating' => 9.5,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.rating', 9.5);

        $this->assertDatabaseHas('media', [
            'id' => $media->id,
            'rating' => 9.5,
        ]);
    }

    /**
     * 6. DELETE /api/media/{id} (Happy Path: 200 OK)
     */
    public function test_can_delete_media(): void
    {
        $media = Media::create([
            'title' => 'Media Sementara',
            'type' => 'Movie',
            'genre' => 'Drama',
            'rating' => 7.0,
            'release_year' => 2020,
            'is_available' => true,
        ]);

        $response = $this->deleteJson("/api/media/{$media->id}");
        $response->assertStatus(200)
            ->assertJsonPath('message', 'Media berhasil dihapus dari FlipPlay');

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    /**
     * 7. GET /api/users/{user}/collection (Happy Path: 200 OK)
     */
    public function test_can_get_user_media_collection(): void
    {
        $user = User::where('name', 'Alice')->first();

        $response = $this->getJson("/api/users/{$user->id}/collection");
        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Alice')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'collection' => [
                        '*' => ['id', 'title', 'type', 'genre']
                    ]
                ]
            ]);
    }

    /**
     * 8. POST /api/users/{user}/collection (Happy Path: 201 Created)
     */
    public function test_can_add_media_to_user_collection_custom_action(): void
    {
        $user = User::where('name', 'Alice')->first();
        $media = Media::where('title', 'Robot Kecil Rani')->first();

        $response = $this->postJson("/api/users/{$user->id}/collection", [
            'media_id' => $media->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Media berhasil ditambahkan ke koleksi pengguna');

        $this->assertDatabaseHas('media_user', [
            'user_id' => $user->id,
            'media_id' => $media->id,
        ]);
    }

    /**
     * 9. POST /api/users/{user}/collection (Failure Path: 409 Conflict duplicate)
     */
    public function test_cannot_add_duplicate_media_to_collection_409(): void
    {
        $user = User::where('name', 'Alice')->first();
        $media = Media::where('title', 'Langit Biru')->first(); // Alice sudah punya media ini dari seeder

        $response = $this->postJson("/api/users/{$user->id}/collection", [
            'media_id' => $media->id,
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('message', 'Media sudah ada di dalam koleksi pengguna');
    }

    /**
     * 10. DELETE /api/users/{user}/collection/{media} (Happy Path: 200 OK)
     */
    public function test_can_remove_media_from_user_collection_custom_action(): void
    {
        $user = User::where('name', 'Alice')->first();
        $media = Media::where('title', 'Langit Biru')->first();

        $response = $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}");
        $response->assertStatus(200)
            ->assertJsonPath('message', 'Media berhasil dihapus dari koleksi pengguna');

        $this->assertDatabaseMissing('media_user', [
            'user_id' => $user->id,
            'media_id' => $media->id,
        ]);
    }

    /**
     * 11. DELETE /api/users/{user}/collection/{media} (Failure Path: 404 Not Found)
     */
    public function test_remove_unowned_media_returns_404(): void
    {
        $user = User::where('name', 'Alice')->first();
        $media = Media::where('title', 'Robot Kecil Rani')->first(); // Alice belum punya media ini

        $response = $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}");
        $response->assertStatus(404)
            ->assertJsonPath('message', 'Media tidak ditemukan di dalam koleksi pengguna');
    }
}
