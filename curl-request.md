curl -i "http://localhost:8000/api/v1/reservations"
curl -i "http://localhost:8000/api/v1/reservations/1"

curl -i -X POST "http://localhost:8000/api/v1/reservations" \
  -H "Content-Type: application/json" \
  -d '{
    "id_reserveur": 1,
    "id_depart": 1,
    "nombre_places": 2,
    "dateReservation": "2026-12-18 10:00:00"
  }'

  curl -i -X PUT "http://localhost:8000/api/v1/reservations/1" \
  -H "Content-Type: application/json" \
  -d '{"nombre_places": 3}'

# V2 : liste paginée (page 1, limite 10 par défaut)
curl -i "http://localhost:8000/api/v2/reservations"

# Filtre et pagination ; statuts disponibles : envoye, annule
curl -i "http://localhost:8000/api/v2/reservations?statut=envoye&page=1&limite=2"
curl -i "http://localhost:8000/api/v2/reservations?page=2&limite=2"

# Erreur VALIDATION structurée (HTTP 400)
curl -i "http://localhost:8000/api/v2/reservations?page=0"

# Test isolé, depuis le dossier transport
# php -d zend.assertions=1 -d assert.exception=1 tests/api-v2.php

curl -i "http://localhost:8000/api/v2/reservations?statut=envoye&page=1&limite=10"