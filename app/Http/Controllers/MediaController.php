<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MediaController extends Controller
{
    /**
     * Display a listing of the resource.
     * Mendukung filter pencarian judul (?search=...) dan pagination
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Media::query();

        // Fitur pencarian media berdasarkan judul
        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->query('search') . '%');
        }

        // Fitur filter media berdasarkan genre
        if ($request->filled('genre')) {
            $query->where('genre', $request->query('genre'));
        }

        // Fitur filter media berdasarkan tipe (Anime, Manga, Movie, dll.)
        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        $media = $query->latest()->paginate(10);

        return MediaResource::collection($media);
    }

    /**
     * Store a newly created resource in storage.
     * Mengembalikan status 201 Created sesuai Modul 4 Gambar 4.4
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = Media::create($request->validated());

        return (new MediaResource($media))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     * Menggunakan Route Model Binding & Eager Loading dengan with('users')
     * Sesuai Modul 4 Gambar 4.1
     */
    public function show(Media $media): MediaResource
    {
        $media->load('users');

        return new MediaResource($media);
    }

    /**
     * Update the specified resource in storage.
     * Mendukung pembaruan sebagian data (PATCH/PUT)
     */
    public function update(StoreMediaRequest $request, Media $media): MediaResource
    {
        $media->update($request->validated());

        return new MediaResource($media);
    }

    /**
     * Remove the specified resource from storage.
     * Mengembalikan pesan sukses penghapusan
     */
    public function destroy(Media $media): JsonResponse
    {
        $media->delete();

        return response()->json([
            'message' => 'Media berhasil dihapus dari FlipPlay'
        ], 200);
    }
}
