# API Souk Agricole

## Description

API Souk Agricole est un projet API Laravel (PHP 8.3 ou plus, Laravel 13) qui modélise un marché agricole : des vendeurs publient des **annonces** pour des **produits** agricoles, classées par **région**. L'API est en JSON uniquement (aucune page web à compiler) et la base de données est SQLite, donc aucun serveur de base de données n'est à installer.

Les trois concepts du sujet :

- **Région** : une zone géographique (Tunis, Sfax, Sidi Bouzid...), adressée par son slug (`/api/regions/sidi-bouzid`). Une région contient des produits et des annonces ; elle ne peut pas être supprimée tant qu'elle en contient.
- **Produit** : un bien agricole vendu par un utilisateur (huile d'olive, dattes, blé...), avec un prix et une unité (`kg`, `L`, `sac`...), éventuellement rattaché à une région.
- **Annonce** : l'offre d'un vendeur, avec un titre, une description, un prix, une quantité, un produit optionnel et une région obligatoire. Une annonce peut être active (`actif: true`) ou inactive.

## Technologies

- PHP 8.3+, Composer 2
- Laravel 13, authentification par jetons **Sanctum** (en-tête `Authorization: Bearer ...`)
- SQLite (fichier `database/database.sqlite`)
- Tests automatisés PHPUnit (`php artisan test`)

## Installation

Prérequis : PHP 8.3 ou plus, Composer 2, Git. Aucun serveur web ni Node.js n'est requis : le projet est une API pure.

### Bash

```bash
git clone https://github.com/ons725/api-souk-agricole.git
cd api-souk-agricole
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan test
php artisan serve
```

### PowerShell

```powershell
git clone https://github.com/ons725/api-souk-agricole.git
cd api-souk-agricole
composer install
copy .env.example .env
php artisan key:generate
New-Item -ItemType File database\database.sqlite -Force
php artisan migrate:fresh --seed
php artisan test
php artisan serve
```

Le service écoute ensuite sur `http://localhost:8000`. La racine `GET /` répond un petit JSON de statut ; tout le reste est sous `/api`.

Configuration de la base : le fichier `.env.example` utilise déjà `DB_CONNECTION=sqlite`. Pour MySQL ou PostgreSQL, décommentez les lignes `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` dans `.env` et lancez les mêmes migrations.

## Comptes de test

Le seeder (`php artisan migrate:fresh --seed`) crée un compte fixe et deux utilisateurs aléatoires :

| E-mail | Mot de passe | Rôle |
|---|---|---|
| `test@example.com` | `password` | Vendeur de démonstration (propriétaire des données seedées) |

Le seeder crée aussi 8 régions, 5 produits et 9 annonces (3 annonces rédigées + 6 générées).

## API

Les routes sont déclarées dans `routes/api.php` : la lecture est publique, l'écriture demande un jeton.

| Méthode | URI | Accès | Description |
|---|---|---|---|
| POST | `/api/register` | public | Inscription, renvoie un jeton Bearer |
| POST | `/api/login` | public | Connexion, renvoie un jeton Bearer |
| POST | `/api/logout` | jeton | Déconnexion : révoque le jeton courant |
| GET | `/api/user` | jeton | Utilisateur connecté |
| GET | `/api/regions` | public | Régions avec `produits_count` et `annonces_count` |
| GET | `/api/regions/{region}` | public | Une région par son **slug**, avec les compteurs |
| POST | `/api/regions` | jeton | Créer une région |
| PUT, PATCH | `/api/regions/{region}` | jeton | Modifier une région |
| DELETE | `/api/regions/{region}` | jeton | Supprimer une région vide (`422` si elle contient des produits ou des annonces) |
| GET | `/api/produits` | public | Produits paginés (`data`, `links`, `meta`) |
| GET | `/api/produits/{produit}` | public | Un produit |
| POST | `/api/produits` | jeton | Créer un produit (propriétaire = utilisateur connecté) |
| PUT, PATCH | `/api/produits/{produit}` | jeton + propriétaire | Modifier un produit |
| DELETE | `/api/produits/{produit}` | jeton + propriétaire | Supprimer un produit |
| GET | `/api/annonces` | public | Annonces **actives** uniquement, paginées |
| GET | `/api/annonces/{annonce}` | public | Une annonce active (une annonce inactive exige d'être son vendeur) |
| POST | `/api/annonces` | jeton | Créer une annonce (vendeur = utilisateur connecté) |
| PUT, PATCH | `/api/annonces/{annonce}` | jeton + vendeur | Modifier une annonce |
| DELETE | `/api/annonces/{annonce}` | jeton + vendeur | Supprimer une annonce |

Filtres de liste :

- `GET /api/produits?region=<slug>&search=<texte>&per_page=N`
- `GET /api/annonces?region=<slug>&produit=<id>&search=<texte>&per_page=N`
- `per_page` : entre 1 et 50 (15 par défaut). Un slug de région inconnu ou un `per_page` hors limites répond `422`.

Corps attendus :

```json
// POST /api/regions
{ "nom": "Sidi Bouzid", "slug": "sidi-bouzid", "description": "Céréales et élevage." }

// POST /api/produits
{ "nom": "Huile d'olive", "description": "Extra vierge.", "prix": 25.50, "unite": "L", "region_id": 2 }

// POST /api/annonces
{
  "titre": "Huile d'olive à vendre",
  "description": "Huile d'olive extra vierge, vente en gros et au détail.",
  "prix": 24.00,
  "quantite": 50,
  "produit_id": 1,
  "region_id": 2,
  "actif": true
}
```

Pour une annonce : `titre`, `description` (20 caractères minimum), `prix` (≥ 0), `quantite` (entier ≥ 0) et `region_id` (existant) sont obligatoires ; `produit_id` (existant) et `actif` sont facultatifs. Un `user_id` envoyé par le client est **toujours ignoré** : le vendeur est l'utilisateur du jeton.

Exemple de réponse d'annonce :

```json
{
  "data": {
    "id": 1,
    "titre": "Huile d'olive à vendre",
    "description": "Huile d'olive extra vierge...",
    "prix": 24.0,
    "quantite": 50,
    "actif": true,
    "vendeur": { "id": 1, "name": "Test User" },
    "produit": { "id": 1, "nom": "Huile d'olive", "prix": 25.5, "unite": "L" },
    "region": { "id": 2, "nom": "Sfax", "slug": "sfax" }
  }
}
```

### Authentification par jeton

Créez un compte via `POST /api/register` (`name`, `email`, `password`, `password_confirmation`) ou connectez-vous via `POST /api/login` (`email`, `password`), avec l'en-tête `Accept: application/json`. La réponse `201` contient le jeton en clair, une seule fois :

```json
{
  "token": "VOTRE_JETON",
  "token_type": "Bearer",
  "user": { "id": 1, "name": "Test User", "email": "test@example.com" }
}
```

Envoyez ensuite `Authorization: Bearer VOTRE_JETON` sur chaque requête protégée. `POST /api/logout` supprime le jeton courant de la base : il ne fonctionne plus, les autres jetons du même utilisateur ne sont pas touchés. Ne commitez jamais un vrai jeton dans Git : utilisez un espace réservé comme `VOTRE_JETON` dans les exemples.

Une collection Postman est fournie dans `docs/postman/api-souk-agricole.postman_collection.json` : variables `{{base_url}}` et `{{token}}`, et la requête de connexion enregistre automatiquement le jeton reçu dans la variable `token`. Pensez à vider la valeur de `token` avant de ré-exporter la collection.

### Codes d'erreur

| Code | Signification dans cette API |
|---|---|
| `200` | Lecture ou modification réussie |
| `201` | Inscription, connexion (jeton renvoyé) ou création réussie |
| `204` | Déconnexion ou suppression réussie, sans corps de réponse |
| `401` | Jeton absent, invalide ou révoqué sur une route protégée |
| `403` | Jeton valide, mais l'utilisateur n'est pas le propriétaire (produit/annonce d'un autre) |
| `404` | Région, produit ou annonce inconnu (ou annonce inactive consultée par un tiers) |
| `422` | Données invalides : corps manquant/incorrect, identifiants faux, `per_page` hors limites, slug de filtre inconnu, suppression d'une région non vide. Messages en français |

L'ordre `401`, puis `403`, puis `422` est logique : d'abord qui appelle, ensuite ce que cette personne a le droit de faire, et seulement après la validité des données.

### Exemples curl.exe

Connexion avec le compte de test :

```text
curl.exe -X POST -H "Accept: application/json" -H "Content-Type: application/json" -d "{\"email\":\"test@example.com\",\"password\":\"password\"}" http://localhost:8000/api/login
```

Liste publique des annonces de Sfax :

```text
curl.exe -H "Accept: application/json" "http://localhost:8000/api/annonces?region=sfax&per_page=5"
```

Création d'une annonce avec le jeton obtenu :

```text
curl.exe -X POST -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer VOTRE_JETON" -d "{\"titre\":\"Dattes à vendre\",\"description\":\"Dattes Deglet Nour, recolte fraiche.\",\"prix\":8.0,\"quantite\":100,\"region_id\":5}" http://localhost:8000/api/annonces
```

## Structure de la base de données

| Table | Colonnes principales |
|---|---|
| `users` | `id`, `name`, `email`, `password`, timestamps |
| `personal_access_tokens` | jetons Sanctum (`tokenable`, `abilities`, `token`) |
| `regions` | `id`, `nom` (unique), `slug` (unique), `description` nullable, timestamps |
| `produits` | `id`, `user_id` (propriétaire), `region_id` nullable, `nom`, `description` nullable, `prix`, `unite`, timestamps |
| `annonces` | `id`, `user_id` (vendeur), `produit_id` nullable, `region_id`, `titre`, `description`, `prix`, `quantite`, `actif`, timestamps |

Relations : une région a plusieurs produits et annonces ; un utilisateur a plusieurs produits et annonces ; un produit et une annonce appartiennent chacun à un utilisateur et (produit : optionnellement) à une région ; une annonce appartient en plus à un produit optionnel.

## Choix d'architecture

- **Propriété vérifiée par des Policies** (`AnnoncePolicy`, `ProduitPolicy`) : modifier ou supprimer l'annonce/produit d'autrui répond `403`, avant même la validation du corps (`422`), via `authorize()` des Form Requests (`UpdateAnnonceRequest`, `UpdateProduitRequest`).
- **Lecture publique bornée** : la liste des annonces ne montre que les actives ; le détail d'une annonce inactive répond `404` sauf à son vendeur.
- **Régions protégées à la suppression** : supprimer une région qui contient encore des produits ou des annonces répond `422` avec un message explicite, plutôt qu'une erreur de clé étrangère.
- **Erreurs JSON partout** : les réponses d'erreur de l'API sont du JSON (`message` + `errors` pour les `422`) grâce à `shouldRenderJsonWhen` dans `bootstrap/app.php`.

Chaque écriture est couverte par les tests : accès sans jeton (`401`), non-propriétaire (`403`), validation (`422`), création (`201`) et suppression (`204`).

## Tests

```bash
php artisan test
```

La suite (PHPUnit, base SQLite en mémoire) couvre l'authentification (inscription, connexion, jeton révoqué, `401`), les filtres et la pagination, et le CRUD complet des trois ressources, y compris les cas `403` et `422`. Résultat attendu : 42 tests réussis.

Pour rejouer uniquement une partie : `php artisan test --filter=AnnonceApiTest`.
