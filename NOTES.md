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
| 14 jours ou plus (28 ou plus) | 0 % | 0 % |
| De 7 à 13 jours (de 14 à 27) | 30 % | 30 % |
| De 2 à 6 jours (de 4 à 13) | 70 % | 70 % |
| 0 ou 1 jour (0 à 3), ou arrivée dépassée | 100 % | 100 % |

## Réponses aux questions

1. Deux séjours se chevauchent quand chacun commence avant la fin de l'autre : `arrivee1 < depart2` et `arrivee2 < depart1`. Si le premier départ est le même jour que la deuxième arrivée, ils ne se chevauchent pas.

2. Le jour du départ n'est pas une nuit réservée. Le bungalow peut donc être occupé par un nouveau client le jour même du départ du précédent.

3. Dans l'exemple C, les remises de durée et de fidélité s'appliquent toutes les deux, mais on garde seulement la plus forte : 10 % pour la durée. Dans l'exemple E, la remise de fidélité ne s'applique pas, car le séjour contient une nuit de haute saison.

4. La taxe est due seulement sur les 7 premières nuits : `2 000 × 2 adultes × 7 nuits = 28 000 Ar`. Il n'y a pas de taxe pour les nuits suivantes.

5. Le 14 juillet n'est pas en haute saison : 13 jours avant l'arrivée donne une pénalité de 30 %. Le 15 juillet est en haute saison : les seuils sont doublés, donc 13 jours donne une pénalité de 70 %.

6. Supprimer la réservation ferait perdre son historique. La gérante ne verrait plus, par exemple, le montant versé ni la pénalité et le remboursement. Le code garde donc la ligne et change son statut en `ANNULEE`.

7. Sans verrou : A vérifie la disponibilité → B vérifie la disponibilité → A insère → B insère aussi. Les deux réservations passent. Avec `BEGIN IMMEDIATE`, A verrouille la base avant de vérifier et d'insérer. B ne peut pas faire sa réservation pendant ce verrou ; sa demande est refusée au lieu de créer un doublon.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
`Symptôme` : le même bungalow pouvait être réservé deux fois.
`Cause` : la disponibilité était vérifiée avant la transaction.
`Correction` : la vérification et l’insertion sont maintenant faites après BEGIN IMMEDIATE.
