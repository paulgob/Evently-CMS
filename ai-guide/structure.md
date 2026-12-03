# Structure du projet

Ce fichier décrit la structure **actuellement en place**. Le mettre à jour à chaque ajout d'entité, de route d'API, de composant ou de service Docker.

Le fonctionnement d'ensemble (qui sert quoi, session, redirection de Symfony vers React) est expliqué dans le `README.md` à la racine.

## Arborescence

```
Evently-CMS/
├── .env                      # Identifiants MySQL de dev, lus par Docker Compose
├── compose.yaml              # Services Docker (backend, frontend, db, phpmyadmin)
├── README.md                 # Présentation, démarrage, architecture back ↔ front
├── Claude.md                 # Consignes pour l'IA
├── ai-guide/
│   ├── design.md             # Direction artistique, palette, typographie
│   ├── lessons.md            # Règles apprises au fil des corrections
│   └── structure.md          # Ce fichier
├── backend/                  # Symfony 7.4 (API + back-office)
│   ├── Dockerfile            # Image PHP 8.4 CLI + Composer, applique les migrations au démarrage
│   ├── .env                  # Variables par défaut, dont FRONTEND_URL (commité)
│   ├── .env.dev              # APP_SECRET de dev (commité)
│   ├── composer.json
│   ├── bin/console
│   ├── config/
│   │   ├── bundles.php
│   │   ├── routes.yaml       # Routes chargées depuis les attributs #[Route] des contrôleurs
│   │   ├── services.yaml     # Autowiring de tout src/
│   │   ├── packages/         # cache, csrf, doctrine, doctrine_migrations, framework, routing, security, twig, validator…
│   │   └── routes/           # security.yaml (route de déconnexion)
│   ├── migrations/           # Migrations Doctrine (VersionAAAAMMJJHHMMSS.php)
│   ├── public/index.php      # Point d'entrée HTTP
│   ├── src/
│   │   ├── Kernel.php
│   │   ├── Controller/       # AdminController, RegistrationController, SecurityController, UtilisateurController
│   │   │   └── Api/          # Contrôleurs JSON sous /api (AdminUtilisateurController)
│   │   ├── Entity/           # Role, Utilisateur
│   │   ├── Exception/        # Exceptions métier (RoleChangeNotAllowedException)
│   │   ├── Form/             # RegistrationFormType
│   │   ├── Repository/       # Un repository par entité
│   │   ├── Security/         # Réponses JSON 401 / 403 pour l'API
│   │   └── Service/          # InitialRoleAssigner, UserRoleUpdater
│   ├── templates/            # Twig du back-office (base, registration/, security/)
│   └── var/                  # Cache et logs (non commité)
└── frontend/                 # React 19 + Vite 8
    ├── index.html            # Page unique de la SPA (div#root)
    ├── package.json
    ├── vite.config.js        # Proxy /api -> Symfony
    ├── .oxlintrc.json        # Linter (oxlint)
    ├── public/               # Fichiers statiques (favicon.svg, icons.svg)
    └── src/
        ├── main.jsx          # Point d'entrée React (monte <App /> dans #root)
        ├── App.jsx           # Composant racine : déclare les routes React Router
        ├── api/              # Appels à l'API Symfony (requestJson)
        ├── pages/            # Un composant par page (Home, AssignRoles)
        ├── components/       # Composants (RoleForm, RoleRow)
        └── assets/           # Vide pour le moment
```

Non commités : `backend/vendor/`, `backend/var/`, `backend/.env.local`, `frontend/node_modules/`, `frontend/dist/`.

## Docker

Démarrage : `docker compose up` à la racine.

| Service      | Image / build        | Port hôte | Rôle                                                        |
| ------------ | -------------------- | --------- | ----------------------------------------------------------- |
| `backend`    | `./backend` (PHP 8.4) | 8000      | `composer install`, migrations Doctrine, puis serveur PHP intégré sur `public/` |
| `frontend`   | `node:22`            | 5173      | `npm install` puis `npm run dev` (Vite)                     |
| `db`         | `mysql:8.4`          | —         | Base `evently`, volume `db_data`, healthcheck avant le démarrage du back |
| `phpmyadmin` | `phpmyadmin:5`       | 8080      | Administration de la base (identifiants du `.env`)          |

