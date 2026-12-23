# Ticket de caisse composé par le Panel

**But.** Un ticket lisible par le client : le total payé, le paiement et la date d'abord, des prix TTC, le détail HT et TVA en bas.

**Approches.** Composer dans le Panel avec le gabarit de `documents.php` (retenu le 23/12/2026), ou changer le modèle dans TF Buddy (il changerait partout, mais son code n'est pas accessible d'ici).

**Règles.**
- Écrans : Caisse › Tickets et l'ancienne page `/transactions`. Le ticket est un fichier PDF téléchargé, écrit par dompdf.
- Quatre colonnes ; la colonne Remise seulement si une ligne en porte une. Une ligne de TVA par taux.
- L'adresse du client seulement si elle est complète ; le numéro de TVA d'une entreprise.
- Langues fr, nl, en ; pour une autre, l'original de TF Buddy.
- Un ticket facturé donne sa facture, un ticket en paiement différé n'a pas de reçu : inchangé.
- L'original de TF Buddy sort dès qu'une donnée manque ou que les lignes ne retombent pas sur le total du ticket (la raison est dans l'en-tête `X-Receipt-Original`).
- La TVA se calcule par taux depuis les prix TTC. Les montants de TVA de TF Buddy ne sont pas lus : il y écrit TTC × taux (3,18 € pour 53,00 € à 6 %, au lieu de 3,00 €).

**Hors périmètre.** Les tickets que TF Buddy imprime ou envoie lui-même.
**À vérifier en TEST.** De vrais tickets : une remise, deux taux de TVA, un client professionnel, un produit au poids.
