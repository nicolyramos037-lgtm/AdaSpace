<?php

session_start();
if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/DuvidaController.php";
require_once __DIR__ . "/../../controllers/PerfilUsuarioController.php";
require_once __DIR__ . "/../../dao/SolicitacaoProfissionalDAO.php";
require_once __DIR__ . "/../../dao/PerfilDestaqueDAO.php";
require_once __DIR__ . "/../../dao/PerfilSocialDAO.php";
require_once __DIR__ . "/../../config/csrf.php";
require_once __DIR__ . "/_participante.php";

$id_usuario = (int) $_SESSION["id_usuario"];
$perfilController = new PerfilUsuarioController();
$perfil = $perfilController->buscarPerfil();
$destaqueDAO = new PerfilDestaqueDAO();
$socialDAO = new PerfilSocialDAO();
$tokenPublicacao = validarFormularioCsrf("comunidade_publicacao");
$escapar = "escaparIdentificacaoDuvida";
$categorias = PerfilDestaqueDAO::CATEGORIAS;
$tipoPedido = $_GET["tipo"] ?? "";
$tipoFeed = is_string($tipoPedido) && ($tipoPedido === "duvidas" || isset($categorias[$tipoPedido]))
    ? $tipoPedido : "";
$pagina = filter_var($_GET["pagina"] ?? null, FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1, "max_range" => 10000]
]) ?: 1;
$termo = is_string($_GET["q"] ?? null) ? mb_substr(trim($_GET["q"]), 0, 100) : "";
$parametrosFeed = array_intersect_key(array_filter($_GET, "is_string"), array_flip([
    "tipo", "q", "pagina", "busca", "area", "respostas"
]));
$urlFeed = "duvidas.php" . ($parametrosFeed ? "?" . http_build_query($parametrosFeed) : "");
$edicaoSolicitada = is_string($_GET["editar"] ?? null) ? $_GET["editar"] : "";
$linkEditar = static fn (string $alvo): string => "?" . http_build_query(
    $parametrosFeed + ["editar" => $alvo]
) . "#" . $alvo;
$duvidaController = new DuvidaController();

