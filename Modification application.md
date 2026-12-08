Bus  / Taxi br ()

Client(
id
nom
tel
mdphash 
)

Reservation(
	id
	 idReserveur references client
	Vehicule 
	Circuit (ex : Tana -> Majunga)
	 dateReservation
)

Circuit(
id
label
duree estimee
prix
)

Vehicule(
id
Immatriculation
Marque
idCategorie ?
wifi (boolean)
disponible(boolean)
)

Marque(
id
libelle
)

Categorie( (Prenium, Simple...)
id
label
)

CircuitVehicule(
id
idVehicule
idCircuit
Depart (date et heure )
)


Liste des taches a faire :

- Deplacer le backoffice login
- Login / sign up client
- Liste des vehicules disponible
- Asiana filtre
- Fiche vehicule
- Faire une reservation : choisir le circuit puis choisir un vehicule rattache a ce circuit
- CRUD circuit
- Relier avec le back office la liste des taches 