- Les identifiants MySQL (`MYSQL_ROOT_PASSWORD`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`) sont définis dans le `.env` à la racine, jamais en dur dans `compose.yaml`.
- Le front appelle le back via le proxy Vite : toute requête vers `/api` est redirigée vers `API_URL` (`http://backend:8000` dans Docker, `http://127.0.0.1:8000` hors Docker). Le chemin n'est pas réécrit : les routes Symfony doivent elles-mêmes commencer par `/api`.
- Le back se connecte à MySQL via `DATABASE_URL`, construite dans `compose.yaml` à partir des variables du `.env` racine (elle remplace la valeur par défaut de `backend/.env`), hôte `db`.

## Back (Symfony)

### Dépendances

- `symfony/framework-bundle`, `console`, `dotenv`, `runtime`, `yaml`, `flex` (7.4)
- `doctrine/orm`, `doctrine/doctrine-bundle`, `doctrine/doctrine-migrations-bundle`
- `symfony/security-bundle`, `form`, `validator`, `twig-bundle`
- Dev : `symfony/maker-bundle`

### Entités

Mapping Doctrine par attributs PHP, stratégie de nommage `underscore` (propriété `motDePasse` → colonne `mot_de_passe`).

**`Role`** — table `role`

| Propriété | Type     | Contraintes                   |
| --------- | -------- | ----------------------------- |
| `id`      | int      | clé primaire, auto-incrément  |
| `code`    | string(50)  | unique (`UNIQ_ROLE_CODE`)  |
| `libelle` | string(100) |                            |

**`Utilisateur`** — table `utilisateur`

| Propriété         | Type               | Contraintes                            |
| ----------------- | ------------------ | -------------------------------------- |
| `id`              | int                | clé primaire, auto-incrément           |
| `email`           | string(180)        | unique (`UNIQ_UTILISATEUR_EMAIL`)      |
| `pseudo`          | string(50)         | unique (`UNIQ_UTILISATEUR_PSEUDO`)     |
| `motDePasse`      | string(255)        |                                        |
| `dateInscription` | DateTimeImmutable  | initialisée dans le constructeur       |
| `role`            | `Role`             | ManyToOne, obligatoire (colonne `role_id`) |

`Utilisateur` implémente `UserInterface` et `PasswordAuthenticatedUserInterface` : identifiant = `email`, `getPassword()` renvoie `motDePasse` (haché), `getRoles()` renvoie le `code` du rôle relié (ex. `['ROLE_ADMIN']`).

Relations : `Utilisateur` → `Role` (plusieurs utilisateurs par rôle, un seul rôle par utilisateur).

### Rôles

Les rôles sont des lignes de la table `role`, insérées par migration :

| Code               | Libellé                  |
| ------------------ | ------------------------ |
| `ROLE_ABONNE`      | Abonné                   |
| `ROLE_AUTEUR`      | Auteur                   |
| `ROLE_DESIGNER`    | Designer                 |
| `ROLE_FOURNISSEUR` | Fournisseur de données   |
| `ROLE_ADMIN`       | Administrateur           |

Hiérarchie (`role_hierarchy` dans `security.yaml`) : `ROLE_AUTEUR`, `ROLE_DESIGNER` et `ROLE_FOURNISSEUR` héritent de `ROLE_ABONNE` ; `ROLE_ADMIN` hérite des trois. Le visiteur non connecté n'a pas de rôle.

### Services

| Service               | Rôle                                                                                  |
| --------------------- | ------------------------------------------------------------------------------------- |
| `InitialRoleAssigner` | À l'inscription : `ROLE_ADMIN` si la table `utilisateur` est vide, sinon `ROLE_ABONNE` |
| `UserRoleUpdater`     | Change le rôle d'un utilisateur ; lève `RoleChangeNotAllowedException` si l'admin vise son propre compte |

### Migrations

| Version                 | Contenu                                                    |
| ----------------------- | ---------------------------------------------------------- |
| `Version20261110133246` | Création des tables `role` et `utilisateur`                |
| `Version20261201175721` | Insertion des cinq rôles                                   |
| `Version20261201181238` | Ajout de `utilisateur.role_id` (clé étrangère vers `role`) |

### Sécurité et pages du back-office (Twig)

Firewall `main` : provider sur `Utilisateur::email`, authentification `form_login` avec CSRF, session par cookie (`PHPSESSID`). Après connexion, redirection vers `app_utilisateur` ; après déconnexion, vers `app_login`.

Réponses de sécurité (classes de `src/Security/`, branchées sur le firewall) :

| Cas                              | Chemin `/api…`                         | Autres chemins                    |
| -------------------------------- | -------------------------------------- | --------------------------------- |
| Non connecté (`entry_point` : `ApiAuthenticationEntryPoint`) | `401` `{ "error": "…" }` | redirection vers `/login` |
| Connecté sans le rôle (`access_denied_handler` : `ApiAccessDeniedHandler`) | `403` `{ "error": "…" }` | page d'erreur Symfony |

`access_control` : `^/api/admin` → `ROLE_ADMIN`, `^/utilisateur` → `ROLE_ABONNE`.

Un utilisateur dont le rôle est modifié est déconnecté à sa requête suivante (Symfony compare les rôles de la session à ceux de la base).

| Route          | Nom               | Rôle                                                          | Accès         |
| -------------- | ----------------- | ------------------------------------------------------------- | ------------- |
| `/register`    | `app_register`    | Formulaire d'inscription (email, pseudo, mot de passe, CGU), attribue le rôle initial | public |
| `/login`       | `app_login`       | Formulaire de connexion (affichage + traitement par le firewall) ; redirige si déjà connecté | public |
| `/logout`      | `app_logout`      | Déconnexion (interceptée par le firewall) → `/login`          | —             |
| `/utilisateur` | `app_utilisateur` | Page d'accueil après connexion (JSON provisoire)              | `ROLE_ABONNE` |

### Routes relais vers le front

Routes Symfony qui redirigent (302) vers une page React, pour pouvoir y envoyer l'utilisateur avec `redirectToRoute()` ou `path()`. L'URL du front est lue dans la variable d'environnement `FRONTEND_URL` (`http://localhost:5173` en dev, URL vue par le navigateur et non nom de service Docker). Fonctionnement détaillé dans le `README.md`.

| Route          | Nom               | Contrôleur               | Redirige vers                 | Accès        |
| -------------- | ----------------- | ------------------------ | ----------------------------- | ------------ |
| `/admin/roles` | `app_admin_roles` | `AdminController::roles` | `FRONTEND_URL` + `/admin/roles` | `ROLE_ADMIN` |

### Routes d'API

Déclarées par attributs `#[Route]` dans `src/Controller/Api/`, toutes préfixées par `/api` (préfixe attendu par le proxy Vite). Les erreurs ont toujours le format `{ "error": "message en français" }`.

**`AdminUtilisateurController`** — préfixe `/api/admin`, `ROLE_ADMIN`

| Méthode | Route                               | Nom                          | Corps             | Succès |
| ------- | ----------------------------------- | ---------------------------- | ----------------- | ------ |
| `GET`   | `/api/admin/utilisateurs`           | `api_admin_utilisateurs`     | —                 | `200` liste des utilisateurs, triée par pseudo |
| `GET`   | `/api/admin/roles`                  | `api_admin_roles`            | —                 | `200` `[{ "id", "code", "libelle" }]`, triée par id |
| `PATCH` | `/api/admin/utilisateurs/{id}/role` | `api_admin_utilisateur_role` | `{ "roleId": 3 }` | `200` utilisateur mis à jour |

Format d'un utilisateur : `{ "id", "email", "pseudo", "role": { "id", "code", "libelle" }, "isCurrentUser": bool }` (`isCurrentUser` : vrai pour l'admin qui fait la requête).