$mensagemPublicacao = $_SESSION["comunidade_publicacao"] ?? "";
unset($_SESSION["comunidade_publicacao"]);
$erroPublicacao = "";
$rascunho = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($perfil === null || !$socialDAO->usuarioAtivo($id_usuario)) {
        http_response_code(403);
        exit("A publicação está indisponível para esta conta.");
    }

    $rascunho = array_filter($_POST, "is_string");
    $acao = $rascunho["acao"] ?? "";
    $id = filter_var($rascunho["id"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    $destino = $urlFeed;
    try {
        if ($acao === "remover") {
            $erroPublicacao = $id && $destaqueDAO->remover($id_usuario, $id)
                ? "" : "A publicação não foi encontrada no seu perfil.";
            $confirmacao = "Publicação removida.";
        } elseif (in_array($acao, ["editar_publicacao", "editar_duvida"], true) && $id) {
            $duvidaEmEdicao = $acao === "editar_duvida";
            $alvo = ($duvidaEmEdicao ? "duvida-" : "publicacao-") . $id;
            $edicaoSolicitada = $alvo;
            $titulo = trim($rascunho["titulo"] ?? "");
            $texto = trim($rascunho["texto"] ?? "");
            if ($titulo === "" || mb_strlen($titulo) > ($duvidaEmEdicao ? 200 : 100)) {
                $erroPublicacao = "Informe um título dentro do limite indicado.";
            } elseif (!isset($rascunho["texto"]) ||
                ($duvidaEmEdicao ? $texto === "" || strlen($texto) > 65535 : mb_strlen($texto) > 500)) {
                $erroPublicacao = $duvidaEmEdicao
                    ? "Informe o texto da dúvida dentro do limite indicado."
                    : "A descrição pode ter até 500 caracteres.";
            } else {
                $editado = $duvidaEmEdicao
                    ? $duvidaController->editarTexto($id_usuario, $id, $titulo, $texto)
                    : $destaqueDAO->editarTexto($id_usuario, $id, $titulo, $texto);
                $erroPublicacao = $editado ? "" : "Esta postagem não foi encontrada entre as suas.";
            }
            $confirmacao = $duvidaEmEdicao ? "Dúvida atualizada." : "Publicação atualizada.";
            $destino .= "#" . $alvo;
        } else {
            http_response_code(400);
            exit("Ação de publicação inválida.");
        }
        if ($erroPublicacao === "") {
            $_SESSION["comunidade_publicacao"] = $confirmacao;
            header("Location: " . $destino, true, 303);
            exit;
        }
        http_response_code(422);
    } catch (mysqli_sql_exception $falha) {
        error_log("Falha ao atualizar publicação na comunidade: " . $falha->getCode());
        $erroPublicacao = "Não foi possível atualizar a publicação. Tente novamente.";
    }
}

$publicacoes = $destaqueDAO->listarComunidade($tipoFeed === "duvidas" ? "" : $tipoFeed, $pagina, $termo);
$proximaPagina = count($publicacoes ?? []) > 12 && $pagina < 10000;
$publicacoesVisiveis = $tipoFeed === "duvidas" ? [] : array_slice($publicacoes ?? [], 0, 12);
if ($tipoFeed === "" && $pagina === 1 && $termo === "") {
    foreach ($publicacoesVisiveis as $indice => $publicacao) {
        if (($publicacao["imagem_editorial"] ?? "") === "perfil-publicacao-curso.png") {
            array_splice($publicacoesVisiveis, $indice, 1);
            array_unshift($publicacoesVisiveis, $publicacao);
            break;
        }
    }
}
$duvidas = $tipoFeed === "duvidas" || ($tipoFeed === "" && $pagina === 1)
    ? $duvidaController->listarMinhasDuvidas($id_usuario) : [];
$areas = array_unique(array_column($duvidas, "area"));
natcasesort($areas);
$area = $_GET["area"] ?? "";
$area = is_string($area) && in_array($area, $areas, true) ? $area : "";
$semResposta = ($_GET["respostas"] ?? "") === "sem";
$busca = is_string($_GET["busca"] ?? null) ? mb_substr(trim($_GET["busca"]), 0, 100) : "";
if ($termo !== "") {
    $duvidas = array_values(array_filter($duvidas, static fn (array $duvida): bool =>
        mb_stripos($duvida["titulo"] . " " . $duvida["pergunta"], $termo) !== false
    ));
}
if ($tipoFeed === "duvidas") {
    $duvidas = array_values(array_filter($duvidas, static fn (array $duvida): bool =>
        ($area === "" || $duvida["area"] === $area)
        && (!$semResposta || empty($duvida["respostas"]))
        && ($busca === "" || mb_stripos($duvida["titulo"] . " " . $duvida["pergunta"], $busca) !== false)
    ));
} else {
    $duvidas = array_slice($duvidas, 0, 3);
}

$avatar = [
    "id_usuario" => $id_usuario,
    "nome" => $perfil["nome"] ?? $_SESSION["nome"] ?? "",
    "foto_perfil" => $perfil["foto_perfil"] ?? ""
];
$fotoContaMenu = $perfilController->imagemPublicaSegura($avatar["foto_perfil"]);
if ($fotoContaMenu !== "" && !is_file(__DIR__ . "/../../public/uploads/perfil/" . basename($fotoContaMenu))) {
    $fotoContaMenu = "";
}
$pessoas = array_slice($socialDAO->listarRede($id_usuario, "pessoas", "", 1), 0, 4);
$assuntosDisponiveis = array_column((new SolicitacaoProfissionalDAO())->listarAreas(), "nome");
$assuntos = array_slice(array_unique(array_merge($areas, $assuntosDisponiveis)), 0, 6);
$atalhosFeed = [
    "publicacao" => "Publicações",
    "projeto" => "Projetos",
    "compartilhamento" => "Compartilhamentos",
];
$iconesComunidade = [
    "editar" => "M4 20l4.5-1 10-10-3.5-3.5-10 10L4 20z M13.5 7l3.5 3.5 M15 5.5l1.5-1.5a1.8 1.8 0 0 1 2.5 0l1 1a1.8 1.8 0 0 1 0 2.5L18.5 9",
    "inicio" => "M3 10l9-7 9 7v10H3z M9 20v-6h6v6",
    "duvidas" => "M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M9 9a3 3 0 1 1 5 2c-1.2.8-2 1-2 3 M12 17h.01",
    "publicacao" => "M5 3h11l3 3v15H5z M8 9h8m-8 4h8m-8 4h6",
    "projeto" => "M8 8V5a2 2 0 1 0-2 2h12a2 2 0 1 0-2-2v14a2 2 0 1 0 2-2H6a2 2 0 1 0 2 2z",
    "compartilhamento" => "M7 12l9-5m-9 5l9 5 M4 12a2 2 0 1 0 4 0 2 2 0 0 0-4 0 M16 6a2 2 0 1 0 4 0 2 2 0 0 0-4 0 M16 18a2 2 0 1 0 4 0 2 2 0 0 0-4 0",
];
$iconeComunidade = static fn (string $chave): string =>
    '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $iconesComunidade[$chave] . '"/></svg>';
$csrfConexao = $_SESSION["csrf_formularios"]["perfil_social"] ??= bin2hex(random_bytes(32));
$buscaComunidadeMenu = ["termo" => $termo, "tipo" => isset($categorias[$tipoFeed]) ? $tipoFeed : ""];
$rotuloFeed = $tipoFeed === "duvidas" ? "Minhas dúvidas" : ($categorias[$tipoFeed] ?? "Feed da comunidade");
$edicoes = $tipoFeed === "" && $pagina === 1 ? [
    ["JavaScript", "Conte quantas vezes cada valor aparece",
        "Use um Map para contar ocorrências sem transformar os valores em texto. Funciona bem para resumir categorias ou tecnologias em uma lista.",
        "const contagem = new Map();\n\nfor (const tecnologia of tecnologias) {\n  const atual = contagem.get(tecnologia) ?? 0;\n  contagem.set(tecnologia, atual + 1);\n}"],
    ["SQL", "Encontre as categorias mais frequentes",
        "Agrupe primeiro, conte depois. O HAVING permite filtrar os grupos depois da contagem, mantendo apenas as categorias com mais de um registro.",
        "SELECT categoria, COUNT(*) AS total\nFROM projetos\nGROUP BY categoria\nHAVING COUNT(*) > 1\nORDER BY total DESC;"],
    ["CSS", "Uma grade que se adapta ao conteúdo",
        "Deixe o navegador decidir quantos cartões cabem por linha. O min(100%, 16rem) também protege a grade em telas que têm menos de 16 rem de largura.",
        ".projetos {\n  display: grid;\n  grid-template-columns:\n    repeat(auto-fit, minmax(min(100%, 16rem), 1fr));\n  gap: 1rem;\n}"],
] : [];
if ($termo !== "") {
    $edicoes = array_values(array_filter($edicoes, static fn (array $edicao): bool =>
        mb_stripos(implode(" ", $edicao), $termo) !== false
    ));
}
$retornoInteracoes = '<input type="hidden" name="retorno" value="comunidade">'
    . '<input type="hidden" name="categoria_feed" value="' . $escapar($tipoFeed) . '">'
    . '<input type="hidden" name="busca_feed" value="' . $escapar($termo) . '">'
    . '<input type="hidden" name="pagina_feed" value="' . $pagina . '">';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comunidade - AdaSpace</title>
    <?php foreach (["style", "duvidas", "perfil-interativo", "comunidade"] as $folha): ?>
        <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/<?= $folha ?>.css?v=<?= filemtime(__DIR__ . "/../../public/css/" . $folha . ".css") ?>">
    <?php endforeach; ?>
    <script defer src="/ProjetoConectaTI/ConectaTI/public/js/perfil-interativo.js?v=<?= filemtime(__DIR__ . "/../../public/js/perfil-interativo.js") ?>"></script>
    <script defer src="/ProjetoConectaTI/ConectaTI/public/js/comunidade.js?v=<?= filemtime(__DIR__ . "/../../public/js/comunidade.js") ?>"></script>
</head>
<body class="app-shell questions-page my-questions-page community-page" data-module="duvidas" data-page="duvidas">
    <?php require __DIR__ . "/../menu/menu.php"; ?>
    <main class="app-content" id="adaspace-content" tabindex="-1">
        <div class="question-journal">
            <div class="question-feed-layout">
                <aside class="community-identity question-feed-sidebar" aria-label="Seu espaço">
                    <section class="question-feed-panel community-profile">
                        <h2>Meu espaço</h2>
                        <?= renderIdentificacaoDuvida($avatar, $perfil["titulo_profissional"] ?? "") ?>
                        <div class="community-profile-links">
                            <a href="../perfil/perfil.php">Meu perfil <span aria-hidden="true">→</span></a>
                            <a href="../perfil/perfil.php?publicacoes=projetos">Meus projetos</a>
                        </div>
                    </section>
                    <nav class="community-rail-section community-topics" aria-label="Tipos de publicação">
                        <h2>Explorar</h2>
                        <a href="duvidas.php"<?= $tipoFeed === "" ? ' aria-current="page"' : "" ?>><?= $iconeComunidade("inicio") ?> Feed da comunidade</a>
                        <a href="?tipo=duvidas"<?= $tipoFeed === "duvidas" ? ' aria-current="page"' : "" ?>><?= $iconeComunidade("duvidas") ?> Minhas dúvidas</a>
                        <?php foreach ($atalhosFeed as $chave => $rotulo): ?>
                            <a href="?tipo=<?= $chave ?>"<?= $tipoFeed === $chave ? ' aria-current="page"' : "" ?>><?= $iconeComunidade($chave) ?> <?= $rotulo ?></a>
                        <?php endforeach; ?>
                    </nav>
                    <nav class="community-rail-section community-shortcuts" aria-labelledby="community-shortcuts-title">
                        <h2 id="community-shortcuts-title">Seus atalhos</h2>
                        <a href="../perfil/conexoes.php?tipo=minhas" data-topbar-open="connections">Minhas conexões <span aria-hidden="true">↗</span></a>
                        <a href="../favoritos/favoritos.php">Meus favoritos <span aria-hidden="true">↗</span></a>
                    </nav>
                </aside>

                <section class="question-feed" aria-labelledby="community-feed" tabindex="0">
                    <header class="community-heading">
                        <div class="community-heading-copy">
                            <h1>Comunidade</h1>
                        </div>
                    </header>
                    <?php if ($mensagemPublicacao !== ""): ?>
                        <p role="status" class="community-feedback"><?= $escapar($mensagemPublicacao) ?></p>
                    <?php endif; ?>
                    <?php if ($erroPublicacao !== ""): ?>
                        <p role="alert" class="community-feedback"><?= $escapar($erroPublicacao) ?></p>
                    <?php endif; ?>

                    <form method="get" class="community-feed-search" role="search" aria-label="Buscar no feed da Comunidade">
                        <?php if ($tipoFeed !== ""): ?>
                            <input type="hidden" name="tipo" value="<?= $escapar($tipoFeed) ?>">
                        <?php endif; ?>
                        <input type="search" name="q" aria-label="Buscar na Comunidade" placeholder="Buscar na Comunidade..." maxlength="100" value="<?= $escapar($termo) ?>">
                        <button type="submit" aria-label="Buscar">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                        </button>
                    </form>

                    <h2 id="community-feed" class="community-visually-hidden"><?= $rotuloFeed ?></h2>
                    <?php if ($tipoFeed === "duvidas"): ?>
                        <?php if ($duvidas === []): ?>
                            <p class="empty-state">Nenhuma dúvida encontrada.</p>
                        <?php endif; ?>
                    <?php elseif ($publicacoes === null): ?>
                        <p class="empty-state">As publicações estão indisponíveis nesta instalação.</p>
                    <?php elseif ($publicacoesVisiveis === [] && $edicoes === [] && $duvidas === []): ?>
                        <p class="empty-state">Nenhuma publicação encontrada.</p>
                    <?php endif; ?>

                    <?php for ($indice = 0; $indice < max(count($publicacoesVisiveis), count($edicoes)); $indice++): ?>
                        <?php if (isset($publicacoesVisiveis[$indice])): ?>
                            <?php $destaque = $publicacoesVisiveis[$indice]; require __DIR__ . "/_card_publicacao.php"; ?>
                        <?php endif; ?>
                        <?php if ($duvidas !== [] && $indice % 3 === 0): ?>
                            <?php $duvida = array_shift($duvidas); require __DIR__ . "/_card_duvida.php"; ?>
                        <?php endif; ?>
                        <?php if (isset($edicoes[$indice])): ?>
                            <?php [$linguagem, $tituloEdicao, $descricaoEdicao, $codigo] = $edicoes[$indice]; ?>
                            <article class="question-card community-editorial">
                                <header><span>Editorial AdaSpace</span><span class="question-feed-topic"><?= $linguagem ?></span></header>
                                <h3><?= $escapar($tituloEdicao) ?></h3>
                                <p class="question-feed-excerpt"><?= $escapar($descricaoEdicao) ?></p>
                                <details class="community-code">
                                    <summary>Ver exemplo em <?= $linguagem ?></summary>
                                    <pre tabindex="0" aria-label="Exemplo em <?= $linguagem ?>"><code><?= $escapar($codigo) ?></code></pre>
                                </details>
                            </article>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php foreach ($duvidas as $duvida): ?>
                        <?php require __DIR__ . "/_card_duvida.php"; ?>
                    <?php endforeach; ?>

                    <?php if ($tipoFeed !== "duvidas" && ($pagina > 1 || $proximaPagina)): ?>
                        <nav class="community-pagination" aria-label="Páginas do feed">
                            <?php if ($pagina > 1): ?>
                                <a href="?tipo=<?= $tipoFeed ?>&amp;q=<?= rawurlencode($termo) ?>&amp;pagina=<?= $pagina - 1 ?>#community-feed">Anterior</a>
                            <?php endif; ?>
                            <span>Página <?= $pagina ?></span>
                            <?php if ($proximaPagina): ?>
                                <a href="?tipo=<?= $tipoFeed ?>&amp;q=<?= rawurlencode($termo) ?>&amp;pagina=<?= $pagina + 1 ?>#community-feed">Próxima</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </section>

                <aside class="community-discover question-feed-sidebar" aria-label="Descobertas">
                    <?php if ($pessoas !== []): ?>
                    <section class="community-rail-section" aria-labelledby="community-people">
                        <details class="community-retro-window" open>
                        <summary id="community-people">Pessoas para conhecer <span class="community-disclosure" aria-hidden="true"></span></summary>
                        <div class="community-people">
                            <?php foreach ($pessoas as $pessoa): ?>
                                <?php $pessoaId = (int) $pessoa["id_usuario"]; ?>
                                <?php $conexaoPessoa = $socialDAO->conexao($pessoaId, $id_usuario); ?>
                                <div class="community-person">
                                    <?= renderIdentificacaoDuvida($pessoa + ["status_usuario" => "ATIVO"], $pessoa["titulo_profissional"] ?? "") ?>
                                    <?php if (($conexaoPessoa["tipo"] ?? "") === "amizade" && $conexaoPessoa["par"] === null): ?>
                                        <form method="post" action="../perfil/social.php">
                                            <input type="hidden" name="csrf_token" value="<?= $escapar($csrfConexao) ?>">
                                            <input type="hidden" name="id" value="<?= $pessoaId ?>">
                                            <input type="hidden" name="retorno" value="comunidade">
                                            <button name="acao" value="solicitar" aria-label="Adicionar <?= $escapar($pessoa["nome"]) ?>">+</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a class="community-sidebar-link" href="../perfil/conexoes.php" data-topbar-open="connections">Ver todas <span aria-hidden="true">↗</span></a>
                        </details>
                    </section>
                    <?php endif; ?>
                    <?php if ($assuntos !== []): ?>
                        <section class="community-rail-section community-subjects">
                            <details class="community-retro-window" open>
                            <summary>Assuntos em destaque <span class="community-disclosure" aria-hidden="true"></span></summary>
                            <ul>
                                <?php foreach ($assuntos as $assunto): ?>
                                    <?php $destinoAssunto = in_array($assunto, $areas, true)
                                        ? "?tipo=duvidas&area=" . rawurlencode($assunto) . "#community-feed"
                                        : "../profissionais/profissionais.php?area=" . rawurlencode($assunto); ?>
                                    <li><a href="<?= $escapar($destinoAssunto) ?>"><?= $escapar($assunto) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                            </details>
                        </section>
                    <?php endif; ?>
                    <nav class="community-rail-section community-shortcuts" aria-labelledby="community-learning-title">
                        <h2 id="community-learning-title">Aprender em rede</h2>
                        <a href="../profissionais/profissionais.php?secao=mentoras#mentoras-comunidade">Encontrar mentoras <span aria-hidden="true">↗</span></a>
                        <a href="../historias/historias.php">Histórias de mulheres na tecnologia <span aria-hidden="true">↗</span></a>
                    </nav>
                </aside>
            </div>
        </div>
    </main>
</body>
</html>
