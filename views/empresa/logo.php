<?php
require_once __DIR__ . "/../../config/logo-empresa.php";

$arquivo = $_GET["arquivo"] ?? "";
if (!is_string($arquivo) || !preg_match('/\A[a-f0-9]{40}\.(png|jpg|svg)\z/', $arquivo, $partes)) {
    http_response_code(404);
    exit;
}
$caminho = EMPRESA_LOGOS . "/" . $arquivo . ".asset";
if (!is_file($caminho)) {
    http_response_code(404);
    exit;
}

$tipos = ["png" => "image/png", "jpg" => "image/jpeg", "svg" => "image/svg+xml"];
header("Content-Type: " . $tipos[$partes[1]]);
header("X-Content-Type-Options: nosniff");
header("Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline'");
header("Cache-Control: public, max-age=86400");
readfile($caminho);
