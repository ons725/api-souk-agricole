<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexAnnonceRequest;
use App\Http\Requests\Api\StoreAnnonceRequest;
use App\Http\Requests\Api\UpdateAnnonceRequest;
use App\Http\Resources\AnnonceResource;
use App\Models\Annonce;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AnnonceController extends Controller
{
    public function index(IndexAnnonceRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $query = Annonce::query()
            ->with(['user', 'produit.region', 'region'])
            ->latest();

        // La liste publique ne montre que les annonces actives.
        $query->active();

        if (! empty($validated['region'] ?? null)) {
            $query->whereHas('region', fn ($q) => $q->where('slug', $validated['region']));
        }

        if (! empty($validated['produit'] ?? null)) {
            $query->where('produit_id', $validated['produit']);
        }

        if (! empty($validated['search'] ?? null)) {
            $query->where(function ($q) use ($validated) {
                $q->where('titre', 'like', '%'.$validated['search'].'%')
                    ->orWhere('description', 'like', '%'.$validated['search'].'%');
            });
        }

        $annonces = $query->paginate($validated['per_page'] ?? 15);

        return AnnonceResource::collection($annonces);
    }

    public function store(StoreAnnonceRequest $request): JsonResponse
    {
        // Le vendeur est toujours l'utilisateur connecté, jamais un user_id du client.
        $annonce = Annonce::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ])->load(['user', 'produit.region', 'region']);

        return (new AnnonceResource($annonce))->response()->setStatusCode(201);
    }

    public function show(Request $request, Annonce $annonce): AnnonceResource
    {
        $annonce->load(['user', 'produit.region', 'region']);

        // Une annonce inactive reste visible uniquement par son vendeur.
        // La route show est publique : on résout le jeton via le guard Sanctum.
        $utilisateur = auth('sanctum')->user();

        if (! $annonce->actif && $utilisateur?->id !== $annonce->user_id) {
            abort(404);
        }

        return new AnnonceResource($annonce);
    }

    public function update(UpdateAnnonceRequest $request, Annonce $annonce): AnnonceResource
    {
        $annonce->update($request->validated());

        return new AnnonceResource($annonce->refresh()->load(['user', 'produit.region', 'region']));
    }

    public function destroy(Annonce $annonce): Response
    {
        Gate::authorize('delete', $annonce);

        $annonce->delete();

        return response()->noContent();
    }
}
