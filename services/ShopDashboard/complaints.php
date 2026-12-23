<?php
declare(strict_types=1);

namespace App\User\Services\ShopDashboard;

use DateTimeImmutable;

/*
 * The complaints of the shop about what was delivered (the « Réclamation » screen), read and written with the session of
 * the shop. The photos are kept by TF Buddy as attachments, never by the Panel: they only pass through temporary files,
 * removed at the end of the request. The rules shared with the shop dashboard are in complaint_rules.php.
 */

const RC_MOIS = 12;
const RC_PHOTOS_MAX = 4;
const RC_PHOTO_OCTETS = 6 * 1024 * 1024;

function rcRoute(string $method, string $path): ?array
{
    return match ($method . ' ' . $path) {
        'GET /dashboard/reclamations' => rcListe(ShopDashboard::shop()),
        'GET /dashboard/reclamations/refs' => rcRefs(ShopDashboard::shop()),
        'GET /dashboard/reclamations/plafond' => rcPlafond(ShopDashboard::shop()),
        'POST /dashboard/reclamations' => rcCreer(ShopDashboard::shop()),
        'POST /dashboard/reclamations/photos' => rcRenvoyerPhotos(ShopDashboard::shop()),
        default => null,
    };
}

/** The complaints of the last twelve months, newest first, each with its value at the shop's purchase price. */
function rcListe(int $shop): array
{
    $read = tfaParallele(['complaints' => '/shops/' . $shop . '/material-complaints', 'materials' => '/shops/' . $shop . '/materials']);
    if (($read['complaints'] ?? null) === null) {
        [$read['complaints'], $r] = achLire('/shops/' . $shop . '/material-complaints');
        if ($read['complaints'] === null) { return ['indispo' => true, 'motif' => 'TF Buddy ne rend pas les réclamations (' . pclMotif($r) . ').']; }
    }
    $prices = [];
    foreach (achListe($read['materials'] ?? null) as $m) {
        if (is_numeric($m['base_unit_price_net'] ?? null)) { $prices[(int) ($m['id'] ?? 0)] = (float) $m['base_unit_price_net']; }
    }
    $today = new DateTimeImmutable('today');
    $since = $today->modify('-' . RC_MOIS . ' months')->format('Y-m-d');
    $lines = [];
    foreach (achListe($read['complaints']) as $c) {
        if (isset($c['id_shop']) && (int) $c['id_shop'] !== $shop) { continue; }
        $line = rcLigne($c, $prices, $today);
        if ($line['le'] === '' || $line['le'] >= $since) { $lines[] = $line; }
    }
    usort($lines, static fn (array $a, array $b): int => [$b['le'], $b['id']] <=> [$a['le'], $a['id']]);
    $open = array_filter($lines, static fn (array $l): bool => $l['ouverte']);
    return ['lignes' => $lines, 'mois' => RC_MOIS, 'depuis' => $since, 'ouvertes' => count($open),
        'montantOuvert' => round(array_sum(array_column($open, 'montant')), 2),
        'montantComplet' => !in_array(null, array_column($open, 'montant'), true)];
}

function rcLigne(array $c, array $prices, DateTimeImmutable $today): array
{
    $text = static fn (string $key): string => is_scalar($c[$key] ?? null) ? trim((string) $c[$key]) : '';
    $day = substr($text('reported_at') ?: $text('created_at'), 0, 10);
    $day = achDate($day) ?? '';
    $material = (int) ($c['id_material'] ?? 0);
    $quantity = is_numeric($c['qty'] ?? null) ? (float) $c['qty'] : null;
    $price = $prices[$material] ?? null;
    $open = rcOuverte($c);
    $answer = $text('production_response');
    $files = rcPieces($c['attachments'] ?? []);
    return [
        'id' => (int) ($c['id'] ?? 0), 'cle' => $text('complaint_key'), 'le' => $day,
        'age' => $day === '' ? null : (int) (new DateTimeImmutable($day))->diff($today)->days,
        'prixUnitaire' => $price, 'montant' => $price !== null && $quantity !== null ? round($price * $quantity, 2) : null,
        'fournisseur' => $text('supplier_name'), 'reference' => $text('material_name'), 'sku' => $text('supplier_sku'),
        'commande' => $text('order_key'), 'qte' => $quantity, 'unite' => $text('unit_name'),
        'motif' => $text('reason_name') ?: $text('reason_code'), 'motifCode' => $text('reason_code'), 'texte' => $text('description'),
        'action' => $text('requested_action'), 'statut' => strtoupper($text('status')), 'ouverte' => $open,
        'reponse' => $answer, 'reponseLe' => $answer !== '' ? substr($text('updated_at'), 0, 10) : null,
        // Before the decision TF Buddy keeps 0 here: it does not mean « nothing accepted ».
        'qteAcceptee' => !$open && is_numeric($c['accepted_qty'] ?? null) ? (float) $c['accepted_qty'] : null,
        'compensation' => $text('compensation_method'), 'resolution' => $text('resolution_summary'),
        'type' => strtoupper($text('complaint_type')) === 'NON_PRODUCT' ? 'hors' : 'produit',
        'pj' => count((array) ($c['attachments'] ?? [])), 'pieces' => $files, 'photos' => [], 'nbPhotos' => count($files), 'idMatiere' => $material,
    ];
}

