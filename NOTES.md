# Notes du binôme

**Binôme :** RABEMANANJARA Samimanantsoa Jonathan et ANDRIANTSEHENO Ny Mahefa Kenny
**Groupe / classe :** P18B

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | R1, R2, R3, R4| - |
| 2 | - | R5 , R6, R7, R8, R9, R10, R11, R12|
| 3 | R13, R14, R15 | - |

## Architecture choisie
- `Sejour` : valide la demande, vérifie la disponibilité et prépare le devis.
- `Tarif` : calcule les saisons, les prix par nuit, les remises, la taxe et l’acompte.
- `Clients` : compte les séjours terminés d’un client à partir de son courriel et de la date du jour.
- `Annulation` : calcule les pénalités et remboursements, puis annule la réservation sans supprimer sa ligne.
- `Reservation` : refait les contrôles et enregistre la réservation dans une transaction SQLite verrouillée.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Date impossible, par exemple 2027-02-30 | Refuser la demande avec un message sur les dates invalides. | Envoyer une requête POST à `/devis` avec cette date, car le champ HTML `date` ne permet pas de la saisir. |
| 2 | R2 | Nouvelle arrivée le jour du départ précédent : Ylang du 16 au 18 janvier 2027 | Accepter : les séjours n'ont aucune nuit en commun. | Envoyer cette demande à `/devis` avec le jour simulé 2026-12-18. |
| 3 | R2 | Ylang du 13 au 15 janvier 2027, en conflit avec les séjours de démonstration | Refuser : au moins une nuit est déjà réservée. | Envoyer cette demande à `/devis` avec le jour simulé 2026-12-18. |
| 4 | R3 | Ylang, 2 adultes et 1 enfant | Refuser : il faut 3 places, mais Ylang n'en a que 2. | Envoyer cette demande à `/devis` et lire le refus de capacité. |
| 5 | R4 | Séjour de 30 nuits, puis comparaison avec un séjour de 31 nuits | Accepter 30 nuits et refuser 31 nuits. | Envoyer les deux demandes à `/devis` sur des dates libres, avec un bungalow de capacité suffisante. |
| 6 | R4 | Demande avec zéro adulte | Refuser la demande. | Envoyer une demande à `/devis` avec `adultes=0`. |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. les 2 periodes arrivee1 et depart1 et arrivee2 et depart2 se chevauchent si :
  - arrivee1 < depart2 et arrivee2 < depart1


2. Un bungalow peut etre libere le matin et accueillir de nouveaux clients ce meme jour. Par exemple, les premiers clients partent a 10 h et les suivants arrivent a 15 h


3. Dans C, les deux remises sont applicables, mais elles ne se cumulent pas : la duree de 10 % l'emporte sur la fidelite de 8 %. Dans E, la fidelite n'est pas applicable selon R9, car le sejour contient une nuit de haute saison ; son taux vaut donc 0 %.


4. La taxe a une limite aux 7 premieres nuits : 2 000 × 2 adultes × min(14, 7) = 28 000 Ar. apres il y a plus de taxe.
   

5. - Pour une arrivee le 14 juillet, hors haute saison, une annulation 13 jours avant correspond au palier 7 a 13 jours : penalite de 30 %.
   -  Pour une arrivee le 15 juillet, en haute saison, les seuils sont doubles ; 13 jours tombe dans le palier 4 a 13 jours : penalite de 70 %. 



6. 


7. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
