# Suivi — TP Webservices REST avec versions

**Binôme** : 3915, 4171
**Classe / promotion** : P18B
**Dépôt Git** : https://github.com/NoahAndria/Besoin_Fondamentaux.git

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé                         | Statut  | Temps passé (min) | Commit (hash court) |
| ------ | -------------------------------- | ------- | ----------------- | ------------------- |
| 0      | Préparation                      | Fait    | 10 min            |                     |
| 1      | Isoler le modèle                 | Fait    | 45 min            |                     |
| 2      | Première route API v1            | Fait    | 15 min            |                     |
| 3      | Codes HTTP et erreurs JSON       | Fait    | 30 min            |                     |
| 4      | POST, PUT, DELETE                | Fait    | 30 min            |                     |
| 5      | Validation et format d'erreur v1 | À faire |                   |                     |
| 6      | Pourquoi versionner (exercice)   | À faire |                   |                     |
| 7      | Version 2                        | À faire |                   |                     |
| 8      | Dépréciation de la v1            | À faire |                   |                     |
| 9      | Documentation                    | À faire |                   |                     |
| 10     | Facultatif                       | À faire |                   |                     |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
curl -i http://localhost:8000/api/v1/reservations

HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:33:05 GMT
Connection: close
X-Powered-By: PHP/8.3.37
Set-Cookie: tracy-session=8370da9bfa; expires=Wed, 15 Dec 2027 14:33:05 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=butj11ocposmpkne20cdd58654; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

[{"id":1,"id_reserveur":1,"id_depart":1,"nombre_places":1,"dateReservation":"2026-12-15 10:44:07","statut":"envoye"},{"id":2,"id_reserveur":2,"id_depart":1,"nombre_places":1,"dateReservation":"2026-12-15 10:44:07","statut":"envoye"},{"id":3,"id_reserveur":3,"id_depart":3,"nombre_places":1,"dateReservation":"2026-12-15 10:44:07","statut":"envoye"},{"id":4,"id_reserveur":2,"id_depart":3,"nombre_places":22,"dateReservation":"2027-12-15 10:00:00","statut":"envoye"},{"id":5,"id_reserveur":2,"id_depart":3,"nombre_places":22,"dateReservation":"2027-12-15 10:00:00","statut":"envoye"}]%          
```

### Partie 3 — 404 JSON

```
curl -i http://localhost:8000/api/v1/reservations/9999

HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:33:32 GMT
Connection: close
X-Powered-By: PHP/8.3.37
Set-Cookie: tracy-session=d882baded5; expires=Wed, 15 Dec 2027 14:33:32 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=3l8qjs6iajgv4hjakisl1s4797; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"error":"R\u00e9servation introuvable"}%
```

### Partie 4 — POST / PUT / DELETE

```
curl -i -X POST http://localhost:8000/api/v1/reservations \
  -H "Content-Type: application/json" \
  -d '{"id_reserveur":2,"id_depart":3,"nombre_places":22,"dateReservation":"2027-12-15 10:00:00"}'


curl -i -X PUT http://localhost:8000/api/v1/reservations/6 \
  -H "Content-Type: application/json" \
  -d '{"nombre_places":18,"statut":"annule"}'


curl -i -X DELETE http://localhost:8000/api/v1/reservations/6

HTTP/1.1 201 Created
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:34:16 GMT
Connection: close
X-Powered-By: PHP/8.3.37
Set-Cookie: tracy-session=1c91d91c95; expires=Wed, 15 Dec 2027 14:34:16 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=h2u3o6gb68hfqbehm28dcm1vja; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Location: /api/v1/commandes/6
Content-Type: application/json

{"id":6,"id_reserveur":2,"id_depart":3,"nombre_places":22,"dateReservation":"2027-12-15 10:00:00","statut":"envoye"}HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:34:16 GMT
Connection: close
X-Powered-By: PHP/8.3.37
Set-Cookie: tracy-session=ac02d7daf1; expires=Wed, 15 Dec 2027 14:34:16 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=vfpo8eed9ufp6an557c9kfsoth; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json
DELETE

1 204 No Content
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:34:16 GMT
Connection: close
X-Powered-By: PHP/8.3.37
Set-Cookie: tracy-session=d6ef531dce; expires=Wed, 15 Dec 2027 14:34:16 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=aamrobbhshnfrhb705de8d9u7e; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-type: text/html; charset=UTF-8
```

### Partie 5 — Validation (400)

```
curl -i -X POST http://localhost:8000/api/v1/reservations \
  -H "Content-Type: application/json" \
  -d '{"id_reserveur":99,"id_depart":3,"nombre_places":22,"dateReservation":"2027-12-15 10:00:00"}'

HTTP/1.1 400 Bad Request
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:36:53 GMT
Connection: close
X-Powered-By: PHP/8.3.37
Set-Cookie: tracy-session=f17035e17b; expires=Wed, 15 Dec 2027 14:36:53 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: PHPSESSID=c8m7geupdo9ssub4jcus4jhe6h; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"error":"Donn\u00e9es de r\u00e9servation invalides"}% 
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | sera non utilise par le client, ne change pas le reste qu'il fetch |
| 2 | Renommer `date_cmd` en `date_commande` | cassant | colonne differente attendue par le client|
| 3 | Passer `montant` à un objet `{valeur, devise}` |cassant | format de donnee different attendue par le client|
| 4 | Ajouter le paramètre facultatif `?statut=` | compatible | donnee facultative ajoutee  |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | | |
| 6 | Renvoyer 404 au lieu d'une liste vide | | |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

L'API ne renvoie rien. Non, ce n'est pas du JSON valide.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce qu'on manipule les mêmes données mais d'une autre façon.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans la fonction validerDonnees des modeles.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé              | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
| ------------------------ | ----------------------------------------------- | --------------------------- |
| Liste                    |                                                 |                             |
| Un élément               |                                                 |                             |
| Élément inexistant (404) |                                                 |                             |
| Création                 |                                                 |                             |
| Validation (400)         |                                                 |                             |
| Suppression              |                                                 |                             |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
| ------ | ---------- | --------------------------------------------- |
|        |            |                                               |
|        |            |                                               |
|        |            |                                               |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
| ------ | -------------------------------- | -------------------------------------- |
|        |                                  |                                        |
|        |                                  |                                        |

---

## 9. Bilan

**Trois notions retenues :**

1. Versioning des API
2. Déprécation
3. Utilisation des Model

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