/** What the form offers: reasons, materials with their supplier's reference, delivered orders. */
function rcRefs(int $shop): array
{
    [$F, $link] = achFournisseursEtMatieres($shop);
    $read = tfaParallele(['motifs' => '/material-complaint-reasons', 'matieres' => '/shops/' . $shop . '/materials',
        'livraisons' => '/shops/' . $shop . '/orders?status=DELIVERED']);
    if (($read['motifs'] ?? null) === null || ($read['matieres'] ?? null) === null) {
        return ['indispo' => true, 'motif' => 'TF Buddy ne rend pas les motifs ou les matières du magasin.'];
    }
    $reasons = $materials = $deliveries = [];
    foreach (achListe($read['motifs']) as $m) {
        $code = (string) ($m['code'] ?? '');
        if ($code !== '') { $reasons[] = ['code' => $code, 'nom' => (string) ($m['name'] ?? $code)]; }
    }
    foreach (achListe($read['matieres']) as $m) {
        $id = (int) ($m['id'] ?? 0);
        // Without the supplier's own reference TF Buddy refuses the complaint: such a material is not offered.
        if ($id <= 0 || ($link[$id]['sku'] ?? '') === '') { continue; }
        $materials[] = ['id' => (string) $id, 'nom' => trim((string) ($m['name'] ?? '')), 'sku' => $link[$id]['sku'], 'fournisseur' => (string) $link[$id]['id'],
            'unite' => (string) ($m['unit_name'] ?? ''), 'idUnite' => (int) ($m['id_unit'] ?? 0),
            'prix' => is_numeric($m['base_unit_price_net'] ?? null) ? (float) $m['base_unit_price_net'] : null];
    }
    foreach (achListe($read['livraisons'] ?? null) as $o) {
        $id = (string) ($o['id'] ?? '');
        if ($id === '' || (isset($o['id_shop']) && (int) $o['id_shop'] !== $shop) || strtoupper((string) ($o['status'] ?? 'DELIVERED')) !== 'DELIVERED') { continue; }
        $deliveries[] = ['id' => $id, 'cle' => (string) ($o['order_key'] ?? ''), 'fournisseur' => (string) ($o['id_supplier'] ?? ''),
            'le' => substr((string) ($o['delivered_on'] ?? $o['order_date'] ?? ''), 0, 10), 'attendue' => '', 'statut' => 'livrée', 'source' => 'livrée'];
    }
    usort($materials, static fn (array $a, array $b): int => strcasecmp($a['nom'], $b['nom']));
    usort($deliveries, static fn (array $a, array $b): int => strcmp($b['le'], $a['le']));
    return ['shopId' => (string) $shop, 'motifs' => $reasons, 'matieres' => $materials, 'livraisons' => $deliveries,
        'livreesLues' => ($read['livraisons'] ?? null) !== null,
        'fournisseurs' => array_map(static fn (array $f): array => ['id' => (string) $f['id'], 'nom' => $f['nom']], $F)];
}

/** The delivered line of a material: it carries the unit, the supplier's reference and the most that can be claimed. */
function rcLigneLivree(int $shop, int $delivery, int $material): array
{
    [$d] = achLire('/deliveries/' . $delivery . '?include=products', 20);
    $o = achObjet($d);
    if ($o === null) { return ['error' => 'TF Buddy ne rend pas cette livraison : relisez la liste des livraisons.', 'code' => 502]; }
    if (isset($o['id_shop']) && (int) $o['id_shop'] !== $shop) { return ['error' => 'cette livraison n’est pas celle du magasin', 'code' => 403]; }
    foreach ((array) ($o['products'] ?? []) as $p) {
        if (!is_array($p) || (int) ($p['id_material'] ?? 0) !== $material) { continue; }
        $size = (float) ($p['pack_size_in_base_unit'] ?? 1);
        $delivered = (float) ($p['delivered_pack_qty'] ?? 0);
        $packs = $delivered > 0 ? $delivered : (float) ($p['ordered_pack_qty'] ?? 0);
        return ['ligne' => $p, 'plafond' => round($packs * ($size > 0 ? $size : 1), 2), 'idFournisseur' => (int) ($o['id_supplier'] ?? 0)];
    }
    return ['error' => 'cette matière n’est pas dans la livraison choisie', 'code' => 422];
}

