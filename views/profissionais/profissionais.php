<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/ProfissionalController.php";
require_once __DIR__ . "/../../controllers/PerfilUsuarioController.php";

$publico = "/ProjetoConectaTI/ConectaTI/public";
$views = "/ProjetoConectaTI/ConectaTI/views";
$assets = "$publico/images/diretorio";
$busca = is_string($_GET["q"] ?? null) ? mb_substr(trim($_GET["q"]), 0, 100) : "";
$areaInicial = is_string($_GET["area"] ?? null) ? trim($_GET["area"]) : "";
$controller = new ProfissionalController();
$perfilController = new PerfilUsuarioController();
$mentoras = $controller->listarMentorasAprovadas();
$idsMentoras = array_map("intval", array_column($mentoras, "id_profissional"));
$recomendadas = array_filter(
    $controller->listarProfissionaisPorUsuario((int) $_SESSION["id_usuario"]),
    static fn ($perfil) => !in_array((int) $perfil["id_profissional"], $idsMentoras, true)
);

$externas = [
    ["Camila Maia", "Engenheira de software back-end", "Desenvolvimento Web", ["Python", "Código aberto"],
        "https://github.com/camilamaia.png?size=512", "https://www.linkedin.com/in/cmaiacd/", "LinkedIn"],
    ["Jessica Temporal", "Developer Advocate", "Dados", ["Ciência de Dados", "Python"],
        "https://github.com/jtemporal.png?size=512", "https://jtemporal.com/sobre/#entre-em-contato", "Formulário de contato"],
    ["Andressa Nunes", "Líder de UX e DesignOps", "Design de Produto", ["UX Design", "DesignOps"],
        "https://adplist-bucket.s3.amazonaws.com/media/profile_photos/f58142c631fd47458e2706bfb1993be4h9AY9.webp",
        "https://adplist.org/mentors/andressa-nunes", "Perfil no ADPList"],
];

$idsEmDestaque = array_fill_keys(array_merge($idsMentoras, array_column($recomendadas, "id_profissional")), true);
$outrasProfissionais = array_filter($controller->listarProfissionais(),
    static fn ($perfil) => !isset($idsEmDestaque[$perfil["id_profissional"]]));
$perfis = [];
$areas = [];
foreach (["mentoras-comunidade" => $mentoras, "profissionais-recomendadas" => $recomendadas, "comunidade" => $outrasProfissionais] as $grupo => $registros) {
    foreach ($registros as $registro) {
        $usuario = (int) $registro["id_usuario"];
        $dados = $perfilController->buscarDadosPublicos($usuario);
        $foto = $perfilController->imagemPublicaSegura($dados["foto_perfil"] ?? $registro["foto"] ?? "");
        $especialidades = array_values(array_filter(explode("||", $registro["areas"] ?? "")));
        if ($especialidades === []) {
            $especialidades = array_column(array_filter(
                $perfilController->listarAreasPublicas($usuario),
                static fn ($area) => (int) $area["selecionada"] === 1
            ), "nome");
        }
        $areas = array_merge($areas, $especialidades);
        $perfis[] = [
            "nome" => $registro["nome"], "cargo" => $registro["cargo"], "empresa" => $registro["empresa"],
            "foto" => $foto, "areas" => $especialidades, "grupo" => $grupo,
            "tags" => array_slice($perfilController->listarHabilidadesPublicas($usuario), 0, 3),
            "sobre" => mb_strimwidth(trim((string) ($dados["sobre"] ?? $registro["biografia"] ?? "")), 0, 170, "…"),
            "url" => "$views/profissionais/perfil.php?id=" . (int) $registro["id_profissional"],
        ];
    }
}
foreach ($externas as [$nome, $cargo, $area, $tags, $foto, $url, $contato]) {
    if (in_array($nome, array_column($perfis, "nome"), true)) {
        continue;
    }
    $areas[] = $area;
    $perfis[] = [
        "nome" => $nome, "cargo" => $cargo, "empresa" => "", "foto" => $foto,
        "areas" => [$area], "grupo" => "externo", "tags" => $tags, "url" => $url, "contato" => $contato,
    ];
}
$areas = array_unique($areas);
natcasesort($areas);
$areaInicial = in_array($areaInicial, $areas, true) ? $areaInicial : "";

