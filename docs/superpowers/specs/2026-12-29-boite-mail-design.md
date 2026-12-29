# La boîte mail du magasin dans le Panel

**But.** Que le magasin lise ses e-mails, réponde à ses clients et envoie offres et factures depuis sa propre adresse, sans quitter le Panel. Aujourd'hui `/mailbox` n'est qu'un aperçu « En construction ». La boîte existe dans l'ancien tableau de bord (consultant_BO, `panel/src/boite_mail.php` et `boite_protocole.php`) : elle est reprise de là. Périmètre et façon d'ouvrir la boîte validés le 29/12/2026.

**Approches.**
- **Par appareil (retenue).** Chaque personne tape le mot de passe de la boîte ; il reste chiffré sur son appareil pendant 30 jours. Presque rien à faire côté TF Buddy, et qui n'a pas le mot de passe ne lit rien. En échange, rien ne peut partir tout seul.
- **Reliée une fois pour le magasin.** TF Buddy garde le mot de passe et les messages automatiques deviennent possibles. Demande une partie nouvelle chez TF Buddy et des droits par employé. C'est la suite.
- **Demander à l'ancien tableau de bord de lire la boîte.** Écartée : le Panel dépendrait d'une appli qu'il remplace, avec d'autres comptes.

## L'écran

```
[Écrire] [ Réception 3 | Brouillons | Envoyés | Archives | Corbeille ]   magasin@atelierby.be [Fermer la boîte]
[Rechercher…]        | Gâteau pour 20 personnes
Sophie L.      07:42 | Sophie L. · 29 déc. 07:42
Gâteau pour 20…      | [Répondre] [Transférer] [Archiver] [Corbeille]
Un voisin      08:15 |
Petits-déjeuners…    | Bonjour, je voudrais…
```

Les dossiers sont dans le même menu que « Liste, Tournées, Préparation » des commandes. Ceux que le magasin a créés lui-même sont derrière « Autres dossiers », au bout du menu.

Sur un écran étroit, la liste puis l'e-mail prennent toute la largeur, avec un retour à la liste.

## Les règles

- **Ouvrir.** L'adresse et le mot de passe sont essayés auprès du serveur mail avant d'être acceptés. Après 8 échecs en un quart d'heure, il faut attendre. « Fermer la boîte », la déconnexion du Panel et un mot de passe changé la referment. La fin de session du Panel, toutes les douze heures, ne la referme pas : elle attend le même compte.
- **Une boîte à la fois par appareil.** Si un autre onglet en ouvre une autre, la page restée sur la première n'agit plus sur rien : elle le dit et montre la boîte ouverte. Le texte en cours reste.
- **Dans les paramètres aussi.** « Paramètres › Boîte mail » (`/settings/mailbox`, dans la roue) porte le même formulaire. La boîte ouverte à un endroit l'est à l'autre. Une fois ouverte, on y voit son adresse, « Lire les e-mails » et « Fermer la boîte ».
- **À qui elle s'ouvre.** L'ouverture vaut pour un appareil, un compte et un magasin. Sur un ordinateur partagé, le collègue qui se connecte ensuite retape le mot de passe. *(choix de Claude)*
- **Lire.** Les dossiers et leurs non-lus, 50 e-mails par page, la recherche dans le dossier, l'e-mail et ses pièces jointes. L'ouvrir le marque lu ; « Marquer non lu » le remet. Les images distantes restent bloquées jusqu'à un clic. Un e-mail de plus de 25 Mo ne montre que son en-tête.
- **Ranger.** Archiver et corbeille ; le dossier est créé s'il manque. Rien n'est effacé pour de bon depuis le Panel.
- **Écrire.** Répondre, répondre à tous, transférer, nouvel e-mail. 30 destinataires et 15 Mo de pièces au plus. Une copie va dans « Envoyés » ; si elle ne s'y range pas, l'écran dit que l'e-mail est parti quand même. Un envoi sans réponse claire du serveur n'est jamais relancé tout seul : une copie est gardée dans « Envoyés » et l'écran demande de voir avec le client avant de le renvoyer.
- **Offres et factures.** On choisit dans la liste du magasin, le PDF de TF Buddy est joint. Changer ou retirer l'offre retire aussi ce qu'elle avait rempli : l'adresse, le prénom, le numéro, le total et le jour. Le serveur vérifie que le document est bien celui du magasin.
- **Modèles.** Les six de l'ancien tableau de bord, en lecture seule. Sans prénom connu, « Bonjour, » suffit. Un numéro d'offre, un total ou un jour inconnu reste visible entre accolades, et l'envoi est refusé tant qu'il en reste.
- **Une erreur se dit** à sa place, avec « Relire ». Une liste vide et une liste illisible ne se ressemblent pas.

## La sécurité

- Le mot de passe n'est ni enregistré sur le serveur, ni écrit dans un journal, ni renvoyé à l'écran. Il est dans un cookie chiffré (AES-256-GCM), invisible du JavaScript, envoyé seulement aux adresses de la boîte, et lié au compte et au magasin.
- La clé de chiffrement reste sur le serveur : `PANEL_MAILBOX_KEY`, sinon `config/mailbox-key.php`, que la mise en ligne crée elle-même (`scripts/mailbox-key.sh`) quand le serveur joint OVH. **Sans elle, la page garde son aperçu actuel** : la mise en ligne ne change rien avant qu'elle soit posée.
- Les serveurs mail sont fixés par le serveur, jamais par l'écran : OVH par défaut (`ssl0.ovh.net`, 993 et 465), où sont les boîtes `@atelierby.be`.
- Le HTML d'un e-mail est nettoyé puis affiché dans un cadre étranger au Panel : ce que l'e-mail va chercher ne porte jamais la session, même si une image renvoie vers une adresse du Panel. Le seul script admis est celui qui donne la hauteur du cadre.

## Hors périmètre

Messages automatiques, tri et réponses par l'IA, modèles propres au magasin, créer une offre depuis un e-mail, coffre-fort, catalogues, déplacer vers un autre dossier, version téléphone (`pwa`), Gmail et Microsoft 365. Les boutons d'envoi des écrans Offres et Factures ne changent pas : ils passent toujours par TF Buddy. Les confirmations du webshop non plus.

## À vérifier avec Szymon

1. Le serveur du Panel peut joindre `ssl0.ovh.net` sur les ports 993 et 465.
2. La mise en ligne crée la clé sur chaque serveur : celle de test et celle de production sont différentes. « Paramètres › Boîte mail » montre où on en est : lecture, envoi, clé, boîte ouverte. Un bouton y envoie un e-mail d’essai à la boîte elle-même.

**À vérifier en TEST.** Une vraie boîte : ouvrir, lire, répondre, joindre une facture, archiver.
