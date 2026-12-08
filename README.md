# Lancer le projet en local

## Prérequis

- PHP 8.2 à 8.4 en ligne de commande, avec les extensions `pdo_sqlite`, `json` et `session`.
- Composer 2.
- `sqlite3` pour initialiser ou mettre à jour la base locale.

Vérifiez la version utilisée avec `php -v`. Avec PHP 8.5, la configuration SQLite actuelle provoque une erreur à l’ouverture de la page de connexion.

## Préparer l’application

Depuis la racine du dépôt, installez les dépendances et générez l’autochargement PHP.

```sh
cd transport
composer install --optimize-autoloader
```

PHP exécute directement les fichiers du projet après cette préparation.

La configuration utilise `sql/tasky.db` depuis le dossier `transport`. PHP doit pouvoir écrire dans le fichier et dans le dossier `sql`. Pour une première installation, créez la base avec les données de démonstration.

```sh
sqlite3 -bail sql/tasky.db < sql/schema.sql
sqlite3 -bail sql/tasky.db < sql/seed.sql
```

Si vous avez déjà une base issue de la version précédente, sauvegardez-la et appliquez cette migration une seule fois. Renseignez ensuite les capacités dans le formulaire d’édition des véhicules du back-office.

```sh
sqlite3 sql/tasky.db ".backup 'tasky-avant-reservations.db'"
sqlite3 -bail sql/tasky.db < sql/migrate-reservations.sql
```

## Démarrer le serveur

Depuis le dossier `transport`, exécutez la commande suivante.

```sh
composer start
```

Ouvrez [la page d’accueil](http://localhost:8000/).

Pour tester le parcours client, utilisez le numéro `0300000001` et le mot de passe `test`. Le compte de démonstration du back-office utilise `admin@example.com` et `Admin123!`. [Connexion au back-office](http://localhost:8000/backoffice/login)

Pour arrêter le serveur, appuyez sur `Ctrl+C` dans le terminal.
