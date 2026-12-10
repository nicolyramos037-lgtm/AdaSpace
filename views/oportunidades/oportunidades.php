<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/OportunidadeController.php";
require_once __DIR__ . "/../../controllers/FavoritoController.php";

$id_usuario = $_SESSION["id_usuario"];

$oportunidadeController = new OportunidadeController();
$favoritoController = new FavoritoController();

$oportunidades = $oportunidadeController->listarOportunidadesPorUsuario(
    $id_usuario
);

$rotulos = [
    "EMPREGO" => "Emprego",
    "ESTAGIO" => "Estágio",
    "APRENDIZ" => "Aprendiz",
    "FREELANCE" => "Freelance",
    "VOLUNTARIADO" => "Voluntariado",
    "OUTRA" => "Outra",
    "REMOTO" => "Remoto",
    "PRESENCIAL" => "Presencial",
    "HIBRIDO" => "Híbrido",
];
$opcoesTipo = array_unique(array_column($oportunidades, "tipo"));
$opcoesModalidade = array_unique(array_column($oportunidades, "modalidade"));
sort($opcoesTipo);
sort($opcoesModalidade);

$tipo = is_string($_GET["tipo"] ?? null) && in_array($_GET["tipo"], $opcoesTipo, true)
    ? $_GET["tipo"] : "";
$modalidade = is_string($_GET["modalidade"] ?? null) && in_array($_GET["modalidade"], $opcoesModalidade, true)
    ? $_GET["modalidade"] : "";
$busca = is_string($_GET["busca"] ?? null) ? mb_substr(trim($_GET["busca"]), 0, 120) : "";
$vagas = array_filter($oportunidades, static fn ($vaga) =>
    ($tipo === "" || $vaga["tipo"] === $tipo)
    && ($modalidade === "" || $vaga["modalidade"] === $modalidade)
    && ($busca === "" || mb_stripos(implode(" ", [$vaga["titulo"], $vaga["empresa"], $vaga["descricao"], $vaga["local_oportunidade"] ?? ""]), $busca) !== false)
);
$totalVagas = count($vagas);
$filtrosAtivos = $tipo !== "" || $modalidade !== "" || $busca !== "";
$vagasSalvas = $favoritoController->listarOportunidades($id_usuario);
$idsSalvos = array_map("intval", array_column($vagasSalvas, "id_oportunidade"));

require_once __DIR__ . "/../../config/csrf.php";
$csrfTokenFormulario = validarFormularioCsrf("favoritos");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_oportunidade = intval($_POST["id_oportunidade"]);

    $favoritoController->adicionarOportunidade(
        $id_usuario,
        $id_oportunidade
    );

    $filtros = array_filter(["tipo" => $tipo, "modalidade" => $modalidade, "busca" => $busca]);
    $destino = "/ProjetoConectaTI/ConectaTI/views/oportunidades/oportunidades.php";
    header("Location: " . $destino . ($filtros ? "?" . http_build_query($filtros) : ""));
    exit;
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">

    <link rel="stylesheet" href="../../public/css/adaptacao.css?v=<?= filemtime(__DIR__ . "/../../public/css/adaptacao.css") ?>">

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Oportunidades - AdaSpace</title>

</head>