function diretorioTexto($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

function diretorioIcone(string $nome): string
{
    $icones = [
        "todos" => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4"/>',
        "codigo" => '<path d="m8 6-6 6 6 6m8-12 6 6-6 6m-3-14-2 20"/>',
        "dados" => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 4 16 4 16 0V5M4 12c0 4 16 4 16 0"/>',
        "design" => '<path d="m3 17 13-13 4 4L7 21H3zm11-11 4 4"/>',
        "seguranca" => '<path d="m12 2 8 4v6c0 5-4 8-8 10-4-2-8-5-8-10V6z"/>',
        "busca" => '<circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/>',
        "filtros" => '<path d="M3 6h18M3 12h18M3 18h18m-5-15v6m-8 0v6m6 0v6"/>',
        "trabalho" => '<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V4h8v3M3 13h18"/>',
        "seta" => '<path d="M3 12h17m-6-6 6 6-6 6"/>',
    ];
    return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $icones[$nome] . '</svg>';
}

$abas = [
    "todos-os-perfis" => "Todos os perfis",
    "mentoras-comunidade" => "Mentoras",
    "profissionais-recomendadas" => "Para você",
];
$iconesAreas = [
    "Desenvolvimento Web" => "codigo", "Programação" => "codigo", "Dados" => "dados",
    "Design de Produto" => "design", "Segurança da Informação" => "seguranca",
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profissionais - AdaSpace</title>
    <link rel="stylesheet" href="<?= $publico ?>/css/style.css?v=<?= filemtime(__DIR__ . "/../../public/css/style.css") ?>">
    <link rel="stylesheet" href="<?= $publico ?>/css/profissionais.css?v=<?= filemtime(__DIR__ . "/../../public/css/profissionais.css") ?>">
    <link rel="stylesheet" href="<?= $publico ?>/css/cartoes-viraveis.css?v=<?= filemtime(__DIR__ . "/../../public/css/cartoes-viraveis.css") ?>">
    <script src="<?= $publico ?>/js/cartoes-viraveis.js?v=<?= filemtime(__DIR__ . "/../../public/js/cartoes-viraveis.js") ?>" defer></script>
    <script src="<?= $publico ?>/js/profissionais.js?v=<?= filemtime(__DIR__ . "/../../public/js/profissionais.js") ?>" defer></script>
</head>
<body class="app-shell diretorio-page" data-module="profissionais" data-page="profissionais">
    <?php require __DIR__ . "/../menu/menu.php"; ?>
    <main id="adaspace-content" class="app-content diretorio-main" tabindex="-1">
        <section class="diretorio-painel" aria-labelledby="diretorio-titulo">
            <div class="diretorio-janela" aria-hidden="true">
                <span>✦</span><div><span>−</span><span>□</span><span>×</span></div>
            </div>
            <header class="diretorio-cabecalho">
                <h1 id="diretorio-titulo">
                    <span class="diretorio-papel-titulo" aria-hidden="true"></span>
                    <span class="diretorio-sr">Profissionais</span>
                    <?php foreach (str_split("profissionais") as $indice => $letra): ?>
                        <img class="diretorio-glifo" aria-hidden="true" alt="" src="<?= $assets ?>/titulo-<?= $letra ?>.png" style="--ordem: <?= $indice ?>">
                    <?php endforeach; ?>
                </h1>
                <img class="diretorio-computador-pixel" src="<?= $assets ?>/computador-estudos-pixel.png" alt="" width="147" height="131">
                <div class="diretorio-balao">
                    <div class="diretorio-balao-conteudo">
                        <span class="diretorio-sr">Seu futuro começa no próximo comando.</span>
                        <p aria-hidden="true">Seu futuro começa no<br>próximo comando.<span class="diretorio-cursor">_</span></p>
                    </div>
                </div>
            </header>
            <nav class="diretorio-abas" aria-label="Exibir perfis">
                <?php foreach ($abas as $id => $rotulo): ?>
                    <a id="<?= $id ?>" href="#<?= $id ?>" data-directory-tab<?= $id === "todos-os-perfis" ? ' aria-current="true"' : "" ?>><?= $rotulo ?></a>
                <?php endforeach; ?>
            </nav>

            <div class="diretorio-controles">
                <form class="diretorio-busca" role="search" aria-label="Pesquisar perfis">
                    <label for="diretorio-nome"><?= diretorioIcone("busca") ?><span class="diretorio-sr">Buscar por nome, empresa ou cargo</span></label>
                    <input id="diretorio-nome" name="q" type="search" maxlength="100" placeholder="Buscar por nome, empresa ou cargo" value="<?= diretorioTexto($busca) ?>">
                </form>
                <details class="diretorio-filtros">
                    <summary><?= diretorioIcone("filtros") ?> Filtros</summary>
                    <div>
                        <label for="diretorio-area">Área de atuação</label>
                        <select id="diretorio-area">
                            <option value="">Todas as áreas</option>
                            <?php foreach ($areas as $area): ?>
                                <option value="<?= diretorioTexto($area) ?>"<?= $area === $areaInicial ? " selected" : "" ?>><?= diretorioTexto($area) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" data-directory-clear>Limpar filtros</button>
                    </div>
                </details>
            </div>

            <div class="diretorio-areas" role="group" aria-label="Área de atuação">
                <button type="button" data-directory-area="" aria-pressed="true"><?= diretorioIcone("todos") ?><span>Todas</span></button>
                <?php foreach ($areas as $area): ?>
                    <button type="button" data-directory-area="<?= diretorioTexto($area) ?>" aria-pressed="false"><?= diretorioIcone($iconesAreas[$area] ?? "codigo") ?><span><?= diretorioTexto($area) ?></span></button>
                <?php endforeach; ?>
            </div>

            <div class="diretorio-grade">
                <?php foreach ($perfis as $indicePerfil => $perfil): ?>
                    <?php
                    $externo = $perfil["grupo"] === "externo";
                    $cargo = implode(" · ", array_filter([$perfil["cargo"], $perfil["empresa"]]));
                    $tipo = match ($perfil["grupo"]) {
                        "mentoras-comunidade" => "Mentora da comunidade",
                        "profissionais-recomendadas" => "Recomendada para você",
                        "externo" => "Perfil público externo",
                        default => "Profissional da comunidade",
                    };
                    ?>
                    <article class="diretorio-card story-card" data-directory-group="<?= $perfil["grupo"] ?>"
                        data-directory-areas="<?= diretorioTexto(implode("||", $perfil["areas"])) ?>"
                        data-directory-search="<?= diretorioTexto($perfil["nome"] . " " . $cargo) ?>">
                        <div class="story-turn">
                            <div class="story-face story-front">
                                <div class="diretorio-retrato-moldura" aria-hidden="true">
                                    <span class="diretorio-inicial"><?= diretorioTexto(mb_strtoupper(mb_substr($perfil["nome"], 0, 1))) ?></span>
                                    <?php if ($perfil["foto"] !== ""): ?>
                                        <img class="diretorio-retrato" src="<?= diretorioTexto($perfil["foto"]) ?>" alt="" width="300" height="284" loading="lazy" referrerpolicy="no-referrer">
                                    <?php endif; ?>
                                </div>
                                <div class="diretorio-card-corpo">
                                    <h3 class="diretorio-nome"><?= diretorioTexto($perfil["nome"]) ?></h3>
                                    <?php if ($cargo !== ""): ?><p class="diretorio-cargo"><?= diretorioTexto($cargo) ?></p><?php endif; ?>
                                    <p class="diretorio-tipo"><?= diretorioTexto($tipo) ?></p>
                                </div>
                                <button class="diretorio-virar" type="button" data-story-open disabled aria-expanded="false"
                                    aria-controls="diretorio-perfil-<?= $indicePerfil ?>"
                                    aria-label="Ver detalhes de <?= diretorioTexto($perfil["nome"]) ?>"></button>
                            </div>
                            <div class="story-face story-back diretorio-card-corpo" id="diretorio-perfil-<?= $indicePerfil ?>">
                                <h3 class="diretorio-nome" tabindex="-1"><?= diretorioTexto($perfil["nome"]) ?></h3>
                                <?php if ($cargo !== ""): ?><p class="diretorio-cargo"><?= diretorioIcone("trabalho") ?> <?= diretorioTexto($cargo) ?></p><?php endif; ?>
                                <p class="diretorio-tipo"><?= diretorioTexto($tipo) ?></p>
                                <?php if (!empty($perfil["sobre"])): ?>
                                    <p class="diretorio-sobre"><?= diretorioTexto($perfil["sobre"]) ?></p>
                                <?php endif; ?>
                                <?php if ($perfil["areas"] || $perfil["tags"]): ?>
                                    <dl class="diretorio-dados">
                                        <?php if ($perfil["areas"]): ?>
                                            <div><dt>Área de atuação</dt><dd><?= diretorioTexto(implode(" · ", $perfil["areas"])) ?></dd></div>
                                        <?php endif; ?>
                                        <?php if ($perfil["tags"]): ?>
                                            <div><dt>Habilidades</dt><dd><?= diretorioTexto(implode(" · ", $perfil["tags"])) ?></dd></div>
                                        <?php endif; ?>
                                    </dl>
                                <?php endif; ?>
                                <a class="diretorio-contato" href="<?= diretorioTexto($perfil["url"] . ($externo ? "" : "#contato")) ?>" <?= $externo ? 'target="_blank" rel="noopener noreferrer"' : "" ?>>
                                    <?= diretorioTexto($perfil["contato"] ?? "Ver perfil e contato") ?> <?= diretorioIcone("seta") ?>
                                    <span class="diretorio-sr"> de <?= diretorioTexto($perfil["nome"]) ?></span>
                                </a>
                                <button class="diretorio-voltar" type="button">Voltar ao retrato</button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="diretorio-vazio" data-directory-empty hidden>
                <img src="<?= $publico ?>/img/editorial/caderno-computador.webp" alt="" width="100" height="80">
                <p role="status"></p>
            </div>
        </section>

    </main>
</body>
</html>
