<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/ConteudoController.php";
require_once __DIR__ . "/../../controllers/CursoController.php";
require_once __DIR__ . "/../../controllers/FavoritoController.php";
require_once __DIR__ . "/../../config/csrf.php";

$idUsuario = (int) $_SESSION["id_usuario"];
$favoritos = new FavoritoController();
$csrf = validarFormularioCsrf("favoritos");
$parametro = static fn ($nome): string => is_string($_GET[$nome] ?? null) ? trim($_GET[$nome]) : "";
$escape = static fn ($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
$catalogo = "/ProjetoConectaTI/ConectaTI/views/conteudos/conteudos.php";
$filtros = [];
foreach (["q", "formato", "tema", "nivel", "modalidade", "investimento"] as $nome) {
    $filtros[$nome] = $parametro($nome);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST["acao"] ?? "";
    $idCurso = filter_var($_POST["id_curso"] ?? 0, FILTER_VALIDATE_INT);
    $idConteudo = filter_var($_POST["id_conteudo"] ?? 0, FILTER_VALIDATE_INT);
    if ($idCurso > 0) {
        if ($acao === "adicionar") {
            $favoritos->adicionarCurso($idUsuario, $idCurso);
        } elseif ($acao === "remover") {
            $favoritos->removerCurso($idUsuario, $idCurso);
        }
    } elseif ($idConteudo > 0) {
        if ($acao === "adicionar") {
            $favoritos->adicionarConteudo($idUsuario, $idConteudo);
        } elseif ($acao === "remover") {
            $favoritos->removerConteudo($idUsuario, $idConteudo);
        }
    }
    $query = http_build_query(array_filter($filtros, static fn ($valor) => $valor !== ""));
    header("Location: " . $catalogo . ($query === "" ? "" : "?" . $query), true, 303);
    exit;
}

$cursos = (new CursoController())->listarCursosPorUsuario($idUsuario);
$conteudos = (new ConteudoController())->listarConteudosPorUsuario($idUsuario);
$salvos = [
    "curso" => array_map("intval", array_column($favoritos->listarCursos($idUsuario), "id_curso")),
    "conteudo" => array_map("intval", array_column($favoritos->listarConteudos($idUsuario), "id_conteudo")),
];
$grupos = [];
$temas = [];
$formatos = ["curso" => "Cursos", "conteudo" => "Todos os conteúdos"];
$rotulos = ["ARTIGO" => "Artigo", "VIDEO" => "Vídeo", "MATERIAL" => "Material", "INICIANTE" => "Iniciante",
    "INTERMEDIARIO" => "Intermediário", "AVANCADO" => "Avançado", "ONLINE" => "Online",
    "PRESENCIAL" => "Presencial", "HIBRIDO" => "Híbrido"];
$total = 0;

foreach (["curso" => $cursos, "conteudo" => $conteudos] as $tipo => $itens) {
    foreach ($itens as $item) {
        $areas = array_values(array_filter(array_map("trim", explode("||", $item["areas"] ?? "")))) ?: ["Outros temas"];
        foreach ($areas as $area) {
            $temas[$area] = $area;
        }
        $codigo = $tipo === "curso" ? "curso" : trim($item["tipo"] ?? "");
        $rotulo = $tipo === "curso" ? "Curso" : ($rotulos[$codigo] ?? ($codigo ?: "Conteúdo"));
        if ($tipo === "conteudo" && $codigo !== "") {
            $formatos[$codigo] = $rotulo;
        }
        $texto = implode(" ", [$item["titulo"], $item["descricao"], $item["instituicao"] ?? "", implode(" ", $areas)]);
        $cursoFiltrado = $filtros["nivel"] !== "" || $filtros["modalidade"] !== "" || $filtros["investimento"] !== "";
        if (
            ($filtros["q"] !== "" && mb_stripos($texto, $filtros["q"], 0, "UTF-8") === false)
            || ($filtros["formato"] !== "" && $filtros["formato"] !== $codigo && $filtros["formato"] !== $tipo)
            || ($filtros["tema"] !== "" && !in_array($filtros["tema"], $areas, true))
            || ($cursoFiltrado && $tipo !== "curso")
            || ($filtros["nivel"] !== "" && $filtros["nivel"] !== ($item["nivel"] ?? ""))
            || ($filtros["modalidade"] !== "" && $filtros["modalidade"] !== ($item["modalidade"] ?? ""))
            || ($filtros["investimento"] !== "" && $filtros["investimento"] !== (empty($item["gratuito"]) ? "pago" : "gratuito"))
        ) {
            continue;
        }

        $item["origem"] = $tipo;
        $item["rotulo"] = $rotulo;
        $item["areas_catalogo"] = $areas;
        $grupos[$filtros["tema"] ?: $areas[0]][] = $item;
        $total++;
    }
}
ksort($grupos, SORT_NATURAL | SORT_FLAG_CASE);
natcasesort($temas);
$stickers = static function (array $nomes) use ($escape): void {
    echo '<div class="sketch-stickers" aria-hidden="true">';
    foreach ($nomes as $nome) {
        echo '<img alt="" src="../../public/img/editorial/caderno-' . $escape($nome) . '.webp">';
    }
    echo '</div>';
};
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aprendizado - AdaSpace</title>
    <link rel="stylesheet" href="../../public/css/style.css?v=<?= filemtime(__DIR__ . "/../../public/css/style.css") ?>">
    <link rel="stylesheet" href="../../public/css/catalogo.css?v=<?= filemtime(__DIR__ . "/../../public/css/catalogo.css") ?>">
    <script defer src="../../public/js/catalogo.js?v=<?= filemtime(__DIR__ . "/../../public/js/catalogo.js") ?>"></script>
</head>
<body class="app-shell sketch-page" data-module="aprendizado" data-page="catalogo">
    <?php require __DIR__ . "/../menu/menu.php"; ?>
    <main class="app-content" id="adaspace-content" tabindex="-1">
        <div class="sketch-book">
            <header class="sketch-cover">
                <div class="sketch-lace-sides" aria-hidden="true"></div>
                <div class="sketch-cover-copy">
                    <h1 class="sketch-animated-title">
                        <img src="../../public/img/editorial/catalogo-titulo.png" width="717" height="132" alt="Aprendizado">
                        <span class="sketch-title-letters" aria-hidden="true">
                            <?php $recortes = [0, 77, 140, 205, 266, 327, 394, 454, 516, 578, 641, 717]; ?>
                            <?php for ($i = 0; $i < count($recortes) - 1; $i++): ?>
                                <?php $largura = $recortes[$i + 1] - $recortes[$i]; ?>
                                <span style="--letter-width: <?= 100 * $largura / 717 ?>%; --letter-image: <?= 100 * 717 / $largura ?>%; --letter-position: <?= 100 * $recortes[$i] / (717 - $largura) ?>%; --letter-order: <?= $i ?>"></span>
                            <?php endfor; ?>
                        </span>
                    </h1>
                    <p data-catalog-subtitle>Cursos, artigos, vídeos e materiais organizados por tema.</p>
                </div>
                <div class="sketch-terminal" aria-hidden="true">
                    <span class="sketch-terminal-command"><span>$ abrir catalogo</span></span>
                    <div class="sketch-code-note">
                        <span>const tema =</span>
                        <span class="sketch-code-value">"tecnologia";</span>
                        <span class="sketch-code-binary">01000001</span>
                    </div>
                    <span class="sketch-terminal-symbol">&lt;/&gt;</span>
                </div>
                    <img class="sketch-computer" src="../../public/img/editorial/caderno-computador.webp" alt="" width="173" height="160">
            </header>
            <div class="sketch-layout">
                <aside class="sketch-index">
                    <form method="get" aria-labelledby="sketch-filter-title">
                        <img class="sketch-moth" src="../../public/img/editorial/caderno-mariposa.webp" alt="">
                        <h2 id="sketch-filter-title" class="sketch-hand">Explorar o catálogo</h2>
                        <label>Buscar
                            <input type="search" name="q" value="<?= $escape($filtros["q"]) ?>" placeholder="Título ou assunto">
                        </label>
                        <?php foreach (["tema" => ["Tema", "Todos os temas", $temas], "formato" => ["Formato", "Todos os formatos", $formatos]] as $chave => [$titulo, $todos, $opcoes]): ?>
                            <label><?= $escape($titulo) ?>
                                <select name="<?= $chave ?>">
                                    <option value=""><?= $escape($todos) ?></option>
                                    <?php foreach ($opcoes as $valor => $legenda): ?>
                                        <option value="<?= $escape($valor) ?>" <?= $filtros[$chave] === $valor ? "selected" : "" ?>><?= $escape($legenda) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        <?php endforeach; ?>
                        <details <?= ($filtros["nivel"] || $filtros["modalidade"] || $filtros["investimento"]) ? "open" : "" ?>>
                            <summary>Filtros de cursos</summary>
                            <?php foreach (["nivel" => ["Nível", array_unique(array_filter(array_column($cursos, "nivel")))], "modalidade" => ["Modalidade", array_unique(array_filter(array_column($cursos, "modalidade")))], "investimento" => ["Investimento", ["gratuito", "pago"]]] as $chave => [$titulo, $opcoes]): ?>
                                <label><?= $titulo ?>
                                    <select name="<?= $chave ?>">
                                        <option value="">Qualquer</option>
                                        <?php foreach ($opcoes as $opcao): ?>
                                            <option value="<?= $escape($opcao) ?>" <?= $filtros[$chave] === $opcao ? "selected" : "" ?>><?= $escape($rotulos[$opcao] ?? ucfirst($opcao)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                            <?php endforeach; ?>
                        </details>
                        <div class="sketch-actions">
                            <button class="btn" type="submit">Filtrar</button>
                            <?php if (array_filter($filtros)): ?><a href="<?= $catalogo ?>">Limpar</a><?php endif; ?>
                        </div>
                    </form>
                    <div class="sketch-index-stickers">
                        <img class="sketch-cat" src="../../public/img/editorial/caderno-gato.webp" alt="">
                        <img class="sketch-ada" src="../../public/img/editorial/caderno-ada-code.webp" alt="Ilustração de Ada Lovelace com a frase Girls can code!">
                    </div>
                </aside>
                <section class="sketch-results" aria-label="Resultados do catálogo">
                    <p class="sketch-result-count" role="status"><?= $total ?> <?= $total === 1 ? "resultado" : "resultados" ?></p>
                    <?php if (!$grupos): ?>
                        <p class="sketch-empty"><?= array_filter($filtros) ? "Nenhum item corresponde a esses filtros." : "Ainda não há cursos ou conteúdos para suas áreas de interesse." ?></p>
                    <?php endif; ?>
                    <?php foreach ($grupos as $tema => $itens): ?>
                        <section class="sketch-topic">
                            <h2 class="sketch-hand"><?= $escape($tema) ?></h2>
                            <div class="sketch-grid">
                                <?php foreach ($itens as $item): ?>
                                    <?php
                                    $curso = $item["origem"] === "curso";
                                    $campoId = $curso ? "id_curso" : "id_conteudo";
                                    $id = (int) $item[$campoId];
                                    $salvo = in_array($id, $salvos[$item["origem"]], true);
                                    $detalhe = ($curso ? "../cursos/detalhes.php?id=" : "visualizar.php?id=") . $id;
                                    $metadados = $curso ? array_filter([
                                        $rotulos[$item["nivel"] ?? ""] ?? ($item["nivel"] ?? ""),
                                        $rotulos[$item["modalidade"] ?? ""] ?? ($item["modalidade"] ?? ""),
                                        empty($item["gratuito"]) ? "Pago" : "Gratuito",
                                    ]) : array_diff($item["areas_catalogo"], [$tema]);
                                    ?>
                                    <article class="sketch-card" data-format="<?= $item["origem"] ?>">
                                        <p class="sketch-tab"><?= $escape($item["rotulo"]) ?></p>
                                        <div class="sketch-card-body">
                                            <h3><a href="<?= $detalhe ?>"><?= $escape($item["titulo"]) ?></a></h3>
                                            <?php if ($curso && !empty($item["instituicao"])): ?><p class="sketch-institution"><?= $escape($item["instituicao"]) ?></p><?php endif; ?>
                                            <p><?= $escape($item["descricao"]) ?></p>
                                        </div>
                                        <footer>
                                            <span><?= $escape(implode(" · ", $metadados)) ?></span>
                                            <form method="post">
                                                <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
                                                <input type="hidden" name="<?= $campoId ?>" value="<?= $id ?>">
                                                <input type="hidden" name="acao" value="<?= $salvo ? "remover" : "adicionar" ?>">
                                                <button type="submit" aria-pressed="<?= $salvo ? "true" : "false" ?>" aria-label="<?= $salvo ? "Remover dos favoritos" : "Adicionar aos favoritos" ?> — <?= $escape($item["titulo"]) ?>">
                                                    <?= $salvo ? "♥" : "♡" ?>
                                                </button>
                                            </form>
                                        </footer>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </section>
            </div>
            <div class="sketch-end"><?php $stickers(["teclado", "cursor"]); ?></div>
        </div>
    </main>
</body>
</html>
