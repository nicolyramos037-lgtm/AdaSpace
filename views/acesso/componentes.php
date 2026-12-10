<?php
function iconeAcesso(string $nome): string
{
    $traços = [
        "user" => '<circle cx="12" cy="7" r="4"/><path d="M3 22v-1a6 6 0 0 1 6-6h6a6 6 0 0 1 6 6v1z"/>',
        "mail" => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m3 6 9 7 9-7"/>',
        "lock" => '<rect x="4" y="10" width="16" height="12" rx="2"/><path d="M7 10V6a5 5 0 0 1 10 0v4m-5 5v2"/>',
        "eye" => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m3 3 18 18"/>',
        "bell" => '<path d="M4 17h16l-2-3V9a6 6 0 0 0-12 0v5zm6 3a2 2 0 0 0 4 0M12 2V1"/>',
        "building" => '<path d="M3 22V3h13v19m0-12h5v12M1 22h22M8 22v-5h3v5M7 7h1m3 0h1M7 12h1m3 0h1"/>',
        "image" => '<rect x="2" y="3" width="20" height="18" rx="2"/><circle cx="8" cy="8" r="2"/><path d="m2 18 6-6 4 4 4-5 6 7"/>',
        "plant" => '<path d="M12 22v-9m0 4C5 17 2 13 2 5c7 0 10 4 10 12zm0-3C12 7 16 4 22 4c0 7-4 10-10 10z"/>',
        "laptop" => '<rect x="4" y="3" width="16" height="14" rx="1"/><path d="m4 17-3 4h22l-3-4"/>',
        "study" => '<path d="m1 9 11-6 11 6-11 6zm5 3v6c4 4 8 4 12 0v-6m4-2v8"/>',
        "work" => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M8 7V3h8v4M2 13h20m-12 0v3h4v-3"/>',
        "book" => '<path d="M12 5C8 2 5 2 2 3v17c4-1 7-1 10 2 3-3 6-3 10-2V3c-3-1-6-1-10 2v17"/>',
        "people" => '<circle cx="12" cy="6" r="3"/><path d="M6 22v-3a6 6 0 0 1 12 0v3zM6 8a3 3 0 1 0-1 6m13-6a3 3 0 1 1 1 6M4 16a4 4 0 0 0-3 4v1h3m16-5a4 4 0 0 1 3 4v1h-3"/>',
        "rocket" => '<path d="M8 16c2-8 7-13 14-14 0 7-5 12-13 15zm0-6-4 1-3 5 7-1m6 1-1 4-5 3 1-6M5 19l-3 3"/><circle cx="16" cy="8" r="2"/>',
    ];
    return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">' . $traços[$nome] . '</svg>';
}

function etapasAcesso(array $nomes, string $classe = ""): void
{
    echo '<ol class="acesso-etapas ' . $classe . '" aria-label="Etapas">';
    foreach ($nomes as $indice => $nome) {
        echo '<li' . ($indice === 0 ? ' aria-current="step"' : '') . '><span>' . ($indice + 1) . '</span>' . htmlspecialchars($nome) . '</li>';
    }
    echo '</ol>';
}
