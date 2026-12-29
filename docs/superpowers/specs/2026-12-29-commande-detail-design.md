# Commandes : le détail au clic

**But.** Un clic sur une commande montre ce qu'elle contient. Avant, il ouvrait une fenêtre de placement dans une tournée, sans les articles. Maquette validée le 29/12/2026.

**Approches.** Un volet à droite, la liste restant visible (retenu) ; agrandir la fenêtre au centre, qui cache la liste ; déplier la ligne comme dans la Préparation, trop étroit à côté de la colonne des tournées.

**Règles.**
- Le même volet s'ouvre depuis la liste, les cartes et la frise des Tournées, et « À corriger ». « Placer » l'ouvre sur la livraison.
- Heure, état, paiement et montant viennent de la liste : ils s'affichent tout de suite. Articles, coordonnées et totaux viennent de `preparation/jour`, lu une fois par jour affiché, à la première ouverture, et relu avec la liste. Pas de nouvelle route.
- Une lecture ratée se dit dans le volet, avec « Relire » ; la tournée se choisit quand même. Un montant inconnu est « — », jamais 0.
- Les flèches suivent les commandes affichées (filtres compris). Échap, la croix et le fond ferment et rendent le focus à la ligne. Échap sur un document ouvert ne ferme que le document.
- Le choix de la tournée et du site reste celui d'avant, avec son enregistrement, dans la partie Livraison.
- Pied : fiche de préparation, reçu (ou facture ; inactif sans ticket), Préparation (absent au téléphone, comme avant).

**Hors périmètre.** Modifier la commande ou son état dans le volet : cela reste dans la Préparation.
**À vérifier en TEST.** Que `preparation/jour` rend bien les commandes livrées des jours passés ; son temps de lecture sur une grosse journée.
