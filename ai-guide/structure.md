# Structure du projet

Ce fichier décrit la structure **actuellement en place**. Le mettre à jour à chaque ajout d'entité, de route d'API, de composant ou de service Docker.

## Arborescence

```
Evently-CMS/
├── .env                      # Identifiants MySQL de dev, lus par Docker Compose
├── compose.yaml              # Services Docker (backend, frontend, db, phpmyadmin)
├── Claude.md                 # Consignes pour l'IA
├── ai-guide/
│   ├── design.md             # Direction artistique, palette, typographie
│   ├── lessons.md            # Règles apprises au fil des corrections
│   └── structure.md          # Ce fichier
├── backend/                  # Symfony 7.4 (API + back-office)
│   ├── Dockerfile            # Image PHP 8.4 CLI + Composer
│   ├── .env                  # Variables par défaut (commité)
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
│   ├── public/
│   │   ├── index.php         # Point d'entrée HTTP
│   │   └── uploads/medias/   # Fichiers des médias envoyés (non commité)
│   ├── src/
│   │   ├── Kernel.php
│   │   ├── Controller/       # RegistrationController, SecurityController, UtilisateurController, MediathequeController (pages HTML)
│   │   │   └── Api/          # Contrôleurs de l'API JSON (préfixe /api) : MediaController
│   │   ├── Entity/           # Entités Doctrine (Role, Utilisateur, Media)
│   │   ├── Exception/        # Exceptions métier (MediaInvalideException)
│   │   ├── Form/             # RegistrationFormType
│   │   ├── Repository/       # Un repository par entité
│   │   └── Service/          # Logique métier (InitialRoleAssigner, Media*)
│   ├── templates/            # Twig du back-office (base, registration/, security/, mediatheque/)
│   └── var/                  # Cache et logs (non commité)
└── frontend/                 # React 19 + Vite 8
    ├── index.html
    ├── package.json
    ├── vite.config.js        # Proxy /api -> Symfony
    ├── .oxlintrc.json        # Linter (oxlint)
    ├── public/               # Fichiers statiques (favicon.svg, icons.svg)
    └── src/
        ├── main.jsx          # Point d'entrée React
        ├── App.jsx           # Composant racine (encore le gabarit Vite par défaut)
        ├── App.css
        ├── index.css
        └── assets/
```

Non commités : `backend/vendor/`, `backend/var/`, `backend/public/uploads/`, `backend/.env.local`, `frontend/node_modules/`, `frontend/dist/`.

## Docker

Démarrage : `docker compose up` à la racine.

| Service      | Image / build        | Port hôte | Rôle                                                        |
| ------------ | -------------------- | --------- | ----------------------------------------------------------- |
| `backend`    | `./backend` (PHP 8.4) | 8000      | `composer install` puis serveur PHP intégré sur `public/`   |
| `frontend`   | `node:22`            | 5173      | `npm install` puis `npm run dev` (Vite)                     |
| `db`         | `mysql:8.4`          | —         | Base `evently`, volume `db_data`                            |
| `phpmyadmin` | `phpmyadmin:5`       | 8080      | Administration de la base (identifiants du `.env`)          |

