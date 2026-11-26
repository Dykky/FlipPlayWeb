<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserCollectionController extends Controller
{
    /**
     * Menampilkan daftar koleksi media milik seorang pengguna
     * GET /api/users/{user}/collection
     */
    public function index(User $user): UserResource
    {
        $user->load('media');

        return new UserResource($user);
    }

    /**
     * Custom Action: Menambahkan media ke koleksi pengguna (attach)
     * POST /api/users/{user}/collection
     * Sesuai Modul 4 Gambar 4.12 & Gambar 4.16 (Pengecekan duplikat -> 409 Conflict)
     */
    public function store(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'media_id' => ['required', 'exists:media,id'],
        ], [
            'media_id.required' => 'ID media wajib disertakan.',
            'media_id.exists' => 'Media dengan ID yang dipilih tidak ditemukan di sistem.',
        ]);

        $mediaId = $request->input('media_id');

        // Cek apakah media sudah ada di dalam koleksi pengguna (menghindari duplikasi)
        if ($user->media()->where('media_id', $mediaId)->exists()) {
            return response()->json([
                'message' => 'Media sudah ada di dalam koleksi pengguna'
            ], 409); // 409 Conflict
        }

        $media = Media::findOrFail($mediaId);

        // Validasi ketersediaan media
        if (!$media->is_available) {
            return response()->json([
                'message' => 'Media sedang tidak tersedia untuk ditambahkan ke koleksi'
            ], 409);
        }

        // Menambahkan baris ke tabel pivot media_user
        $user->media()->attach($mediaId);

        return response()->json([
            'message' => 'Media berhasil ditambahkan ke koleksi pengguna',
            'data' => new MediaResource($media),
        ], 201);
    }

    /**
     * Custom Action: Menghapus media dari koleksi pengguna (detach)
     * DELETE /api/users/{user}/collection/{media}
     */
    public function destroy(User $user, Media $media): JsonResponse
    {
        // Cek apakah media ada di koleksi pengguna
        if (!$user->media()->where('media_id', $media->id)->exists()) {
            return response()->json([
                'message' => 'Media tidak ditemukan di dalam koleksi pengguna'
            ], 404);
        }

        // Menghapus baris dari tabel pivot media_user
        $user->media()->detach($media->id);

        return response()->json([
            'message' => 'Media berhasil dihapus dari koleksi pengguna'
        ], 200);
    }
}
