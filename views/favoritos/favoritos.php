<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/FavoritoController.php";

$id_usuario = $_SESSION["id_usuario"];
$nome = $_SESSION["nome"];

$favoritoController = new FavoritoController();


// REMOVER FAVORITO

require_once __DIR__ . "/../../config/csrf.php";
$csrfTokenFormulario = validarFormularioCsrf("favoritos");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tipo = $_POST["tipo"] ?? "";
    $id = intval($_POST["id"] ?? 0);

    if ($id > 0) {

        if ($tipo === "conteudo") {

            $favoritoController->removerConteudo(
                $id_usuario,
                $id
            );

        } elseif ($tipo === "curso") {

            $favoritoController->removerCurso(
                $id_usuario,
                $id
            );

        } elseif ($tipo === "evento") {

            $favoritoController->removerEvento(
                $id_usuario,
                $id
            );

        } elseif ($tipo === "oportunidade") {

            $favoritoController->removerOportunidade(
                $id_usuario,
                $id
            );
        }
    }

    header("Location: /ProjetoConectaTI/ConectaTI/views/favoritos/favoritos.php");
    exit;
}


// LISTAR FAVORITOS

$conteudos = $favoritoController->listarConteudos($id_usuario);

$cursos = $favoritoController->listarCursos($id_usuario);

$eventos = $favoritoController->listarEventos($id_usuario);

$oportunidades = $favoritoController->listarOportunidades($id_usuario);

