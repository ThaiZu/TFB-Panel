# Pied des e-mails du magasin

Maquette validée le 30 décembre 2026, puis les promotions placées sous le magasin à la demande du magasin.

## But

Chaque e-mail du magasin se termine par la personne qui écrit et sa fonction, les coordonnées du magasin, et les promotions du moment.

## Choix

- **Écran** : `/settings/email-footer`, onglet « Pied des e-mails » des Paramètres. Formulaire à gauche, aperçu à droite, en français et en néerlandais.
- **Ordre** : personne, magasin et liens, promotions.
- **Promotions** : deux au plus. Ruby pour le magasin, Apricot pour le bureau. Chacune ouvre le site web ou Office, avec des dates facultatives.
- **Sources** : fiche du magasin, équipe, profil, produits du webshop. Un champ laissé vide suit sa source.
- **Nom et fonction** : enregistrés par personne.
- **Boîte mail** : un choix à côté du modèle, « en français », « en néerlandais » ou « Sans pied de page ». La langue suit le texte écrit jusqu'à ce qu'on choisisse. La citation reste sous le pied de page. Quand le pied n'est pas ajouté aux e-mails de la Boîte mail, ce choix laisse la place à « Pied de page inactif », suivi d'un lien vers les Réglages : l'état est visible en écrivant.

## Approches

- **Fichiers du Panel (retenue)** : `storage/email-footers/{magasin}/`, préparé par le déploiement (`scripts/photo-folder.sh`). Ne dépend pas d'un changement de TF Buddy.
- **Champs dans TF Buddy** : même source pour tous les e-mails, mais rien ne marche avant son développement.
- **Images par adresse web** : e-mails plus légers, mais bloquées par défaut dans beaucoup de boîtes. Les images voyagent donc dans l'e-mail.

## Hors du Panel

TF Buddy envoie lui-même les confirmations, les offres et les factures. Leurs lignes restent inactives (« Bientôt, par TF Buddy ») jusqu'à ce qu'il ajoute le pied de page. Sans promotions sur les factures et les relances.
