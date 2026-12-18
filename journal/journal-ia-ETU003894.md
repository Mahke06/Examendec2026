# Journal d'usage de l'IA individuel

**Nom et prénom :** RABEMANANJARA Samimanantsoa Jonathan
**Numéro étudiant :** ETU003894
**Binôme avec :** ANDRIANTSEHENO Ny Mahefa Kenny (ETU4013)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 12h12 | Copilot, Autocompletion | Condition de chevauchement de deux périodes | gardée | n/a | relecture | `44324fc` |
| 2 | 13h06 | ChatGPT, luna 6 | Verifie si ces validations sont bonnes| gardee| n/a| relecture | `4ce1339` |
| 3 | 13h40 | ChatGPT, luna 6 | Deplacer les fonctions d'annulation et de penalite dans un nouveau fichier | gardée | n/a | relecture | 7e3d11b |
| 4 | 15h00 | ChatGPT luna 6 | Créer et vérifier `concurrence.php` pour R15 | modifiée | Utilisation de deux connexions et d’une base temporaire ; dates séparées pour les deux scénarios | `php concurrence.php` : doublon sans verrou, seconde demande refusée avec `BEGIN IMMEDIATE` | `632d86a` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
