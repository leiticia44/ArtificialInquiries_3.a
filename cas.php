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

$r = http_get(CAS . '/p3/serviceValidate?' . http_build_query(['service' => $service, 'ticket' => $_GET['ticket'], 'format' => 'JSON']));
$user = null;
$j = json_decode($r, true);
if (is_array($j)) {
    $user = $j['serviceResponse']['authenticationSuccess']['user'] ?? null;
} elseif (preg_match('#<cas:user>([^<]+)</cas:user>#', $r, $m)) {   // réponse XML
    $user = trim($m[1]);
}
if (!$user) back($return, ['auth_error' => 'Le CAS Paris 8 n’a pas validé le ticket.']);

back($return, ['auth_token' => make_token($user, 'cas'), 'auth_user' => $user, 'auth_provider' => 'CAS Paris 8']);
