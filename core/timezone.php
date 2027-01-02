<?php

declare(strict_types=1);

/**
 * L'heure du réseau, pour tous les date() du Panel.
 *
 * Sans ce réglage, PHP prend le fuseau du php.ini — UTC sur le serveur — alors que le code du
 * tableau de bord lit date() comme l'heure du magasin : l'heure « maintenant », la coupure des
 * comparaisons avec le même jour d'avant, la part de journée écoulée et le coût du personnel déjà
 * fait retardaient d'une heure l'hiver et de deux l'été. Le navigateur, lui, lit déjà l'heure du
 * magasin (public/assets/js/shop-dashboard/figures.js, opMaintenant).
 *
 * APP_TIMEZONE règle le fuseau d'un serveur hors Belgique ; un fuseau inconnu revient à Bruxelles.
 */

const APP_TIMEZONE_DEFAUT = 'Europe/Brussels';

function appFuseauHoraire(): string
{
    $zone = (string) ($_ENV['APP_TIMEZONE'] ?? getenv('APP_TIMEZONE') ?: '');

    return $zone !== '' && in_array($zone, DateTimeZone::listIdentifiers(), true) ? $zone : APP_TIMEZONE_DEFAUT;
}

date_default_timezone_set(appFuseauHoraire());
