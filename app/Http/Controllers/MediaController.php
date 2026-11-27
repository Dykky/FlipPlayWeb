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


    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = Media::create($request->validated());

        return (new MediaResource($media))
            ->response()
            ->setStatusCode(201);
    }


    public function show(Media $media): MediaResource
    {
        $media->load('users');

        return new MediaResource($media);
    }

    public function update(StoreMediaRequest $request, Media $media): MediaResource
    {
        $media->update($request->validated());

        return new MediaResource($media);
    }

    public function destroy(Media $media): JsonResponse
    {
        $media->delete();

        return response()->json([
            'message' => 'Media berhasil dihapus dari FlipPlay'
        ], 200);
    }
}