function rcPlafond(int $shop): array
{
    [$delivery, $material] = [(int) ($_GET['livraison'] ?? 0), (int) ($_GET['matiere'] ?? 0)];
    if ($delivery <= 0 || $material <= 0) { return tfaErreur(400, 'livraison et matière attendues'); }
    $r = rcLigneLivree($shop, $delivery, $material);
    return isset($r['error']) ? tfaErreur((int) $r['code'], $r['error']) : rcPlafondDe($r);
}

/** Sends a complaint about a delivered product, then its photos. */
function rcCreer(int $shop): array
{
    $b = ShopDashboard::$body;
    $missing = [];
    foreach (['idMatiere' => 'la référence', 'quantite' => 'la quantité', 'idLivraison' => 'la livraison', 'motif' => 'le motif'] as $key => $label) {
        if (!is_scalar($b[$key] ?? null) || (string) $b[$key] === '') { $missing[] = $label; }
    }
    if ($missing !== []) { return tfaErreur(422, 'il manque : ' . implode(', ', $missing)); }
    $quantity = is_numeric($b['quantite']) ? (float) $b['quantite'] : 0.0;
    if (!is_finite($quantity) || $quantity <= 0) { return tfaErreur(422, 'la quantité doit être positive'); }

    [$photos, $error] = rcPhotosRecues($b['photos'] ?? null, RC_PHOTOS_MAX);
    if ($error !== null) { return $error; }
    if ($photos === []) { return tfaErreur(422, 'ajoutez au moins une photo : sans photo, le fournisseur ne peut pas traiter la réclamation'); }

    $delivery = rcLigneLivree($shop, (int) $b['idLivraison'], (int) $b['idMatiere']);
    if (isset($delivery['error'])) { return tfaErreur((int) $delivery['code'], $delivery['error']); }
    if ($quantity > $delivery['plafond'] + 1e-9) {
        return tfaErreur(422, 'au plus ' . rtrim(rtrim(number_format($delivery['plafond'], 2, ',', ''), '0'), ',') . ' : la quantité livrée de cette matière') + ['plafond' => $delivery['plafond']];
    }
    $line = $delivery['ligne'];
    $sku = trim((string) ($line['supplier_sku'] ?? '')) ?: achTxt($b['sku'] ?? '', 100);
    $unit = (int) ($line['id_unit'] ?? 0) ?: (int) ($b['idUnite'] ?? 0);
    if ($sku === '' || $unit <= 0) { return tfaErreur(422, 'TF Buddy ne donne ni la référence du fournisseur ni l’unité de cette ligne : la réclamation ne peut pas partir'); }
    $body = [
        'id_shop' => $shop, 'id_material' => (int) $b['idMatiere'], 'supplier_sku' => $sku, 'product_quantity' => $quantity,
        'id_order' => (int) $b['idLivraison'], 'id_unit' => $unit, 'complaint_reason_code' => achTxt($b['motif'], 60),
        'description' => trim(mb_substr(is_string($b['texte'] ?? null) ? $b['texte'] : '', 0, 2000)),
        'requested_action' => 'REPLACEMENT', 'complaint_type' => 'PRODUCT', 'contains_attachments' => 1,
    ];
    $supplier = $delivery['idFournisseur'] ?: (int) ($b['idFournisseur'] ?? 0);
    if ($supplier > 0) { $body['id_supplier'] = $supplier; }

    [$ok, $r] = achEcrireMagasin('POST', '/material-complaints', $body);
    if (!$ok) { return achEchec($r, 'la réclamation'); }
    $id = rcNumero($r['corps'] ?? null);
    $files = $id !== null ? rcAnnexer($id, $photos, $shop) : null;
    tfaJournal('reclamation', $shop, 'réclamation' . ($id ? ' n° ' . $id : '') . ' : matière ' . $body['id_material'] . ', ' . $quantity . ', ' . ($files['envoyees'] ?? 0) . ' photo(s)');
    return ['ok' => true, 'id' => $id, 'photos' => count($photos), 'annexes' => $files];
}

/** The photos of a product complaint that TF Buddy did not keep the first time. */
function rcRenvoyerPhotos(int $shop): array
{
    $id = (int) (ShopDashboard::$body['id'] ?? 0);
    [$d, $r] = achLire('/shops/' . $shop . '/material-complaints', 20);
    if ($d === null) { return achEchec($r, 'la lecture des réclamations'); }
    $c = $id > 0 ? rcTrouverReclamation($d, $id) : null;
    if ($c === null || (isset($c['id_shop']) && (int) $c['id_shop'] !== $shop) || strtoupper((string) ($c['complaint_type'] ?? '')) === 'NON_PRODUCT') {
        return tfaErreur(404, 'cette réclamation n’est pas une réclamation du magasin');
    }
    if (rcPieces($c['attachments'] ?? []) !== []) { return ['ok' => true, 'id' => $id, 'deja' => true]; }
    [$photos, $error] = rcPhotosRecues(ShopDashboard::$body['photos'] ?? null, RC_PHOTOS_MAX);
    if ($error !== null) { return $error; }
    if ($photos === []) { return tfaErreur(422, 'ajoutez les photos à renvoyer'); }
    $files = rcAnnexer($id, $photos, $shop);
    tfaJournal('reclamation', $shop, 'réclamation n° ' . $id . ' : photos renvoyées (' . $files['envoyees'] . ')');
    return ['ok' => true, 'id' => $id, 'annexes' => $files];
}

