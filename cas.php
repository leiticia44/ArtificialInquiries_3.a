<?php
/*
 * Connexion CAS de l'université Paris 8.
 * 1) cas.php?return=<page> → redirection vers le CAS
 * 2) le CAS revient sur cas.php?return=…&ticket=… → le serveur valide le ticket.
 */
require __DIR__ . '/auth.php';
const CAS = 'https://cas.univ-paris8.fr/cas';

$return = safe_return($_GET['return'] ?? null);
$service = 'https://leiticia44.alwaysdata.net/cas.php?return=' . urlencode($return);

if (empty($_GET['ticket'])) {
    header('Location: ' . CAS . '/login?service=' . urlencode($service));
    exit;
}

/* appel au CAS ; renvoie [code HTTP, texte, erreur réseau] */
function cas_get(string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => true]);
    $body = (string)curl_exec($ch);
    return [curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $body, curl_error($ch)];
}

$q = http_build_query(['service' => $service, 'ticket' => $_GET['ticket']]);
$user = null; $why = '';

/* CAS 2/3 : réponse XML <cas:user>…</cas:user> (un ticket ne sert qu'une fois : un seul essai) */
foreach (['/p3/serviceValidate', '/serviceValidate'] as $path) {
    [$code, $r, $err] = cas_get(CAS . $path . '?' . $q);
    if ($err) { $why = 'réseau : ' . $err; continue; }
    if ($code === 404) { $why = $path . ' introuvable'; continue; }       // version non disponible : on essaie la suivante
    if (preg_match('#<cas:user>\s*([^<]+?)\s*</cas:user>#', $r, $m)) { $user = $m[1]; break; }
    if (preg_match('#<cas:authenticationFailure[^>]*code="([^"]+)"[^>]*>\s*([^<]*)#', $r, $m)) {
        $why = $m[1] . ' ' . trim($m[2]);
    } else {
        $why = 'réponse HTTP ' . $code . ' : ' . substr(trim(strip_tags($r)), 0, 120);
    }
    break;                                                              // le ticket est consommé
}

if (!$user) back($return, ['auth_error' => 'Le CAS Paris 8 n’a pas validé le ticket (' . $why . ').']);

back($return, ['auth_token' => make_token($user, 'cas'), 'auth_user' => $user, 'auth_provider' => 'CAS Paris 8']);
