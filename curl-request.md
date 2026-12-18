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