<?php
/*
 * Relais (proxy) vers l'API Omeka S de la base commune.
 * Le serveur commun n'autorise pas les pages GitHub (CORS) :
 * la page appelle ce fichier, qui transmet la requête à Omeka S
 * et renvoie la réponse avec les en-têtes CORS.
 *
 * Utilisation : proxy.php?path=items&per_page=10&key_identity=...&key_credential=...
 */
ini_set('display_errors', '0');   // un avertissement PHP casserait le JSON
const OMEKA_API = 'https://humanum-p8.fr/omk_artificialinquiries/api/';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Expose-Headers: Omeka-S-Total-Results');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

/* seules les routes de l'API sont autorisées (items, items/12, resource_classes…) */
$path = $_GET['path'] ?? '';
if (!preg_match('#^[a-z_]+(/[0-9]+)?$#', $path)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['errors' => ['proxy' => 'Chemin non autorisé']]);
    exit;
}
$params = $_GET; unset($params['path']);
$me = null;   // identité vérifiée (google:…, github:…, cas:…) quand on écrit avec la clé du serveur

/* Connexion GitHub ou CAS : jeton signé par github.php / cas.php */
if (!empty($params['auth_token'])) {
    require __DIR__ . '/auth.php';
    $tok = check_token($params['auth_token']);
    unset($params['auth_token'], $params['key_identity'], $params['key_credential']);
    if (!$tok || !in_array($tok['p'], ['github', 'cas'], true)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['errors' => ['auth' => 'Session GitHub/CAS expirée : reconnecte-toi.']]);
        exit;
    }
    $me = $tok['p'] . ':' . $tok['u'];
    $c = cfg();
    $params['key_identity']   = $c['key_identity'];
    $params['key_credential'] = $c['key_credential'];
}

/*
 * Connexion Google : la page envoie le jeton Google (google_token).
 * Le relais le vérifie auprès de Google, puis utilise la clé API
 * gardée sur le serveur (config.php, jamais publiée sur GitHub).
 */
if (!empty($params['google_token'])) {
    $token = $params['google_token'];
    unset($params['google_token'], $params['key_identity'], $params['key_credential']);
    $cfg = @include __DIR__ . '/config.php';
    $g = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($token));
    curl_setopt_array($g, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    $info = json_decode((string)curl_exec($g), true);
    $ok = is_array($cfg) && is_array($info)
        && ($info['aud'] ?? '') === ($cfg['google_client_id'] ?? '-')
        && in_array($info['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
        && ($info['email_verified'] ?? '') === 'true'
        && (int)($info['exp'] ?? 0) > time();
    if (!$ok) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['errors' => ['google' => 'Jeton Google refusé ou expiré : reconnecte-toi avec Google.']]);
        exit;
    }
    $me = 'google:' . $info['sub'];
    $params['key_identity']   = $cfg['key_identity'];
    $params['key_credential'] = $cfg['key_credential'];
}

$method = $_SERVER['REQUEST_METHOD'];
$body = file_get_contents('php://input');

/*
 * Droits : avec Google, GitHub ou CAS, tout le monde écrit avec la même clé du serveur.
 * Le relais vérifie donc lui-même que seul le participant qui a créé un contenu
 * (dcterms:creator) peut le modifier ou le supprimer, et il écrit le créateur à chaque enregistrement.
 */
function omk_get(string $path, array $params): ?array {
    $ch = curl_init(OMEKA_API . $path . '?' . http_build_query($params));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => ['Accept: application/json']]);
    $j = json_decode((string)curl_exec($ch), true);
    return is_array($j) ? $j : null;
}
function creators(?array $it): array {
    return array_values(array_filter(array_map(fn($v) => $v['@value'] ?? null, $it['dcterms:creator'] ?? [])));
}
/* propriétaire : créateur du contenu, ou (contenu ancien sans créateur) créateur d'un contenu qui le cite */
function owns(int $id, string $me, array $keys): bool {
    $it = omk_get('items/' . $id, $keys);
    if (!$it) return false;
    $c = creators($it);
    if ($c) return in_array($me, $c, true);
    $n = 0;
    foreach (($it['@reverse'] ?? []) as $links) {
        foreach ($links as $l) {
            if (++$n > 5) return false;
            if (preg_match('#/(\d+)$#', $l['@id'] ?? '', $m) && in_array($me, creators(omk_get('items/' . $m[1], $keys)), true)) return true;
        }
    }
    return false;
}
function refuse(string $msg): void {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['errors' => ['owner' => $msg]]);
    exit;
}
if ($me !== null && preg_match('#^items(?:/(\d+))?$#', $path, $mm)) {
    $keys = ['key_identity' => $params['key_identity'], 'key_credential' => $params['key_credential']];
    $itemId = $mm[1] ?? '';
    if ($itemId !== '' && in_array($method, ['PUT', 'PATCH', 'DELETE'], true) && !owns((int)$itemId, $me, $keys)) {
        refuse('Seul le participant qui a créé ce contenu peut le modifier ou le supprimer.');
    }
    if ($itemId === '' && $method !== 'POST' && $method !== 'GET') refuse('Opération non autorisée.');
    if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
        $data = json_decode($body, true);
        if (is_array($data)) {
            $pid = $data['dcterms:creator'][0]['property_id'] ?? null;
            if (!$pid) { $p = omk_get('properties', ['term' => 'dcterms:creator']); $pid = $p[0]['o:id'] ?? 2; }
            $data['dcterms:creator'] = [['type' => 'literal', 'property_id' => (int)$pid, '@value' => $me]];
            $body = json_encode($data);
        }
    }
}
$url = OMEKA_API . $path . ($params ? '?' . http_build_query($params) : '');

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST  => $method,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER         => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
]);
if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);

$resp = curl_exec($ch);
if ($resp === false) {
    http_response_code(502);
    header('Content-Type: application/json');
    echo json_encode(['errors' => ['proxy' => 'Base commune injoignable : ' . curl_error($ch)]]);
    exit;
}
$status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
$hsize  = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

$headers = substr($resp, 0, $hsize);
if (preg_match('/^Omeka-S-Total-Results:\s*(\d+)/mi', $headers, $m)) header('Omeka-S-Total-Results: ' . $m[1]);
http_response_code($status);
header('Content-Type: application/json; charset=utf-8');
echo substr($resp, $hsize);
