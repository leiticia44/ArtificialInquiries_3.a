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
$url = OMEKA_API . $path . ($params ? '?' . http_build_query($params) : '');

$method = $_SERVER['REQUEST_METHOD'];
$body = file_get_contents('php://input');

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
