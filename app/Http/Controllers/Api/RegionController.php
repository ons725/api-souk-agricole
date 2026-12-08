<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRegionRequest;
use App\Http\Requests\Api\UpdateRegionRequest;
use App\Http\Resources\RegionResource;
use App\Models\Region;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class RegionController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $regions = Region::query()
            ->withCount(['produits', 'annonces'])
            ->orderBy('nom')
            ->get();

        return RegionResource::collection($regions);
    }

    public function store(StoreRegionRequest $request): JsonResponse
    {
        $region = Region::create($request->validated())->loadCount(['produits', 'annonces']);

        return (new RegionResource($region))->response()->setStatusCode(201);
    }

    public function show(Region $region): RegionResource
    {
        return new RegionResource($region->loadCount(['produits', 'annonces']));
    }

    public function update(UpdateRegionRequest $request, Region $region): RegionResource
    {
        $region->update($request->validated());

        return new RegionResource($region->refresh()->loadCount(['produits', 'annonces']));
    }

    public function destroy(Region $region): Response
    {
        if ($region->annonces()->exists() || $region->produits()->exists()) {
            throw ValidationException::withMessages([
                'region' => ['Impossible de supprimer une région qui contient des annonces ou des produits.'],
            ]);
        }

        $region->delete();

        return response()->noContent();
    }
}