Erreurs : `400` corps invalide (validé avec le composant Validator), `401` non connecté, `403` pas admin, `404` utilisateur ou rôle introuvable, `422` un admin modifie son propre rôle.

## Front (React)

### Dépendances

- `react`, `react-dom` (19)
- `react-router` (8) : routage côté client (`BrowserRouter`, `Routes`, `Route`)
- Dev : `vite`, `@vitejs/plugin-react`, `oxlint`

Tailwind CSS et Chart.js (stack imposée) ne sont pas encore installés.

### Pages et routes

Les routes sont déclarées dans `App.jsx` avec React Router. Le serveur de dev Vite renvoie `index.html` pour toute URL, ce qui permet d'ouvrir ou de recharger directement une page.

| URL            | Fichier                 | Export par défaut | Contenu                | Route relais Symfony |
| -------------- | ----------------------- | ----------------- | ---------------------- | -------------------- |
| `/`            | `pages/Home.jsx`        | `Home`            | Titre d'accueil        | —                    |
| `/admin/roles` | `pages/AssignRoles.jsx` | `AdminRolesPage`  | Titre + `<RoleForm />` | `app_admin_roles`    |

### Composants

| Fichier                   | Contenu                                                                                     |
| ------------------------- | ------------------------------------------------------------------------------------------- |
| `components/RoleForm.jsx` | Tableau des utilisateurs : charge utilisateurs et rôles (`GET /api/admin/…`), états chargement / erreur / succès |
| `components/RoleRow.jsx`  | Une ligne : `<select>` du rôle + bouton « Enregistrer » (`PATCH`), état propre à la ligne ; verrouillée pour l'admin connecté |

Pas encore de style : HTML sémantique uniquement, en attendant Tailwind et la charte de `design.md`.

### Appels API

`api/requestJson.js` : `requestJson(url, { method, body })` envoie et reçoit du JSON et renvoie la réponse décodée. En cas d'échec, lève une `Error` dont le message est prêt à afficher : le champ `error` de l'API, ou un message générique si le serveur est injoignable.

### Scripts

- `npm run dev` : serveur de développement
- `npm run build` : build de production dans `dist/`
- `npm run lint` : vérification avec oxlint

## Conventions de nommage (observées)

- **Langue** : les entités métier (classes, propriétés, tables) sont en français ; le reste du code est en anglais.
- **Entités** : nom de classe au singulier en PascalCase (`Utilisateur`, `Role`), table au singulier en snake_case (`utilisateur`, `role`).
- **Propriétés** : camelCase (`dateInscription`), converties en snake_case en base.
- **Contraintes d'unicité** : `UNIQ_<TABLE>_<CHAMP>` en majuscules.
- **Repositories** : `<Entité>Repository` dans `src/Repository/`.
- **Setters** : retournent `static` pour permettre le chaînage.
- **Rôles** : code `ROLE_<NOM>` en majuscules, libellé en français.
- **Front** : un fichier par composant, en PascalCase (`RoleForm.jsx`) ; les pages dans `src/pages/`, les composants réutilisables dans `src/components/`.
