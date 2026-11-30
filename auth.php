<?php
/*
 * Outils communs aux connexions GitHub et CAS.
 * Après une connexion réussie, le serveur crée un « jeton maison » signé
 * (HMAC) que la page renvoie ensuite au relais proxy.php.
 */
ini_set('display_errors', '0');

function cfg(): array {
    $c = @include __DIR__ . '/config.php';
    return is_array($c) ? $c : [];
}
function secret(): string {           // dérivé de la clé gardée sur le serveur
    return hash('sha256', (cfg()['key_credential'] ?? '') . '|artinq-3a');
}
function b64u(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function ub64u(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/')); }

/* jeton valable 8 heures */
function make_token(string $user, string $provider): string {
    $data = b64u(json_encode(['u' => $user, 'p' => $provider, 'exp' => time() + 8 * 3600]));
    return $data . '.' . b64u(hash_hmac('sha256', $data, secret(), true));
}
function check_token(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 2) return null;
    [$data, $sig] = $parts;
    if (!hash_equals(b64u(hash_hmac('sha256', $data, secret(), true)), $sig)) return null;
    $j = json_decode(ub64u($data), true);
    return (is_array($j) && ($j['exp'] ?? 0) > time()) ? $j : null;
}

/* on ne renvoie l'utilisateur que vers ses propres pages */
function safe_return(?string $url): string {
    $ok = ['https://leiticia44.github.io/', 'https://leiticia44.alwaysdata.net/', 'http://localhost/'];
    foreach ($ok as $p) if ($url && strpos($url, $p) === 0) return strtok($url, '#');
    return 'https://leiticia44.github.io/ArtificialInquiries_3.a/response.html';
}
function back(string $return, array $hash): void {
    header('Location: ' . $return . '#' . http_build_query($hash));
    exit;
}
function http_get(string $url, array $headers = []): string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => $headers]);
    return (string)curl_exec($ch);
}
