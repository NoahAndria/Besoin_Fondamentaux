# Lancer le projet en local

## Prérequis

- PHP 8.2 à 8.4 en ligne de commande, avec les extensions `pdo_sqlite`, `json` et `session`.
- Composer 2.

Vérifiez la version utilisée avec `php -v`. Avec PHP 8.5, la configuration SQLite actuelle provoque une erreur à l’ouverture de la page de connexion.

## Préparer l’application

La configuration fournie utilise la base SQLite `tasky/sql/tasky.db`. Le fichier et son dossier doivent être accessibles en écriture à PHP.

## Démarrer le serveur

Depuis le dossier `transport`, exécutez la commande suivante.

```sh
    php -S localhost:8000 -t public
```

Ouvrez [la page de connexion](http://localhost:8000/).

Pour vous connecter avec le compte de démonstration, utilisez `admin@example.com` et le mot de passe `Admin123!`.

Pour arrêter le serveur, appuyez sur `Ctrl+C` dans le terminal.
