
# Examen CDA 2026 - Symfony / Vue


L'examen porte sur une application style Reddit.
Les entités vous sont déjà créées avec les données fictives pour celles-ci.


## Entités - Dictionnaire de données


### Vue d'ensemble des entités


| Entité | Rôle fonctionnel                                                              |
|--------|-------------------------------------------------------------------------------|
| `user` | Représente un utilisateur de la plateforme                                    |
| `category` | Thématique des topics avec système de hiérarchie                              |
| `topic` | Publication principale créée par un utilisateur (équivalent d'un post Reddit) |
| `comment` | Réponses à un topic, avec possibilité de répondre à un autre commentaire      |
| `favorite` | Mémorise les topics mis en favoris par un utilisateur                         |
| `vote` | Enregistre le vote (positif ou négatif) d'un utilisateur sur un commentaire   |


### Table `user`


| Colonne | Type | Contrainte | Description |
|---------|------|------------|-------------|
| `id` | `INT` | PK, AUTO_INCREMENT | Identifiant unique de l'utilisateur |
| `email` | `VARCHAR(180)` | NOT NULL, UNIQUE | Adresse e-mail de connexion, doit être unique |
| `roles` | `LONGTEXT` (JSON) | NOT NULL | Tableau JSON des rôles (ex: `["ROLE_USER"]`, `["ROLE_ADMIN"]`) — contrôle les droits d'accès |
| `password` | `VARCHAR(255)` | NOT NULL | Mot de passe hashé (ne jamais stocker en clair) |
| `nickname` | `VARCHAR(164)` | NOT NULL | Pseudo affiché publiquement sur la plateforme |
| `picture` | `VARCHAR(255)` | NULL autorisé | Chemin ou URL vers la photo de profil (optionnel) |
| `birth_at` | `DATETIME` | NULL autorisé | Date de naissance de l'utilisateur (optionnel) |


### Table `category`


| Colonne | Type | Contrainte | Description |
|---------|------|------------|-------------|
| `id` | `INT` | PK, AUTO_INCREMENT | Identifiant unique de la catégorie |
| `name` | `VARCHAR(164)` | NOT NULL | Nom affiché de la catégorie |
| `parent_id` | `INT` | FK → `category.id`, NULL autorisé | Référence vers la catégorie parente (auto-jointure). `NULL` si c'est une catégorie racine |


### Table `topic`


| Colonne | Type | Contrainte | Description |
|---------|------|------------|-------------|
| `id` | `INT` | PK, AUTO_INCREMENT | Identifiant unique du topic |
| `title` | `VARCHAR(180)` | NOT NULL | Titre du topic, affiché dans les listes |
| `content` | `LONGTEXT` | NOT NULL | Corps du texte du topic |
| `created_at` | `DATETIME` | NOT NULL | Date et heure de création |
| `updated_at` | `DATETIME` | NULL autorisé | Date et heure de dernière modification (`NULL` si jamais modifié) |
| `author_id` | `INT` | FK → `user.id`, NOT NULL | Identifiant de l'utilisateur qui a créé le topic |
| `category_id` | `INT` | FK → `category.id`, NOT NULL | Catégorie à laquelle appartient le topic |
| `picture` | `VARCHAR(255)` | NULL autorisé | Image optionnelle associée au topic (chemin ou URL) |


### Table `comment`


| Colonne | Type | Contrainte | Description |
|---------|------|------------|-------------|
| `id` | `INT` | PK, AUTO_INCREMENT | Identifiant unique du commentaire |
| `content` | `LONGTEXT` | NOT NULL | Contenu textuel du commentaire |
| `created_at` | `DATETIME` | NOT NULL | Date et heure de création |
| `updated_at` | `DATETIME` | NULL autorisé | Date et heure de dernière modification (`NULL` si jamais modifié) |
| `author_id` | `INT` | FK → `user.id`, NOT NULL | Utilisateur qui a posté le commentaire |
| `topic_id` | `INT` | FK → `topic.id`, NOT NULL | Topic auquel appartient le commentaire |
| `parent_id` | `INT` | FK → `comment.id`, NULL autorisé | Commentaire parent en cas de réponse imbriquée. `NULL` si c'est un commentaire de premier niveau |


### Table `favorite`


| Colonne | Type | Contrainte | Description |
|---------|------|------------|-------------|
| `id` | `INT` | PK, AUTO_INCREMENT | Identifiant unique du favori |
| `created_at` | `DATETIME` | NOT NULL | Date et heure à laquelle le favori a été ajouté |
| `topic_id` | `INT` | FK → `topic.id`, NOT NULL | Topic mis en favori |
| `user_id` | `INT` | FK → `user.id`, NOT NULL | Utilisateur ayant mis ce topic en favori |

> Un même utilisateur ne devrait pas pouvoir mettre le même topic en favori deux fois (contrainte à gérer côté applicatif ou par un index UNIQUE composite sur `(user_id, topic_id)`).


### Table `vote`


| Colonne | Type | Contrainte | Description |
|---------|------|------------|-------------|
| `id` | `INT` | PK, AUTO_INCREMENT | Identifiant unique du vote |
| `value` | `SMALLINT` | NOT NULL | Valeur du vote : `1` (upvote) ou `-1` (downvote) |
| `created_at` | `DATETIME` | NOT NULL | Date et heure du vote |
| `author_id` | `INT` | FK → `user.id`, NOT NULL | Utilisateur ayant voté |
| `comment_id` | `INT` | FK → `comment.id`, NOT NULL | Commentaire concerné par le vote |

> Un utilisateur ne devrait voter qu'une seule fois par commentaire (contrainte à gérer applicativement ou via un index UNIQUE composite sur `(author_id, comment_id)`).


## Lancement du projet


Tout le projet est dockerisé, la stack technique est la suivante :
- Symfony 7.4.12
- PHP 8.5
- Node 22
- MariaDB
- Bootstrap, Vue.js sont déjà installés

Un `Makefile` existe pour simplifier le lancement du projet :
- `make init` : construit les conteneurs Docker, créer et alimente la base de données
- `make db-reset` : si vous devez réinitialiser votre BDD rapidement
- `make db` : créer et alimente la base de données (utilisé via le init)
- `make up` : créer les conteneurs Docker
- `make up-build` : créer et construit les conteneurs Docker (utilisé via le init)
- `make down` : coupe les conteneurs Docker
- `make php` : entre le conteneur PHP (pour lancer les commandes Symfony)
- `make node` : entre le conteneur NODE (pour lancer le `npm run watch`)
- `make l-node` : affiche les logs du conteneur node
- `make panther-test` : lance les tests PHPUnit et ouvre Chrome pendant les tests Panther. Sous WSL, WSLg doit être actif et `DISPLAY` défini. Utilisez `ARGS="chemin/du/test"` pour cibler un test.
- `make panther-test-headless` : lance la même suite sans fenêtre Chrome, comme en CI.
- `make test-db` : crée si nécessaire la base de test séparée et applique ses migrations, sans réinitialiser les données existantes. Lancez cette commande avant `make panther-test`.

Les tests PHPUnit comprennent des tests unitaires PHP et des tests de parcours avec Panther/Selenium. Les pages de navigateur sont regroupées dans `tests/Page` et utilisent des attentes explicites. En cas d'échec d'un test navigateur, Panther enregistre une capture dans `var/error-screenshots` et Allure l'ajoute au test concerné. Les résultats Allure sont écrits dans `var/allure-results`. Pour construire et consulter le rapport HTML avec Docker :

```bash
docker build -f docker/Dockerfile --target allure -t hesias-allure .
docker run --rm -v "$PWD:/work" hesias-allure generate var/allure-results -o var/allure-report --clean
```

Le rapport est disponible dans `var/allure-report/index.html`. Les résultats s'accumulent entre les exécutions : utilisez un répertoire de résultats vide pour obtenir uniquement le dernier lancement.

La CI exécute les contrôles et les tests dans Docker, conserve les résultats et les captures comme artefact, puis publie le rapport sur GitHub Pages depuis `main`. Dans les paramètres GitHub Pages du dépôt, sélectionner **GitHub Actions** comme source de publication. Les rapports publiés sur Pages peuvent être publics ; ne pas y inclure de données sensibles.

Un audit axe-core distinct analyse la page de connexion et génère un rapport HTML, sans ajouter ses résultats à Allure. Pour l'exécuter après installation des dépendances et préparation de la base de test :

```bash
docker compose -f compose.yaml -f docker/compose.panther.yaml run --rm --no-deps -T php php bin/phpunit -c accessibility/phpunit.xml
docker compose run --rm --no-deps -T node node accessibility/report.cjs
```

Le rapport est disponible dans `var/axe-core-html-report/index.html` et, après publication, sous `axe-core-html-report/` à partir de l'adresse GitHub Pages d'Allure. Les violations apparaissent dans le rapport sans faire échouer l'audit ; une erreur d'exécution fait échouer la CI.


Les conteneurs PHP et Node utilisent automatiquement votre UID/GID (`id -u` / `id -g`) via le `Makefile`. Si vous lancez `docker compose` directement, exportez-les avant : `export USER_ID=$(id -u) GROUP_ID=$(id -g)`

Une fois le projet cloné, `make init` devrait suffir pour lancer le projet.


Vous pouvez accéder au PHPMyAdmin via l'URL : http://localhost:8080/index.php?route=/database/structure&db=exam

Le projet intègre directement un server Caddy, une fois le conteneur Docker lancé, vous pouvez accéder à l'application via l'URL : https://localhost:8443/

Les mots de passe de tous les utilisateurs sont : `123`


## Travail demandé


**Tout n'est pas à faire, choisissez les sujets que vous souhaitez aborder !**

**Vous êtes libre d'utiliser Vue.js où vous le jugez nécessaire**

**Il y a des points sur Vue.js, si vous n'en faites pas du tout, vous perdrez forcément des points sur le total**


### 1. Slugs


Les entités n'ont pas de `slug`, il faudrait les ajouter sur les entités : 
- `topic` : basé sur le title
- `category` : basé sur le name


Une fois qu'ils sont ajoutés, il faut automatiser leur génération.


Prévoir une commande Symfony qui permets de les générer pour les données existantes.


### 2. createdAt & updatedAt


Les entités :
- `user` : createdAt
- `vote` : createdAt
- `favorite` : createdAt
- `topic` : createdAt, updatedAt
- `comment` : createdAt, updatedAt

Il faut automatiser la génération de ces propriétés pour les entités concernés.


### 3. Page Home


Faire une home avec les derniers topics créés.

Deux solutions ici : 
- Afficher les topics paginés via Symfony & Twig, on affichera 10 topics par page
- Afficher les topics paginés via Symfony & Vue, on affichera 10 topics par page

Ajoutez la possibilité de pouvoir mettre le topic en favoris, si un utilisateur est connecté.


### 4. Page détail `Topic`


Faire une page de détail d'un Topic, où l'on affichera les commentaires de celui-ci.

Deux solutions ici :
- Afficher les le topic et les messages du topic en Twig, on affiche le message principal et s'il a des réponses on utilisera un "accordion" de Bootstrap pour ouvrir les réponses.
- Afficher les le topic et les messages du topic en Vue, on affiche le message principal et s'il a des réponses on utilisera un "accordion" de Bootstrap pour ouvrir les réponses.

Les `Comment` doivent s'afficher du plus récent au plus vieux

Pour chaque commentaire, afficher la somme de ses votes positifs et négatif (utiliser un Filtre Twig ou... je ne sais pas !)


### 5. Faire une commande Symfony


Créer une commande Symfony qui créer un utilisateur admin, s'il n'existe pas déjà.

L'email à utiliser est : "admin@redditish.com"

Le mot de passe est : "12345"


### 6. Utiliser les chaînes de traduction


Utiliser au maximum les "translations" de Symfony, pour tous les cas possibles.


### 7. Faire un formulaire de connexion


Ajouter un lien dans la "navbar", il doit se baser sur l'email de l'utilisateur. 


Une fois connecté, l'utilisateur est redirigé vers la "home".


### 8. Permettre l'ajout d'un `Topic`


Si un utilisateur est connecté, alors il peut créer un topic, on lui demandera de sélectionner la catégorie manuellement pour simplifier.

La création d'un `Topic` demande les données suivantes :
- title
- content
- category
- image (URL de l'image classique ou uploader, si vous le souhaitez)

Une fois le topic créé, on redirige l'utilisateur vers la home

Ajouter un lien dans la navbar pour accéder au formulaire de création du Topic.

### 9. Permettre l'ajout d'un `Commment`


Si un utilisateur est connecté, sur la vue d'un `Topic`

La création d'un `Commment` demande la donnée suivante :
- content

Une fois le message créé, on redirige l'utilisateur sur le `Topic` courant

On peut envisaer que ce commentaire est aussi une réponse à un autre commentaire...


### 10. Sur la page de détail d'un `Topic`...


Ajoutez la possibilité de pouvoir voter sur un commentaire, si un utilisateur est connecté.
De la même manière que ça a été fait sur la home (Vue ?)



