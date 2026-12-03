# Evently CMS

CMS pour créer le site de n'importe quel événement (festival, salon, trail, séminaire…), centré sur le **data storytelling** : articles classiques et articles « dashboard » avec des visualisations issues de fichiers CSV ou d'API open data.

- **Back** : Symfony 7.4 (PHP 8.4) — authentification, back-office et API JSON.
- **Front** : React 19 + Vite 8 — l'interface du site.
- **Base de données** : MySQL 8.4, administrable avec phpMyAdmin.

## Démarrer le projet

Prérequis : Docker et Docker Compose.

```bash
docker compose up
```

Au premier démarrage, le back installe ses dépendances Composer et applique les migrations Doctrine (tables + rôles). Le front installe ses dépendances npm.

| Service      | URL                    | Contenu                                      |
| ------------ | ---------------------- | -------------------------------------------- |
| `frontend`   | http://localhost:5173  | Application React (serveur de dev Vite)      |
| `backend`    | http://localhost:8000  | Symfony : `/login`, `/register`, `/api/...`  |
| `phpmyadmin` | http://localhost:8080  | Administration de la base                    |

Les identifiants MySQL sont dans le fichier `.env` à la racine (`MYSQL_ROOT_PASSWORD`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`).

**Premier compte :** le premier utilisateur inscrit sur http://localhost:8000/register reçoit `ROLE_ADMIN`. Les suivants reçoivent `ROLE_ABONNE`.

### Commandes utiles

```bash
# Console Symfony dans le conteneur
docker compose exec backend php bin/console debug:router
docker compose exec backend php bin/console make:migration
docker compose exec backend php bin/console doctrine:migrations:migrate

# Lint du front
docker compose exec frontend npm run lint
```

## Architecture : deux serveurs, deux routeurs

Le projet fait tourner **deux applications distinctes** qui ne partagent pas leurs routes :

```
                    Navigateur
                 ┌──────┴───────┐
                 │              │
     localhost:8000        localhost:5173
   ┌─────────────────┐   ┌──────────────────────┐
   │ Symfony         │   │ Vite (React)         │
   │ /login (Twig)   │   │ index.html + JS      │
   │ /register (Twig)│◄──┤ proxy : /api/* ──────┼──► Symfony
   │ /api/* (JSON)   │   │ React Router choisit │
   │                 │   │ la page selon l'URL  │
   └────────┬────────┘   └──────────────────────┘
            │
          MySQL
```

| Qui            | Sert quoi                                                    | Routeur                                  |
| -------------- | ------------------------------------------------------------ | ---------------------------------------- |
| Symfony        | Pages Twig (connexion, inscription), API JSON sous `/api`    | Attributs `#[Route]` des contrôleurs     |
| Vite / React   | Une seule page HTML (`index.html`) qui charge l'application  | React Router, dans le navigateur         |

Conséquences :

- **Une route React n'existe pas pour Symfony.** `$this->redirectToRoute()` ne peut viser qu'une route Symfony. Pour envoyer l'utilisateur sur une page React, Symfony doit faire une redirection HTTP vers l'**URL du front** (voir plus bas).
- **React ne lit jamais la base de données.** Il appelle l'API Symfony avec `fetch('/api/...')`, et c'est Symfony qui vérifie les droits.

### Le proxy `/api`

`frontend/vite.config.js` redirige toute requête commençant par `/api` vers Symfony (`http://backend:8000` dans Docker). Pour le navigateur, l'appel part donc vers `localhost:5173`, l'origine de la page : pas de problème de CORS.

Le chemin n'est pas réécrit : un `fetch('/api/roles')` arrive sur Symfony en `/api/roles`. Les routes d'API doivent donc être déclarées avec le préfixe `/api`.

### La session : comment React sait qui est connecté

1. L'utilisateur se connecte sur `localhost:8000/login` (formulaire Twig, `form_login`).
2. Symfony crée une session et envoie le cookie `PHPSESSID` pour le domaine `localhost`.
3. **Un cookie ne dépend pas du port** : le navigateur renvoie ce même cookie aux requêtes vers `localhost:5173`.
4. Quand React appelle `/api/...`, le proxy Vite transmet le cookie à Symfony, qui retrouve l'utilisateur et ses rôles.

Aucun jeton à gérer côté React en développement : c'est la session Symfony qui fait foi.

## Rediriger de Symfony vers une page React

### Principe

Chaque page React accessible depuis Symfony a une **route Symfony « relais »** qui redirige vers l'URL correspondante du front :

```
redirectToRoute('app_admin_roles')
        │
        ▼
Symfony  GET localhost:8000/admin/roles   (vérifie ROLE_ADMIN)
        │  302 Location: http://localhost:5173/admin/roles
        ▼
Vite     GET localhost:5173/admin/roles   → renvoie index.html
        │
        ▼
React Router : /admin/roles → <AdminRolesPage /> → <RoleForm />
        │
        ▼
RoleForm : fetch('/api/...') → proxy Vite → Symfony (avec le cookie de session)
```

Le reste de Symfony utilise ensuite le nom de la route relais comme n'importe quelle route :

- dans un contrôleur : `return $this->redirectToRoute('app_admin_roles');`
- dans Twig : `<a href="{{ path('app_admin_roles') }}">Gérer les rôles</a>`
- après la connexion (`security.yaml`) : `default_target_path: app_admin_roles`

### 1. L'URL du front dans la configuration Symfony

`backend/.env` :

```dotenv
FRONTEND_URL=http://localhost:5173
```

C'est le **navigateur** qui suit la redirection, pas le conteneur : il faut donc `localhost:5173`, et non `http://frontend:5173` (ce nom n'existe que dans le réseau Docker).

### 2. La route relais côté Symfony

`backend/src/Controller/AdminController.php` :

```php
final class AdminController extends AbstractController
{
    public function __construct(
        #[Autowire(env: 'FRONTEND_URL')] private string $frontendUrl,
    ) {}

    #[Route('/admin/roles', name: 'app_admin_roles')]
    #[IsGranted('ROLE_ADMIN')]
    public function roles(): RedirectResponse
    {
        return $this->redirect($this->frontendUrl.'/admin/roles');
    }
}
```

`#[IsGranted]` évite d'envoyer un utilisateur non autorisé vers la page. Ce n'est **qu'un confort** : n'importe qui peut taper `localhost:5173/admin/roles` directement. La vraie protection est sur les routes `/api/...` que la page appelle, qui doivent toutes exiger le bon rôle.

### 3. La route côté React

`frontend/src/App.jsx` :

```jsx
import { BrowserRouter, Routes, Route } from 'react-router';
import Home from './pages/Home.jsx';
import AdminRolesPage from './pages/AssignRoles.jsx';

export default function App() {
    return (
        <BrowserRouter>
            <Routes>
                <Route path="/" element={<Home />} />
                <Route path="/admin/roles" element={<AdminRolesPage />} />
            </Routes>
        </BrowserRouter>
    );
}
```

Le serveur de dev Vite renvoie `index.html` pour toutes les URL inconnues : `localhost:5173/admin/roles` fonctionne donc aussi après un rechargement de la page.

### Ajouter une nouvelle page React accessible depuis Symfony

1. Créer le composant de page dans `frontend/src/pages/`.
2. Déclarer son URL dans `App.jsx` (`<Route path="..." element={...} />`).
3. Créer la route relais dans un contrôleur Symfony, avec le rôle requis.
4. Protéger les routes `/api/...` utilisées par la page avec le même rôle.
5. Mettre à jour `ai-guide/structure.md`.

## En production

En développement, React et Symfony sont sur deux ports du même hôte, et le cookie de session passe de l'un à l'autre. En production, il faudra servir les deux depuis le **même domaine**, derrière un reverse proxy :

- `/api`, `/login`, `/register`, `/logout` → Symfony ;
- tout le reste → le build React (`frontend/dist/`), avec un renvoi vers `index.html` pour les URL inconnues.

Les chemins des pages React seront alors directement accessibles sur ce domaine. Les routes relais de Symfony devront être réservées à des chemins qui ne sont pas transmis à React. Autre solution : ne les garder qu'en développement.

## Rôles

| Code               | Libellé                  | Hérite de                                        |
| ------------------ | ------------------------ | ------------------------------------------------ |
| `ROLE_ABONNE`      | Abonné                   | —                                                |
| `ROLE_AUTEUR`      | Auteur                   | `ROLE_ABONNE`                                    |
| `ROLE_DESIGNER`    | Designer                 | `ROLE_ABONNE`                                    |
| `ROLE_FOURNISSEUR` | Fournisseur de données   | `ROLE_ABONNE`                                    |
| `ROLE_ADMIN`       | Administrateur           | `ROLE_AUTEUR`, `ROLE_DESIGNER`, `ROLE_FOURNISSEUR` |

Chaque utilisateur a un seul rôle (relation `Utilisateur` → `Role`). La hiérarchie est définie dans `backend/config/packages/security.yaml`.

## Documentation du projet

- `ai-guide/structure.md` : arborescence, entités, routes, composants, conventions de nommage.
- `ai-guide/design.md` : direction artistique, palette, typographie.
- `Claude.md` : stack, conventions et méthode de travail.
