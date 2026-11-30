<?php
/*
 * Connexion GitHub (OAuth).
 * 1) github.php?return=<page>  → redirection vers GitHub
 * 2) GitHub revient sur github.php?code=…&state=… → le serveur échange le code
 *    (avec le secret client, gardé dans config.php) et récupère le login GitHub.
 */
require __DIR__ . '/auth.php';
$c = cfg();

if (empty($_GET['code'])) {
    $return = safe_return($_GET['return'] ?? null);
    $state = make_token($return, 'state');            // protège contre les fausses réponses
    header('Location: https://github.com/login/oauth/authorize?' . http_build_query([
        'client_id' => $c['github_client_id'] ?? '',
        'redirect_uri' => 'https://leiticia44.alwaysdata.net/github.php',
        'scope' => 'read:user',
        'state' => $state,
    ]));
    exit;
}

$st = check_token($_GET['state'] ?? '');
$return = safe_return($st['u'] ?? null);
if (!$st || $st['p'] !== 'state') back($return, ['auth_error' => 'Connexion GitHub refusée (state invalide).']);

$ch = curl_init('https://github.com/login/oauth/access_token');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
    CURLOPT_POSTFIELDS => http_build_query([
        'client_id' => $c['github_client_id'] ?? '',
        'client_secret' => $c['github_client_secret'] ?? '',
        'code' => $_GET['code'],
        'redirect_uri' => 'https://leiticia44.alwaysdata.net/github.php',
    ]),
]);
$tok = json_decode((string)curl_exec($ch), true);
if (empty($tok['access_token'])) back($return, ['auth_error' => 'GitHub n’a pas accepté la connexion.']);

$user = json_decode(http_get('https://api.github.com/user', [
    'Authorization: Bearer ' . $tok['access_token'], 'User-Agent: artinq-3a', 'Accept: application/vnd.github+json',
]), true);
if (empty($user['login'])) back($return, ['auth_error' => 'Impossible de lire le compte GitHub.']);

back($return, ['auth_token' => make_token($user['login'], 'github'), 'auth_user' => $user['login'], 'auth_provider' => 'GitHub']);
