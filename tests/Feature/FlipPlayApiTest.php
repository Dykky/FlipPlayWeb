<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function loginAs(string $email, string $password = 'password123'): string
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);

        $response->assertStatus(200);
        return $response->json('token');
    }

    public function test_register_creates_user_with_default_user_role(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Praktikan Baru',
            'email' => 'praktikan@flipplay.id',
            'password' => 'rahasia123',
            'role' => 'creator',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('user.email', 'praktikan@flipplay.id')
            ->assertJsonPath('user.role', 'user');

        $this->assertDatabaseHas('users', [
            'email' => 'praktikan@flipplay.id',
            'role' => 'user',
        ]);
    }

    public function test_jwt_login_me_and_logout_invalidates_token(): void
    {

        $this->postJson('/api/auth/login', [
            'email' => 'alice@flipplay.id',
            'password' => 'salah123',
        ])->assertStatus(401);

        $token = $this->loginAs('alice@flipplay.id');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.email', 'alice@flipplay.id');

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertStatus(200)
            ->assertJsonPath('message', 'Successfully logged out');

        auth('api')->forgetUser();
        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_public_routes_accessible_and_protected_routes_require_token(): void
    {

        $this->getJson('/api/media?search=Langit')
            ->assertStatus(200)
            ->assertJsonPath('data.0.title', 'Langit Biru');

        $media = Media::where('title', 'Langit Biru')->first();
        $this->getJson("/api/media/{$media->id}")
            ->assertStatus(200);

        $this->getJson('/api/auth/me')->assertStatus(401);
        $this->postJson('/api/creator/media', [])->assertStatus(401);
        $this->getJson('/api/users/1/collection')->assertStatus(401);
    }

    public function test_user_role_is_forbidden_from_creator_studio(): void
    {
        $userToken = $this->loginAs('alice@flipplay.id');

        $this->withToken($userToken)
            ->getJson('/api/creator/media')
            ->assertStatus(403);

        $this->withToken($userToken)
            ->postJson('/api/creator/media', [
                'title' => 'Akses Ilegal',
                'type' => 'Anime',
                'genre' => 'Aksi',
                'release_year' => 2026,
            ])
            ->assertStatus(403);
    }

    public function test_creator_can_manage_media_and_upload_thumbnail(): void
    {
        Storage::fake('public');

        $creatorToken = $this->loginAs('creator@flipplay.id');
        $thumbnail = UploadedFile::fake()->image('frieren.jpg', 600, 800);

        $createRes = $this->withToken($creatorToken)
            ->post('/api/creator/media', [
                'title' => 'Frieren Season 2',
                'type' => 'Anime',
                'genre' => 'Adventure',
                'rating' => 9.5,
                'release_year' => 2026,
                'description' => 'Kelanjutan perjalanan Frieren.',
                'file_path' => $thumbnail,
                'is_available' => 1,
            ], ['Accept' => 'application/json']);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.title', 'Frieren Season 2');

        $storedPath = $createRes->json('data.file_path');
        $this->assertNotNull($storedPath);
        Storage::disk('public')->assertExists($storedPath);
        $this->assertStringContainsString('/storage/' . $storedPath, $createRes->json('data.file_url'));

        $mediaId = $createRes->json('data.id');

        $this->withToken($creatorToken)
            ->postJson('/api/creator/media', [
                'type' => 'Anime',
                'genre' => 'Aksi',
                'release_year' => 2026,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);

        $this->withToken($creatorToken)
            ->patchJson("/api/creator/media/{$mediaId}", [
                'rating' => 9.8,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.rating', 9.8);

        $this->withToken($creatorToken)
            ->deleteJson("/api/creator/media/{$mediaId}")
            ->assertStatus(200)
            ->assertJsonPath('message', 'Media berhasil dihapus dari FlipPlay');

        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_authenticated_user_can_manage_collection(): void
    {
        $user = User::where('email', 'alice@flipplay.id')->first();
        $token = $this->loginAs('alice@flipplay.id');

        $mediaNew = Media::where('title', 'Robot Kecil Rani')->first();
        $mediaOwned = Media::where('title', 'Langit Biru')->first();

        $this->withToken($token)
            ->getJson("/api/users/{$user->id}/collection")
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Alice');

        $this->withToken($token)
            ->postJson("/api/users/{$user->id}/collection", ['media_id' => $mediaNew->id])
            ->assertStatus(201);

        $this->withToken($token)
            ->postJson("/api/users/{$user->id}/collection", ['media_id' => $mediaOwned->id])
            ->assertStatus(409);

        $this->withToken($token)
            ->deleteJson("/api/users/{$user->id}/collection/{$mediaOwned->id}")
            ->assertStatus(200);

        $this->withToken($token)
            ->deleteJson("/api/users/{$user->id}/collection/{$mediaOwned->id}")
            ->assertStatus(404);
    }
}