$grupos = [
    "conteudo" => ["Conteúdos", "Conteúdos favoritos", "▤", $conteudos, "../conteudos/visualizar.php?id="],
    "curso" => ["Cursos", "Cursos favoritos", "◇", $cursos, "../cursos/detalhes.php?id="],
    "evento" => ["Eventos", "Eventos favoritos", "▦", $eventos, "../eventos/eventos.php#evento-"],
    "oportunidade" => ["Oportunidades", "Oportunidades favoritas", "▣", $oportunidades, ""],
];
$categoria = $_GET["categoria"] ?? "";
$categoria = is_string($categoria) && isset($grupos[$categoria]) ? $categoria : "";
$busca = is_string($_GET["busca"] ?? null) ? mb_substr(trim($_GET["busca"]), 0, 120) : "";
$ordem = ($_GET["ordem"] ?? "") === "titulo" ? "titulo" : "";
$total = count($conteudos) + count($cursos) + count($eventos) + count($oportunidades);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Meus favoritos · AdaSPACE</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/adaptacao.css?v=<?= filemtime(__DIR__ . "/../../public/css/adaptacao.css") ?>">
</head>
<body class="app-shell editorial-app" data-module="favoritos" data-page="favoritos">
<?php require __DIR__ . "/../menu/menu.php"; ?>
<main class="app-content editorial-main" id="adaspace-content" tabindex="-1">
    <header class="ed-hero ed-hero--favoritos">
        <h1>Meus favoritos</h1>
        <p>Tudo o que você salvou no AdaSPACE, reunido em um só lugar.</p>
    </header>
    <ul class="ed-stats" aria-label="Resumo de favoritos">
        <li class="ed-stat"><i aria-hidden="true">☆</i><strong><?= $total ?></strong><small>Salvos</small></li>
        <?php foreach ($grupos as [$rotulo, , $icone, $itens]): ?>
            <li class="ed-stat"><i aria-hidden="true"><?= $icone ?></i><strong><?= count($itens) ?></strong><small><?= $rotulo ?></small></li>
        <?php endforeach; ?>
    </ul>
    <form method="get" class="ed-toolbar">
        <input type="hidden" name="categoria" value="<?= htmlspecialchars($categoria) ?>">
        <div class="ed-search"><input type="search" name="busca" aria-label="Pesquisar nos favoritos" placeholder="Pesquisar nos favoritos…" value="<?= htmlspecialchars($busca) ?>" maxlength="120"></div>
        <div><select name="ordem" aria-label="Ordenar favoritos">
            <option value="">Mais recentes</option><option value="titulo"<?= $ordem === "titulo" ? " selected" : "" ?>>Por título</option>
        </select></div>
        <button class="ed-button">Buscar</button>
    </form>
    <nav class="ed-toolbar" aria-label="Categorias de favoritos">
        <?php foreach (["" => ["Tudo"], ...$grupos] as $tipo => [$rotulo]): ?>
            <a class="ed-pill" href="?<?= htmlspecialchars(http_build_query(["categoria" => $tipo, "busca" => $busca, "ordem" => $ordem])) ?>"<?= $categoria === $tipo ? ' aria-current="page"' : "" ?>><?= $rotulo ?></a>
        <?php endforeach; ?>
    </nav>
    <?php foreach ($grupos as $tipo => [$rotulo, $titulo, $icone, $itens, $rota]): ?>
        <?php
        if ($categoria !== "" && $categoria !== $tipo) continue;
        $itens = array_filter($itens, static fn ($item) => $busca === "" || mb_stripos(implode(" ", [$item["titulo"], $item["descricao"] ?? "", $item["instituicao"] ?? "", $item["empresa"] ?? ""]), $busca) !== false);
        if ($ordem === "titulo") usort($itens, static fn ($a, $b) => strcmp(mb_strtolower($a["titulo"]), mb_strtolower($b["titulo"])));
        ?>
        <section class="ed-section" aria-labelledby="favoritos-<?= $tipo ?>">
            <div class="ed-title"><h2 id="favoritos-<?= $tipo ?>"><?= $titulo ?></h2></div>
            <?php if (!$itens): ?>
                <p class="ed-empty"><?= $busca === "" ? "Nenhum favorito nesta categoria." : "Nenhum resultado para a busca nesta categoria." ?></p>
            <?php else: ?>
                <div class="ed-grid ed-grid--two">
                <?php foreach ($itens as $item): ?>
                    <?php
                    $id = (int) $item["id_" . $tipo];
                    $link = $rota !== "" ? $rota . $id : "../oportunidades/oportunidades.php#vagas-salvas";
                    $imagem = $item["imagem"] ?? "";
                    $temImagem = preg_match('~\Ahttps?://~i', $imagem) || preg_match('~\A/ProjetoConectaTI/ConectaTI/public/[a-z0-9_./%-]+\z~i', $imagem);
                    $meta = array_filter([$item["instituicao"] ?? null, $item["empresa"] ?? null, $item["local_evento"] ?? null, $item["modalidade"] ?? null, $item["tipo"] ?? null]);
                    if (!empty($item["data_inicio"])) $meta[] = date("d/m/Y", strtotime($item["data_inicio"]));
                    ?>
                    <article class="ed-card ed-card--favorite">
                        <?php if ($temImagem): ?><img class="ed-thumb" src="<?= htmlspecialchars($imagem) ?>" alt="" loading="lazy">
                        <?php else: ?><span class="ed-thumb ed-thumb--symbol" aria-hidden="true"><?= $icone ?></span><?php endif; ?>
                        <div class="ed-stack">
                            <h3><a href="<?= htmlspecialchars($link) ?>"><?= htmlspecialchars($item["titulo"]) ?></a></h3>
                            <?php if (!empty($item["descricao"])): ?><p><?= htmlspecialchars($item["descricao"]) ?></p><?php endif; ?>
                            <?php if ($meta): ?><small><?= htmlspecialchars(implode(" · ", $meta)) ?></small><?php endif; ?>
                            <div class="ed-row">
                                <a class="ed-pill" href="<?= htmlspecialchars($link) ?>">Acessar <span aria-hidden="true">→</span></a>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfTokenFormulario) ?>">
                                    <input type="hidden" name="tipo" value="<?= $tipo ?>">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button type="submit" class="ed-pill" title="Remover dos favoritos" aria-label="Remover <?= htmlspecialchars($item["titulo"]) ?> dos favoritos">★ <span>Remover</span></button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</main>
</body>
</html>