<body class="app-shell editorial-app" data-module="oportunidades" data-page="oportunidades">

    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="app-content editorial-main" id="adaspace-content" tabindex="-1">

        <header class="ed-hero ed-hero--vagas">
            <p class="ed-kicker">Caderno de carreira</p>
            <h1>Oportunidades</h1>
            <p>Encontre vagas, estágios e projetos nas áreas de tecnologia que você acompanha.</p>
        </header>
        <form class="ed-toolbar" method="get" aria-label="Filtrar oportunidades">
            <div class="ed-search"><input type="search" name="busca" aria-label="Buscar por vaga, empresa ou local" placeholder="Buscar por vaga, empresa ou local…" value="<?= htmlspecialchars($busca) ?>" maxlength="120"></div>
            <?php foreach (["tipo" => ["Tipos de vaga", $tipo, $opcoesTipo], "modalidade" => ["Modalidades", $modalidade, $opcoesModalidade]] as $campo => [$rotulo, $atual, $opcoes]): ?>
                <div><select name="<?= $campo ?>" aria-label="<?= $rotulo ?>">
                    <option value=""><?= $rotulo ?></option>
                    <?php foreach ($opcoes as $opcao): ?>
                        <option value="<?= htmlspecialchars($opcao) ?>"<?= $atual === $opcao ? " selected" : "" ?>><?= htmlspecialchars($rotulos[$opcao] ?? $opcao) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <?php endforeach; ?>
            <button type="submit" class="ed-button">Buscar →</button>
            <?php if ($filtrosAtivos): ?><a class="ed-pill" href="oportunidades.php">Limpar filtros</a><?php endif; ?>
        </form>
        <nav class="ed-toolbar" aria-label="Categorias de oportunidades">
            <?php foreach (["", ...$opcoesTipo] as $opcao): ?>
                <a class="ed-pill" href="?<?= htmlspecialchars(http_build_query(["tipo" => $opcao, "modalidade" => $modalidade, "busca" => $busca])) ?>"<?= $tipo === $opcao ? ' aria-current="page"' : "" ?>><?= htmlspecialchars($rotulos[$opcao] ?? ($opcao ?: "Todas")) ?></a>
            <?php endforeach; ?>
        </nav>
        <section class="ed-section" aria-labelledby="career-list-title">
            <div class="ed-title"><h2 id="career-list-title">Oportunidades para você</h2><small><?= $totalVagas ?> <?= $totalVagas === 1 ? "resultado" : "resultados" ?></small></div>
                    <?php if (!$vagas): ?>
                        <div class="ed-empty">
                            <?php if ($filtrosAtivos): ?>
                                <p>Nenhuma oportunidade corresponde aos filtros selecionados.</p>
                            <?php else: ?>
                                <p>Ainda não há oportunidades para suas áreas de interesse.</p>
                                <a href="../perfil/perfil.php">Ver minhas áreas de interesse</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($vagas): ?>
                    <div class="ed-grid">
                        <?php foreach ($vagas as $vaga): ?>
                            <?php
                            $local = trim($vaga["local_oportunidade"] ?? "");
                            $prazo = empty($vaga["data_limite"]) ? false : strtotime($vaga["data_limite"]);
                            $modalidadeVaga = $rotulos[$vaga["modalidade"]] ?? $vaga["modalidade"];
                            ?>
                            <article class="ed-card">
                                <header>
                                    <div class="ed-toolbar">
                                        <span class="ed-tag ed-tag--ok"><?= htmlspecialchars($rotulos[$vaga["tipo"]] ?? $vaga["tipo"]) ?></span>
                                        <span class="ed-tag"><?= htmlspecialchars($modalidadeVaga) ?></span>
                                    </div>
                                    <div class="ed-card__top">
                                        <span class="ed-avatar ed-avatar--empresa" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr(trim($vaga["empresa"]), 0, 2))) ?></span>
                                        <div>
                                            <h3><?= htmlspecialchars($vaga["titulo"]) ?></h3>
                                            <p class="career-card__company">
                                                <?php if (!empty($vaga["id_usuario_empresa"])): ?>
                                                    <a href="../perfil/publico.php?id=<?= (int) $vaga["id_usuario_empresa"] ?>"><?= htmlspecialchars($vaga["empresa"]) ?></a>
                                                <?php else: ?>
                                                    <?= htmlspecialchars($vaga["empresa"]) ?>
                                                <?php endif; ?>
                                                <?php if ($local !== "" && strcasecmp($local, $modalidadeVaga) !== 0): ?>
                                                    <span> · <?= htmlspecialchars($local) ?></span>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </div>
                                </header>
                                <p class="ed-text"><?= nl2br(htmlspecialchars($vaga["descricao"])) ?></p>
                                <?php if ($prazo !== false): ?>
                                    <p class="career-card__deadline">
                                        Prazo para inscrição
                                        <time datetime="<?= date("Y-m-d", $prazo) ?>"><?= date("d/m/Y", $prazo) ?></time>
                                    </p>
                                <?php endif; ?>
                                <footer class="ed-row">
                                    <?php if (!empty($vaga["link"])): ?>
                                        <a class="ed-button" href="<?= htmlspecialchars($vaga["link"]) ?>" target="_blank" rel="noopener">
                                            Ver oportunidade <span aria-hidden="true">↗</span>
                                        </a>
                                    <?php endif; ?>
                                    <form method="post">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfTokenFormulario) ?>">
                                        <input type="hidden" name="id_oportunidade" value="<?= (int) $vaga["id_oportunidade"] ?>">
                                        <?php if (in_array((int) $vaga["id_oportunidade"], $idsSalvos, true)): ?>
                                            <a class="ed-pill" href="#vagas-salvas">★ Salva</a>
                                        <?php else: ?>
                                            <button class="ed-pill" type="submit">☆ Salvar</button>
                                        <?php endif; ?>
                                    </form>
                                </footer>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </section>

        <section class="ed-surface ed-section" aria-labelledby="vagas-salvas">
            <div class="ed-title"><h2 id="vagas-salvas">Vagas salvas</h2><a href="../favoritos/favoritos.php?categoria=oportunidade">Ver todos os favoritos →</a></div>
            <?php if (!$vagasSalvas): ?><p>As vagas que você favoritar aparecerão aqui.</p><?php endif; ?>
            <ul class="ed-list">
                <?php foreach (array_slice($vagasSalvas, 0, 4) as $salva): ?>
                    <li class="ed-card"><div class="ed-row"><div>
                        <strong><?= htmlspecialchars($salva["titulo"]) ?></strong>
                        <p><?= htmlspecialchars($salva["empresa"]) ?> · <?= htmlspecialchars($rotulos[$salva["tipo"]] ?? $salva["tipo"]) ?></p>
                    </div>
                    <?php if (!empty($salva["link"])): ?><a class="ed-pill" href="<?= htmlspecialchars($salva["link"]) ?>" target="_blank" rel="noopener">Ver vaga ↗</a><?php endif; ?>
                    </div></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </main>

</body>

</html>