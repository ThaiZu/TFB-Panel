<?php

declare(strict_types=1);

/**
 * La dernière mise à jour du Panel, pour l'icône « Programme » de la barre du haut.
 *
 * Le déploiement écrit config/version.json (commit et heure). Tant qu'un serveur n'a pas encore
 * reçu ce fichier, on retombe sur la date du fichier core/init.php, que le rsync réécrit à chaque
 * livraison : la valeur est alors approchée, jamais inventée. Sans rien de lisible, on ne montre
 * pas d'heure plutôt que d'en afficher une fausse.
 */

function panelVersionFichier(?string $racine = null): string
{
    return ($racine ?? dirname(__DIR__)) . '/config/version.json';
}

/** L'horodatage Unix de la dernière mise à jour, ou null si rien n'est lisible. */
function panelDerniereMiseAJour(?string $racine = null): ?int
{
    $racine ??= dirname(__DIR__);
    $fichier = panelVersionFichier($racine);

    if (is_readable($fichier)) {
        $lu = json_decode((string) file_get_contents($fichier), true);
        $quand = is_array($lu) ? ($lu['deployed_at'] ?? null) : null;

        if (is_string($quand) && $quand !== '') {
            try {
                return (new DateTimeImmutable($quand))->getTimestamp();
            } catch (Throwable $e) {
                // Un fichier illisible ne casse pas la barre : on passe au repli.
            }
        }
    }

    $repli = @filemtime($racine . '/core/init.php');

    return $repli === false ? null : $repli;
}

/** « 02/01/2027 à 11:35 » — l'heure du magasin, via le fuseau réglé par core/timezone.php. */
function panelDerniereMiseAJourTexte(?string $racine = null): ?string
{
    $quand = panelDerniereMiseAJour($racine);

    return $quand === null ? null : date('d/m/Y \à H:i', $quand);
}
