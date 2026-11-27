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

    public function index(User $user): UserResource
    {
        $user->load('media');

        return new UserResource($user);
    }

    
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

        $user->media()->attach($mediaId);

        return response()->json([
            'message' => 'Media berhasil ditambahkan ke koleksi pengguna',
            'data' => new MediaResource($media),
        ], 201);
    }

    public function destroy(User $user, Media $media): JsonResponse
    {
        if (!$user->media()->where('media_id', $media->id)->exists()) {
            return response()->json([
                'message' => 'Media tidak ditemukan di dalam koleksi pengguna'
            ], 404);
        }

        $user->media()->detach($media->id);

        return response()->json([
            'message' => 'Media berhasil dihapus dari koleksi pengguna'
        ], 200);
    }
}
