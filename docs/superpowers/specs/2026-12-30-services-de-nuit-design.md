# Services de nuit au planning

Conception validée le 30 décembre 2026.

## But

Planifier le fournil : un service peut commencer à 22:00 et finir le lendemain matin,
et la journée affichée va de 22:00 (J-1) à 19:00 au lieu de 4h–20h.

Aujourd'hui c'est impossible. `eqpServices()` jette tout service dont la fin précède le début
(« un service qui passe minuit sort du cadre du jour ») et `eqpServiceCadre()` le refuse en 422.
Le pointage, lui, le fait déjà : `ptgServices()` garde la nuit (`$fin = $a > $de ? $a : $a + 1440`),
avec un drapeau `lendemain` et un plafond `PTG_NUIT_MAX` de 12 h. TF Buddy stocke et rend donc
déjà `end_hour < start_hour` : **l'API amont ne bouge pas**.

## Choix

- **Un service appartient au jour où il commence.** Les 8 h d'un boulanger de mardi 22:00 à
  mercredi 06:00 comptent sur mardi, entières. C'est la règle du pointage ; les deux écrans
  restent comparables.
- **Mercredi affiche la nuit de mardi en report** : la barre est là, grise, non cliquable,
  et ses heures ne sont pas recomptées dans le total du jour. Elle compte en revanche comme
  présence sur les linéaires : le comptoir n'est pas dit vide quand quelqu'un le tient.
- **Plafond de 12 h pour une nuit seulement.** Une journée qui ne passe pas minuit n'a jamais
  été bornée et ne l'est pas : un 06:00–19:00 reste au planning. La constante est celle du
  pointage, `PTG_NUIT_MAX`, remontée au commun sous le nom `EQP_NUIT_MAX`. `DUREES.max` (8 h)
  reste le repère métier qui fait rougir une ligne trop longue.
- **La fenêtre du jour** va de 22:00 (J-1) à 20:00, élargie comme aujourd'hui à l'ouverture et
  aux services du jour : un service de nuit pousse le bord droit jusqu'à sa fin. Le plancher
  22:00 ne descend que si une nuit de la veille déborde ; sinon la fenêtre garde son 4h.
- **Lecture** : `eqpServices()` s'aligne sur `ptgServices()`. `a` reste une heure d'horloge
  (« 06:00 »), un `lendemain: true` dit qu'elle est le lendemain. Le client étend : `mn(a) + 1440`.
- **Écriture** : `eqpServiceCadre()` accepte `a < de` comme nuit, lit la veille et le lendemain
  (`eqpVoisins()`) et `eqpChevauche()` compare sur l'axe étendu, pour qu'une nuit ne puisse pas
  être mordue par le matin d'à côté. Un jour voisin illisible n'empêche aucune écriture. Les routes et le contrat
  `{shop, employe, date, de, a}` ne bougent pas.
- **Partout où des heures se comptent** — chiffres du jour, recopie de semaine, fiche d'une
  personne, note d'un service, planning imprimé — la fin d'une nuit est celle de l'autre côté
  de minuit.
- **La veille est lue** : `eqpPlanningDonnees()` ajoute `J-1` à ses chemins (les appels partent
  déjà en parallèle) et rend ses débordements à part, dans `reports`.

## Approches

- **Service entier sur son jour de début (retenue)** : une seule écriture, un seul
  enregistrement TF Buddy, prévu/pointé aligné. Le total du jour peut porter des heures
  faites après minuit : c'est la journée de travail, pas la journée civile.
- **Coupé à minuit** : chaque jour compte les heures réellement faites dedans, ce qui colle au
  CA du jour, mais il faut couper partout (heures, coût, budget, ETP, comptoir, PDF) et
  prévu/pointé ne correspond plus. Écartée.
- **Deux services dos à dos (22:00–24:00 puis 00:00–06:00)** : rien à changer au modèle, mais
  deux pointages pour une seule nuit et un repos légal faux. Écartée.
