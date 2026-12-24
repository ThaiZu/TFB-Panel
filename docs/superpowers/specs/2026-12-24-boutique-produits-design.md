# Onglet Produits dans les réglages de la boutique en ligne

**But.** Chaque magasin choisit, sur la même page du Panel, les produits de sa propre boutique en ligne.

**Approches.**
- Un réglage par magasin dans TF Buddy, posé par-dessus celui du réseau (retenu le 24/12/2026). La boutique en ligne lit déjà TF Buddy : elle n'a rien à changer.
- Modifier les réglages actuels du produit (`PATCH /products/{id}`) : écarté, ils valent pour tout le réseau.
- Garder la liste dans le Panel : écarté, la boutique en ligne ne la lirait pas.

**Décidé le 24/12/2026.**
- La même page pour tous les magasins ; chacun règle seulement le sien.
- Un produit obligatoire reste toujours en ligne. Il est marqué en abricot, avec un cadenas, à la place du bouton.
- On ne montre que ce que le magasin peut modifier : En ligne, Retrait, Livraison. Ni fiche, ni période, ni texte, ni allergènes.

**Proposé, à confirmer.**
- Le réseau fixe ce qui est possible, le magasin choisit dedans. Un produit que le réseau n'a pas mis en ligne n'est pas dans le tableau (Corbais : 262 produits sur 501). Sans livraison ou sans retrait côté réseau, la case est vide.
- Un produit obligatoire garde au moins le retrait ou la livraison, sinon il serait en ligne sans pouvoir être commandé.
- « Sans prix » s'affiche sous le nom : la boutique en ligne cache ces produits, même en ligne (12 à Corbais).

**Écran.**
- Septième onglet, après Livraison, de la même largeur que les autres.
- Recherche, catégorie, puis cinq filtres : Tous, Obligatoires, En ligne, Hors ligne, En livraison.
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

**À vérifier en TEST.** Un produit coupé à Corbais reste visible à Gosselies ; il disparaît de la boutique et une commande déjà dans le panier est refusée ; un obligatoire ne peut pas être coupé ; la caisse ne change pas.

## Demande pour l'agent de code de Szymon

À envoyer après accord. Les noms sont une proposition : garder ceux de TF Buddy s'il en existe déjà.

1. Ajouter un réglage par magasin et par produit : `webshop_active`, `click_and_collect`, `office_delivery`. Sans réglage, la valeur est vraie : rien ne change le jour de la mise en ligne.
2. Valeur finale = valeur du réseau ET valeur du magasin. Pour un produit obligatoire du magasin (`is_mandatory_assortment`, comme dans `production/weekly-template`), le `webshop_active` du magasin est ignoré.
3. `GET /panel/shops/{shop}/webshop-products` : `{"success":true,"data":{"products":[…]}}`, les produits publiés par le réseau, avec `id_product`, `name`, `category`, `webshop_image`, `price_gross`, `is_mandatory_assortment`, et les trois valeurs du réseau (`network`) et du magasin (`shop`).
4. `PUT /panel/shops/{shop}/webshop-products/{id_product}` : une ou plusieurs des trois valeurs, en booléens. Répondre `{"success":true,"data":{"id_product":…,"shop":{…}}}` avec les trois valeurs enregistrées. Répondre 422 si le réseau ne le permet pas, si un obligatoire est mis hors ligne, ou s'il perd à la fois le retrait et la livraison. Répondre 403 pour un autre magasin que celui du jeton.
5. `GET /shops/{shop}/products/available` : rendre la valeur finale dans les trois champs actuels, et appliquer le filtre `webshop_active=1` sur elle.
6. À la commande, refuser un produit hors ligne pour ce magasin ou indisponible dans le mode choisi.
7. Ne rien changer à la caisse, à la production ni à `PATCH /products/{id}`.
8. Tests : deux magasins avec des choix différents, un obligatoire, un produit sans livraison côté réseau, une commande avec un produit coupé entre-temps.
