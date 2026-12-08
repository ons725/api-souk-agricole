<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexProduitRequest;
use App\Http\Requests\Api\StoreProduitRequest;
use App\Http\Requests\Api\UpdateProduitRequest;
use App\Http\Resources\ProduitResource;
use App\Models\Produit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ProduitController extends Controller
{
    public function index(IndexProduitRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $query = Produit::query()
            ->with(['region', 'user'])
            ->latest();

        if (! empty($validated['region'] ?? null)) {
            $query->whereHas('region', fn ($q) => $q->where('slug', $validated['region']));
        }

        if (! empty($validated['search'] ?? null)) {
            $query->where('nom', 'like', '%'.$validated['search'].'%');
        }

        $produits = $query->paginate($validated['per_page'] ?? 15);

        return ProduitResource::collection($produits);
    }

    public function store(StoreProduitRequest $request): JsonResponse
    {
        // Le propriétaire est toujours l'utilisateur connecté, jamais un user_id du client.
        $produit = Produit::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ])->load('region');

        return (new ProduitResource($produit))->response()->setStatusCode(201);
    }

    public function show(Request $request, Produit $produit): ProduitResource
    {
        return new ProduitResource($produit->load('region'));
    }

    public function update(UpdateProduitRequest $request, Produit $produit): ProduitResource
    {
        $produit->update($request->validated());

        return new ProduitResource($produit->refresh()->load('region'));
    }

    public function destroy(Produit $produit): Response
    {
        Gate::authorize('delete', $produit);

        $produit->delete();

        return response()->noContent();
    }
}