function rcNumero(mixed $answer): ?int
{
    $data = pclDonnee($answer);
    foreach ([$data, $answer] as $x) {
        foreach (['inserted_id', 'id'] as $key) { if (is_array($x) && is_numeric($x[$key] ?? null)) { return (int) $x[$key]; } }
    }
    return null;
}

/** @return array{0: list<string>, 1: ?array} temporary files, or the answer that explains the refusal */
function rcPhotosRecues(mixed $received, int $max): array
{
    $files = [];
    foreach (array_slice(array_values(array_filter(is_array($received) ? $received : [], 'is_string')), 0, $max) as $data) {
        $photo = rcPhotoEnregistrer($data, 0);
        if (isset($photo['error'])) { return [[], tfaErreur((int) $photo['code'], $photo['error'])]; }
        $files[] = $photo['chemin'];
    }
    return [$files, null];
}

/** One photo sent by the browser (data URL), written to a temporary file that disappears with the request. */
function rcPhotoEnregistrer(string $data, int $shop): array
{
    if (!preg_match('#^data:image/[\w.+-]+;base64,#', substr($data, 0, 64), $m)) { return ['code' => 422, 'error' => 'photo illisible']; }
    $bytes = base64_decode(substr($data, strlen($m[0])), true);
    if ($bytes === false || strlen($bytes) < 64) { return ['code' => 422, 'error' => 'photo illisible']; }
    if (strlen($bytes) > RC_PHOTO_OCTETS) { return ['code' => 413, 'error' => 'photo trop lourde : 6 Mo au maximum']; }
    if (!isset(rcTypesPhoto()[@getimagesizefromstring($bytes)['mime'] ?? ''])) { return ['code' => 415, 'error' => 'format non accepté : JPEG, PNG ou WebP']; }
    $path = tempnam(sys_get_temp_dir(), 'sdrc');
    if ($path === false || file_put_contents($path, $bytes) !== strlen($bytes)) { return ['code' => 500, 'error' => 'la photo n’a pas pu être préparée']; }
    register_shutdown_function(static function () use ($path): void { if (is_file($path)) { unlink($path); } });
    return ['chemin' => $path];
}

function rcTypesPhoto(): array { return ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']; }

/**
 * The photos as attachments of the complaint, then what TF Buddy really kept (an answer 200 does not prove it).
 * A complaint without product is closed for its supplier only once a photo has passed; one about a product never is here.
 *
 * @param list<string> $paths
 * @return array{ok: bool, envoyees: int, gardees: ?int, finalisee: bool}
 */
function rcAnnexer(int $id, array $paths, int $shop, bool $withoutProduct = false): array
{
    $files = ['name' => [], 'type' => [], 'tmp_name' => [], 'error' => [], 'size' => []];
    foreach ($paths as $i => $path) {
        $type = is_file($path) ? (@getimagesize($path)['mime'] ?? '') : '';
        if (!isset(rcTypesPhoto()[$type])) { continue; }
        $files['name'][] = 'reclamation-' . $id . '-' . ($i + 1) . '.' . rcTypesPhoto()[$type];
        $files['type'][] = $type; $files['tmp_name'][] = $path; $files['error'][] = UPLOAD_ERR_OK; $files['size'][] = (int) filesize($path);
    }
    $sent = 0;
    if ($files['name'] !== []) {
        $r = ShopDashboard::api()->postMultipart('/material-complaints/' . $id . '/attachments', [], ['attachments' => $files]);
        $sent = rcPiecesPassees(['code' => (int) ($r['code'] ?? 0), 'data' => $r], count($files['name']));
    }
    [$d] = achLire('/shops/' . $shop . '/material-complaints', 20);
    $c = $d === null ? null : rcTrouverReclamation($d, $id);
    $kept = $c === null ? null : count((array) ($c['attachments'] ?? []));
    $ok = $kept !== null ? $kept > 0 : $sent > 0;
    $closed = false;
    if ($withoutProduct && $ok) { [$closed] = achEcrireMagasin('POST', '/material-complaints/' . $id . '/finalize-export', []); }
    return ['ok' => $ok, 'envoyees' => $sent, 'gardees' => $kept, 'finalisee' => (bool) $closed];
}
