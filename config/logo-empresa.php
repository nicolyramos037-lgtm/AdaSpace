<?php
const EMPRESA_LOGOS = __DIR__ . "/../public/uploads/empresa";

function validarLogoEmpresa(array $arquivo): string
{
    if (($arquivo["error"] ?? null) !== UPLOAD_ERR_OK
        || ($arquivo["size"] ?? 0) < 1
        || $arquivo["size"] > 5 * 1024 * 1024
        || !is_uploaded_file($arquivo["tmp_name"])) {
        throw new InvalidArgumentException("Envie um logotipo de até 5 MB.");
    }

    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo["tmp_name"]);
    if (in_array($tipo, ["image/png", "image/jpeg"], true)
        && (getimagesize($arquivo["tmp_name"])["mime"] ?? null) === $tipo) {
        return $tipo === "image/png" ? "png" : "jpg";
    }
    if (in_array($tipo, ["image/svg+xml", "application/xml", "text/xml", "text/plain"], true)) {
        $documento = new DOMDocument();
        if ($documento->load($arquivo["tmp_name"], LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
            && $documento->doctype === null
            && $documento->documentElement?->localName === "svg"
            && $documento->documentElement->namespaceURI === "http://www.w3.org/2000/svg") {
            return "svg";
        }
    }
    throw new InvalidArgumentException("Use um logotipo em PNG, JPG ou SVG.");
}
