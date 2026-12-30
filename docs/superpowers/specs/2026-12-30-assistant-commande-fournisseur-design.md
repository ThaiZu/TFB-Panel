# Nouvelle commande fournisseur : l'assistant en 4 étapes

> **Retiré le 30 décembre 2026, à la demande du client.** « Nouvelle commande » est revenue à une seule page. Le code de l'assistant reste dans l'historique (PR 187, 190 et 191).

**But.** Retrouver dans la nouvelle présentation tout ce que montrait l'ancien assistant (`/material-suppliers/{id}/orders/new`), avec un récapitulatif avant l'envoi. Aujourd'hui tout est sur une page et la commande part au premier clic. Maquette validée le 30/12/2026.

**Approches.** Quatre étapes dans l'écran actuel (retenu : mêmes calculs, même envoi) ; compléter la page unique, trop chargée et sans récapitulatif ; revenir à l'ancien écran, qui ne contrôle pas le minimum et ne garde pas de demande d'achat.

**Règles.**
- **1. Besoin.** Tout ce que l'écran a reçu le 30/12 reste : livraison, « tenir jusqu'à », réserve, ventes prévues, calcul ou stock minimum, minimums sur 6 semaines, liste ou photos. Filtres : catégorie, période de vente, disponibilité chez le fournisseur ; un filtre sans choix possible ne s'affiche pas. Chaque ligne ajoute le SKU, les colis proposés, la quantité commandée et le prix à l'unité. « Reprendre la proposition » et « Tout mettre à 0 » portent sur ce que les filtres montrent ; les totaux, sur toute la commande.
- **2. Livraison.** Cinq semaines de calendrier, seuls les jours possibles se choisissent. C'est la même date qu'à l'étape 1 : en changer recalcule le besoin, mais garde les quantités changées à la main. Jours, délai et minimum du fournisseur, paliers de frais de port avec celui de la commande. « 2 livraisons » est visible et grisé : il attend le réglage par fournisseur demandé à TF Buddy.
- **3. Commande.** Les lignes choisies ; changer, retirer, ajouter une matière.
- **4. Valider.** Récapitulatif et bon de commande, puis « Passer la commande » ou « Enregistrer comme demande d'achat ». C'est la seule étape qui envoie.
- On revient à une étape passée par son titre ; on avance par le bouton du bas. Chaque étape commence en haut de page.
- Sous le minimum du fournisseur, on peut aller jusqu'au bout pour garder une demande d'achat, mais pas commander.
- Les quantités ne sont additionnées qu'entre mêmes unités : « 453 pièces · 12 kg ».
- Depuis une demande d'achat, même parcours. Changer de fournisseur, de réserve ou de ventes prévues remet les quantités proposées, comme avant.

**Côté serveur.** `GET /dashboard/achats/besoin` rend en plus, par ligne, `periodes` et `dispos`, déjà donnés par TF Buddy, et `calendrier`, toutes les livraisons possibles sur cinq semaines. L'envoi (`commander`, `demande`) ne change pas.

**Attente.** TF Buddy est lent à calculer un besoin. Les trois livraisons suivantes se calculent donc d'avance, une à la fois, sans rien montrer ; les choisir est immédiat. Une autre date dit les secondes passées. Un échec dit sa raison sous le calendrier, avec « Relire ». Une commande passée efface tous les calculs d'avance.

**Hors périmètre.** L'envoi en deux livraisons ; l'ancien assistant et la conversion d'une demande, qui restent en place.
**À vérifier en TEST.** Que `stock-minimum-items` rend bien les périodes pour un magasin réel.
