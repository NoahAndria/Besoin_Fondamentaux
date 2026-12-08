barre de navigation

Tri et recherche filtre
Tableau de bord: total reservation, reservations du jour, chiffres d'affaire
Bread Crumbs
Jeton double envoi

Suppression logique 
- taches
- circuit
- vehicule

Existence d'une page "récemment supprimés"

Profil user: modif mdp en saisissant l'ancien et en tapant 2  fois le nouveau, mail, et telephone

Old values sur les formulaires en cas d'erreur
Message d'erreur pres du champ concerne
Validation cote serveur
Indicateur de chargement

Pour les entités suivantes, leur suppression doit être logique plûtot que definitive. Alors pour ces tables, ajouter une colonne deleted_at pour suivre les suppressions.
Alors, les supprimer ne supprime pas une ligne dans la table correspondante, la valeur de la colonne deleted_at devient juste now.
- taches
- circuits
- vehicules

Une page "récemment supprimée" doit exister où on peut revenir en arrière et remettre les valeurs supprimés. La valeur deleted_at devient vide dco.

Sur les pages clients, ajouter un lien profil et une page profil où on voit le détail du profil. On peut modifier le telephone et le nom, donc il y a des champs remplis avec le nom et le telephone actuels avec un bouton sauvegarder.
Il y a aussi un bouton ou un lien changer de mot de passe, qui mene sur une page de changement de mot de passe.
Il faut confirmer l'ancien mot de passe et confirmer le nouveau à double tour.

Sur les formulaires côté client, ajouter un message d'erreur clair à chaque champ concerné en cas d'erreur. 
Les formulaires sont validés côté serveur aussi bien qu'ils sont protégés côté client, et c'est au serveur qu'on récupère les messages d'erreur.

Always ask for context in case manque de contexte.