- Les identifiants MySQL (`MYSQL_ROOT_PASSWORD`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`) sont définis dans le `.env` à la racine, jamais en dur dans `compose.yaml`.
- Le front appelle le back via le proxy Vite : toute requête vers `/api` est redirigée vers `API_URL` (`http://backend:8000` dans Docker, `http://127.0.0.1:8000` hors Docker).
- Le back se connecte à MySQL via `DATABASE_URL`, construite dans `compose.yaml` à partir des variables du `.env` racine (elle remplace la valeur par défaut de `backend/.env`), hôte `db`.

## Back (Symfony)

### Dépendances

- `symfony/framework-bundle`, `console`, `dotenv`, `runtime`, `yaml`, `flex` (7.4)
- `doctrine/orm`, `doctrine/doctrine-bundle`, `doctrine/doctrine-migrations-bundle`
- `symfony/security-bundle`, `form`, `validator`, `twig-bundle`
- `symfony/mime` : type MIME et extension réels des fichiers envoyés (médiathèque)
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
| `role`            | ManyToOne → `Role` | obligatoire (colonne `role_id`, clé étrangère) |

`Utilisateur` implémente `UserInterface` et `PasswordAuthenticatedUserInterface` : identifiant = `email`, `getPassword()` renvoie `motDePasse` (haché), `getRoles()` renvoie le `code` du `Role` relié (ex. `ROLE_ABONNE`).

**`Media`** — table `media` (médiathèque : images réutilisables dans les articles)

| Propriété         | Type                      | Contraintes                                                                 |
| ----------------- | ------------------------- | --------------------------------------------------------------------------- |
| `id`              | int                       | clé primaire, auto-incrément                                                |
| `nomOriginal`     | string(255)               | nom du fichier chez l'utilisateur (tronqué à 255 caractères)                |
| `nomFichier`      | string(100)               | unique (`UNIQ_MEDIA_NOM_FICHIER`) ; nom aléatoire du fichier sur le disque  |
| `typeMime`        | string(100)               | `image/jpeg`, `image/png` ou `image/webp`                                   |
| `taille`          | int                       | en octets                                                                   |
| `largeur`         | int, nullable             | en pixels                                                                   |
| `hauteur`         | int, nullable             | en pixels                                                                   |
| `texteAlternatif` | string(255)               | obligatoire (`NotBlank`), 255 caractères maximum                            |
| `titre`           | string(255), nullable     | 255 caractères maximum                                                      |
| `empreinte`       | string(64)                | SHA-256 du contenu, unique (`UNIQ_MEDIA_EMPREINTE`) : évite les doublons    |
| `dateAjout`       | DateTimeImmutable         | initialisée dans le constructeur                                            |
| `auteur`          | ManyToOne → `Utilisateur` | nullable (colonne `auteur_id`, clé étrangère)                               |

Relations : `Utilisateur` → `Role` (obligatoire) et `Media` → `Utilisateur` (facultative). Aucune relation inverse : `Role` et `Utilisateur` n'ont pas de collection.

### Migrations

| Version                 | Contenu                                                                                          |
| ----------------------- | ------------------------------------------------------------------------------------------------ |
| `Version20261110133246` | Création des tables `role` et `utilisateur`                                                      |
| `Version20261201175721` | Insertion des rôles `ROLE_ABONNE`, `ROLE_AUTEUR`, `ROLE_DESIGNER`, `ROLE_FOURNISSEUR`, `ROLE_ADMIN` |
| `Version20261201181238` | Ajout de `utilisateur.role_id` (clé étrangère vers `role`)                                       |
| `Version20261202150039` | Création de la table `media` (index uniques, clé étrangère `auteur_id`)                          |

### Sécurité et pages du back-office (Twig)

Firewall `main` : provider sur `Utilisateur::email`, authentification `form_login` avec CSRF, session par cookie.

| Route          | Nom               | Rôle                                                          | Accès       |
| -------------- | ----------------- | ------------------------------------------------------------- | ----------- |
| `/register`    | `app_register`    | Formulaire d'inscription (email, pseudo, mot de passe, CGU)   | public      |
| `/login`       | `app_login`       | Formulaire de connexion (affichage + traitement par le firewall) | public   |
| `/logout`      | `app_logout`      | Déconnexion (interceptée par le firewall) → `/login`          | —           |
| `/utilisateur` | `app_utilisateur` | Page d'accueil après connexion (JSON provisoire)              | `ROLE_ABONNE` |
| `/mediatheque` | `app_mediatheque` | Liste paginée (24 par page) des médias, avec formulaire d'ajout | `ROLE_AUTEUR` |
| `/mediatheque/ajouter` | `app_mediatheque_upload` | Envoi d'une image (POST, CSRF `media_upload`) → retour à la liste | `ROLE_AUTEUR` |
| `/mediatheque/{id}/modifier` | `app_mediatheque_edit` | Modification du texte alternatif et du titre (GET/POST, CSRF `media_edit_<id>`) | `ROLE_AUTEUR` |
| `/mediatheque/{id}/supprimer` | `app_mediatheque_delete` | Suppression d'un média (POST, CSRF `media_delete_<id>`) → retour à la liste | `ROLE_AUTEUR` |

Les pages `/mediatheque` sont du HTML simple sans CSS. Elles réutilisent `MediaUploader`, `MediaEditor` et `MediaNormalizer`, comme l'API. Les messages de succès et d'erreur passent par les messages flash. La suppression ne vérifie pas encore l'usage par un article (TODO).

Rôles : `ROLE_ADMIN` inclut `ROLE_AUTEUR`, `ROLE_DESIGNER` et `ROLE_FOURNISSEUR`, qui incluent chacun `ROLE_ABONNE` (`role_hierarchy` dans `security.yaml`). À l'inscription, `InitialRoleAssigner` donne `ROLE_ADMIN` au tout premier utilisateur et `ROLE_ABONNE` aux suivants.

### Routes d'API

Les routes sont déclarées par attributs `#[Route]` dans `src/Controller/Api/` et toutes préfixées par `/api` (préfixe attendu par le proxy Vite).

**Médiathèque** — `MediaController`. Routes publiques pour l'instant : l'authentification de l'API reste à définir.

| Méthode  | Route             | Nom                | Entrée                                                                                         | Réponses                                                                                   |
| -------- | ----------------- | ------------------ | ---------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| `GET`    | `/api/medias`      | `api_media_list`   | `?type=image` (facultatif), `?page=1` (24 médias par page, du plus récent au plus ancien)      | `200` `{ items: Media[], total, page }`                                                    |
| `GET`    | `/api/medias/{id}` | `api_media_show`   | —                                                                                              | `200` Media · `404`                                                                        |
| `POST`   | `/api/medias`      | `api_media_upload` | `multipart/form-data` : `fichier` (JPEG, PNG ou WebP, 2 Mo maximum), `texteAlternatif` (obligatoire), `titre` (facultatif) | `201` média créé · `200` fichier déjà présent (le média existant est renvoyé) · `422`      |
| `PATCH`  | `/api/medias/{id}` | `api_media_update` | JSON `{ "texteAlternatif"?: string, "titre"?: string \| null }` (seuls les champs présents changent) | `200` Media · `400` JSON invalide · `404` · `422`                                          |
| `DELETE` | `/api/medias/{id}` | `api_media_delete` | —                                                                                              | `204` · `404` (le `409` « média utilisé par un article » viendra avec l'entité `Article`)  |

Format d'un `Media` :

```json
{ "id": 12, "url": "/uploads/medias/a3f9…c1.webp", "nomOriginal": "affiche.webp",
  "typeMime": "image/webp", "taille": 184320, "largeur": 1200, "hauteur": 800,
  "texteAlternatif": "Affiche du festival", "titre": null, "dateAjout": "2026-12-02T10:00:00+00:00" }
```

Format des erreurs : `{ "error": "Média introuvable." }` pour `404` et `400`, `{ "errors": { "fichier": ["Format non autorisé (JPEG, PNG ou WebP uniquement)."] } }` pour `422` (tableau de messages par champ : `fichier`, `texteAlternatif`, `titre`).

Les images sont servies directement par le serveur web à l'adresse `url`. Le proxy Vite ne redirige que `/api` : pour afficher une image depuis le front en développement, il faudra y ajouter `/uploads`.

### Services

| Classe                  | Rôle                                                                                                                              |
| ----------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| `MediaStorage`          | Seule classe qui écrit et supprime les fichiers (dossier du paramètre `app.media_directory` = `public/uploads/medias`) ; nom aléatoire, URL publique |
| `MediaUploader`         | Valide le fichier (type réel vérifié sur le contenu, taille), évite les doublons via l'empreinte SHA-256, lit les dimensions, enregistre ; supprime le fichier si l'enregistrement échoue |
| `MediaUploadResult`     | Résultat de `MediaUploader::upload()` : le média et `created` (`true` → `201`, `false` → `200`)                                   |
| `MediaEditor`           | Modifie `texteAlternatif` et `titre` ; supprime un média (ligne en base, puis fichier)                                            |
| `MediaNormalizer`       | Transforme un `Media` en tableau JSON (format ci-dessus)                                                                          |
| `InitialRoleAssigner`   | Attribue le rôle initial à l'inscription                                                                                          |

`MediaInvalideException` (dans `src/Exception/`) porte les erreurs par champ ; le contrôleur la transforme en `422`. Pour accepter un nouveau format de fichier, modifier `MediaUploader::ALLOWED_MIME_TYPES`. La taille maximale (`MediaUploader::MAX_SIZE`, 2 Mo) ne doit pas dépasser `upload_max_filesize` de PHP, aujourd'hui à 2 Mo (valeur par défaut, le `Dockerfile` ne la change pas).

## Front (React)

### Dépendances

- `react`, `react-dom` (19)
- Dev : `vite`, `@vitejs/plugin-react`, `oxlint`

Tailwind CSS et Chart.js (stack imposée) ne sont pas encore installés.

### Composants

Aucun composant applicatif pour le moment : `App.jsx` contient encore le gabarit par défaut de Vite.

### Scripts

- `npm run dev` : serveur de développement
- `npm run build` : build de production dans `dist/`
- `npm run lint` : vérification avec oxlint

## Conventions de nommage (observées)

- **Langue** : les entités métier (classes, propriétés, tables) sont en français ; le reste du code est en anglais.
- **Entités** : nom de classe au singulier en PascalCase (`Utilisateur`, `Role`, `Media`), table au singulier en snake_case (`utilisateur`, `role`, `media`).
- **Propriétés** : camelCase (`dateInscription`), converties en snake_case en base.
- **Contraintes d'unicité** : `UNIQ_<TABLE>_<CHAMP>` en majuscules.
- **Repositories** : `<Entité>Repository` dans `src/Repository/`.
- **Setters** : retournent `static` pour permettre le chaînage.
- **Routes d'API** : contrôleurs dans `src/Controller/Api/`, noms de route `api_<ressource>_<action>`, URL au pluriel (`/api/medias`).
- **Services** : classes dans `src/Service/` préfixées par l'entité qu'elles traitent (`MediaUploader`, `MediaStorage`…), sans configuration dans `services.yaml` (autowiring) sauf pour un paramètre (`app.media_directory`).
