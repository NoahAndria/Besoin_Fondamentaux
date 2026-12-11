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

`schema.sql` initialise une base neuve complète, avec le journal `AuditLog`, le statut des réservations et les colonnes `deleted_at` des tâches, circuits et véhicules.

Pour ajouter le journal à une base existante, exécutez depuis le dossier `transport` :

```sh
sqlite3 -bail sql/tasky.db < sql/Audit-log.sql
```

Le journal enregistre les échecs de connexion client (`LOGIN_USER_FAILED`, cible `CLIENT`) et back-office (`LOGIN_BACKOFFICE_FAILED`, cible `USER`), y compris les champs invalides et les comptes inactifs. Les requêtes refusées pour un jeton CSRF invalide ne sont pas journalisées. L'acteur et l'identifiant cible restent `NULL` pour ces échecs. L'activation ou désactivation d'un utilisateur via `/admin/users/{id}/toggle-active` enregistre `STATUS_CHANGED`, l'identifiant de l'administrateur connecté et la cible `USER` avec l'identifiant de l'utilisateur modifié. La modification et son entrée d'audit sont enregistrées dans la même transaction. Les annulations de réservation ne sont pas journalisées. Les identifiants du journal et ses dates UTC sont générés par SQLite.

Les administrateurs disposent du lien **Journal d’audit** dans le back-office (`/admin/journal`). Cette page affiche les entrées par pages de 10, de la plus récente à la plus ancienne, sans la colonne d'identifiant du journal. Un filtre par type d’action et deux dates permettent de limiter les résultats ; les deux dates sont incluses et suivent les jours UTC. Chaque borne peut être laissée vide. Les filtres se combinent et sont conservés dans les liens Précédent/Suivant. Appliquer les filtres revient à la première page. Les autres comptes n'y ont pas accès.

Pour une base utilisant déjà `reservation.id_depart` mais sans colonne `statut`, sauvegardez-la puis ajoutez cette colonne une seule fois. Les réservations existantes prendront le statut `envoye`.

```sh
sqlite3 sql/tasky.db ".backup 'tasky-avant-reservations.db'"
sqlite3 -bail sql/tasky.db "ALTER TABLE reservation ADD COLUMN statut TEXT NOT NULL DEFAULT 'envoye' CHECK (statut IN ('envoye', 'annule'));"
```

Si votre base existante ne contient pas encore la colonne `deleted_at` dans les tâches, circuits et véhicules, exécutez cette migration une seule fois depuis le dossier `transport`.

```sh
sqlite3 sql/tasky.db ".backup 'tasky-avant-suppressions.db'"
sqlite3 -bail sql/tasky.db < sql/migrate-deleted-at.sql
```

Si la base existante utilise encore le numéro de téléphone pour la connexion client, appliquez cette migration une fois depuis le dossier `transport`.

```sh
sqlite3 sql/tasky.db ".backup 'tasky-avant-connexion-mail.db'"
sqlite3 -bail sql/tasky.db < sql/migrate-client-password-reset.sql
```

La migration renseigne les e-mails des comptes de démonstration. Pour un autre compte existant, un administrateur renseigne son adresse e-mail dans **Clients → Modifier** avant la prochaine connexion.

## Démarrer le serveur

Depuis le dossier `transport`, exécutez la commande suivante.

```sh
php -S localhost:8080 -t public
```

Ouvrez [la page d’accueil](http://localhost:8080/).

Pour tester le parcours client, utilisez `client1@example.com` et le mot de passe `test`. Le compte de démonstration du back-office utilise `admin@example.com` et `Admin123!`. [Connexion au back-office](http://localhost:8080/backoffice/login)

Pour tester **Mot de passe oublié**, soumettez l’e-mail de démonstration puis ouvrez le fichier local `inbox-simulation/client1examplecom.html` dans votre navigateur. PHP doit pouvoir écrire dans `inbox-simulation`. Si le serveur est accessible sur une adresse autre que `localhost`, définissez `TRANSPORT_BASE_URL` avant de le lancer.

Pour arrêter le serveur, appuyez sur `Ctrl+C` dans le terminal.
