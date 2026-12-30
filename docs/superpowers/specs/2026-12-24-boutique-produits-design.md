# Onglet Produits dans les réglages de la boutique en ligne

**But.** Chaque magasin choisit, sur la même page du Panel, les produits de sa propre boutique en ligne.

**Approches.**
- Un réglage par magasin dans TF Buddy, posé par-dessus celui du réseau (retenu le 24/12/2026). La boutique en ligne lit déjà TF Buddy : elle n'a rien à changer.
- Modifier les réglages actuels du produit (`PATCH /products/{id}`) : écarté, ils valent pour tout le réseau.
- Garder la liste dans le Panel : écarté, la boutique en ligne ne la lirait pas.

**Décisions mises à jour le 30/12/2026.**
- La même page pour tous les magasins ; chacun règle seulement le sien.
- Un produit obligatoire peut être mis hors ligne après confirmation. La caisse et la production conservent le caractère obligatoire. Le magasin réactive le produit après la panne.
- On ne montre que ce que le magasin peut modifier : En ligne, Retrait, Livraison. Ni fiche, ni période, ni texte, ni allergènes.

**Règles de vente.**
- Le réseau fixe ce qui est possible, le magasin choisit dedans. Un produit désactivé dans Admin reste visible avec le choix mémorisé par le magasin et la raison du blocage. Sans livraison ou sans retrait côté réseau, la case est vide.
- En ligne, un produit obligatoire garde au moins le retrait ou la livraison, sinon il serait en ligne sans pouvoir être commandé.
- « Sans prix » s'affiche sous le nom : la boutique en ligne cache ces produits, même en ligne (12 à Corbais).

**Écran.**
- Septième onglet, après Livraison, de la même largeur que les autres.
- Recherche, catégorie, puis six filtres (Tous, Obligatoires, En ligne, Hors ligne, En livraison, Désactivés dans Admin).
- Quatre colonnes : Produit (photo, nom, catégorie), En ligne, Retrait, Livraison.
- Chaque bouton s'enregistre tout de suite. En cas d'échec, il revient à sa position et le message dit pourquoi.
- Hors ligne, les choix de retrait et de livraison sont gardés mais grisés.
- Boutons rectangulaires aux coins arrondis, utilisables au clavier, avec le nom du produit pour les lecteurs d'écran.

**Dans le Panel.**
- Page actuelle : `views/webshop-settings/`, une route `/ajax/webshop/products` sur le modèle des restrictions de retrait (magasin pris dans la session, jeton CSRF).
- Nouveau tableau de bord : le même contenu dans `shop-dashboard/webshop.js` et `services/ShopDashboard/webshop.php`.
- Les textes dans toutes les langues de la page.
- Tant que TF Buddy ne répond pas à la nouvelle adresse, l'onglet reste caché.

**Hors périmètre.** Les prix, les stocks, les périodes et le choix des produits obligatoires.

**À vérifier en TEST.** Un produit coupé à Corbais reste visible à Gosselies ; il disparaît de la boutique et une commande déjà dans le panier est refusée ; un obligatoire demande confirmation ; la caisse ne change pas.

## Contrat API

- `GET /panel/shops/{shop}/webshop-products` fournit `data.products[]` avec les choix du réseau (`network`) et du magasin (`shop`). Les trois choix locaux valent vrai par défaut.
- `PUT /panel/shops/{shop}/webshop-products/{id_product}` modifie un ou plusieurs booléens parmi `webshop_active`, `click_and_collect` et `office_delivery`. Après confirmation, envoyer `{"webshop_active":false,"confirm_mandatory":true}` pour un produit obligatoire. La réponse contient `data.id_product` et `data.shop`. Un choix refusé donne 422, un magasin hors périmètre donne 404.
- La boutique demande `/shops/{shop}/products/available?webshop_active=1&alias_type=webshop`. Le réseau et le magasin doivent tous deux autoriser le produit et le mode de remise. Le devis et la commande vérifient à nouveau les choix.
