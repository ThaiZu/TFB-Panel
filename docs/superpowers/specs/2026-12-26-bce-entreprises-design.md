# Données officielles des entreprises belges (BCE)

**But.** Un numéro d'entreprise belge suffit pour remplir la société et son adresse, dans les clients B2B et sur les factures. Moins de saisie, moins de factures refusées par Peppol.

**Approches.**
- Le serveur du Panel interroge API BCE derrière la vérification de TVA qui existe déjà (retenu le 26/12/2026). Mêmes boutons, mêmes routes.
- Passer par TF Buddy : écarté pour l'instant, il faudrait attendre une nouvelle route.
- Appeler API BCE depuis le navigateur : écarté, le secret serait visible.

**Décidé le 26/12/2026.** Dans le nouveau tableau de bord et dans la page actuelle des clients B2B.

**Règles.**
- `1033.022.383`, `1033022383` et `BE1033022383` sont acceptés. Le numéro est contrôlé (modulo 97) avant tout appel.
- TF Buddy répond toujours en premier : un client existant n'est pas créé deux fois. La BCE donne ensuite le nom et l'adresse.
- Le téléphone et l'e-mail ne sont repris que si leur source est « BCE ». Les données « ENRICHED » sont parfois fausses (Electrabel : `contact@lamaisongourmande.be`). Un contact déjà saisi ou connu de TF Buddy reste.
- La BCE ne confirme pas la TVA (`isVatLiable` est souvent vide). Si VIES ne connaît pas le numéro, l'écran le dit.
- Une entreprise qui n'est plus active est signalée ; rien n'est bloqué.
- Numéro étranger, entreprise absente de la BCE, panne, quota dépassé ou clés manquantes : la vérification VIES d'avant.
- Rien ne s'écrit avant « Enregistrer ».

**Limite.** Sur la page actuelle, « Ajouter un client B2B » passe encore par VIES : TF Buddy crée la fiche à partir du seul numéro de TVA. La BCE y sert à rafraîchir une fiche.

**Réglage.** `BCE_API_KEY` et `BCE_API_SECRET` dans l'environnement des serveurs TEST et production, jamais dans le dépôt. Le plan gratuit permet 2 000 appels par mois.
