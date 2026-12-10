
<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../config/conexao.php";
require_once __DIR__ . "/../../controllers/DuvidaController.php";
require_once __DIR__ . "/_participante.php";

$id_usuario = $_SESSION["id_usuario"];
$nome = $_SESSION["nome"];
$tipo = $_SESSION["tipo"];

$controller = new DuvidaController();

$duvidas = [];
$tipo_responsavel = "";

// ============================================
// PROFISSIONAL
// ============================================

if ($tipo === "PROFISSIONAL") {

    $sql = "SELECT id_profissional
            FROM profissional
            WHERE id_usuario = ?
            AND status = 'ATIVO'";

    $stmt = $conexao->prepare($sql);

    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $profissional = $resultado->fetch_assoc();

    $stmt->close();

    if (!$profissional) {
        echo "<h2>Acesso não permitido</h2>";
        echo "<p>Esta página é destinada às profissionais cadastradas.</p>";
        exit;
    }

    $id_profissional = $profissional["id_profissional"];

    $duvidas = $controller->listarDuvidasDaProfissional(
        $id_profissional
    );

    $tipo_responsavel = "PROFISSIONAL";
}

// ============================================
// EMPRESA
// ============================================

elseif ($tipo === "EMPRESA") {

    $sql = "SELECT
                id_empresa,
                nome_fantasia
            FROM empresa
            WHERE id_usuario = ?
            AND status = 'ATIVA'";

    $stmt = $conexao->prepare($sql);

    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $empresa = $resultado->fetch_assoc();

    $stmt->close();

    if (!$empresa) {

        echo "<h2>Cadastro da empresa não encontrado</h2>";

        echo "<p>
                É necessário cadastrar os dados da empresa
                antes de receber dúvidas.
              </p>";

        echo "<p>
                <a href='/ProjetoConectaTI/ConectaTI/views/empresa/cadastro.php'>
                    Cadastrar empresa
                </a>
              </p>";

        exit;
    }

    $id_empresa = $empresa["id_empresa"];

    $duvidas = $controller->listarDuvidasDaEmpresa(
        $id_empresa
    );

    $tipo_responsavel = "EMPRESA";
}

// ============================================
// OUTROS TIPOS
// ============================================

else {

    echo "<h2>Acesso não permitido</h2>";

    echo "<p>
            Apenas profissionais e empresas podem
            acessar as dúvidas recebidas.
          </p>";

    exit;
}

$busca = is_string($_GET["busca"] ?? null) ? mb_substr(trim($_GET["busca"]), 0, 120) : "";
$filtro = in_array($_GET["status"] ?? "", ["abertas", "respondidas", "encerradas"], true) ? $_GET["status"] : "";
$ordem = ($_GET["ordem"] ?? "") === "antigas" ? "antigas" : "";
$estados = ["ABERTA" => ["abertas", "Pendente"], "RESPONDIDA" => ["respondidas", "Respondida"], "ENCERRADA" => ["encerradas", "Encerrada"]];
$totais = array_count_values(array_column($duvidas, "status"));
$itens = array_values(array_filter($duvidas, static fn ($item) =>
    ($filtro === "" || ($estados[$item["status"]][0] ?? "") === $filtro)
    && ($busca === "" || mb_stripos(implode(" ", [$item["titulo"], $item["pergunta"], $item["nome_autora"], $item["area"]]), $busca) !== false)
));
usort($itens, static fn ($a, $b) => ($ordem === "antigas" ? 1 : -1) * strcmp($a["data_criacao"], $b["data_criacao"]));
$selecionada = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);
$duvida = $itens[0] ?? null;
foreach ($itens as $item) {
    if ((int) $item["id_duvida"] === $selecionada) {
        $duvida = $item;
        break;
    }
}
$selecao = (int) ($duvida["id_duvida"] ?? 0);
$parametros = ["busca" => $busca, "status" => $filtro, "ordem" => $ordem];
$csrfResposta = $_SESSION["csrf_responder_duvida"] ??= bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dúvidas recebidas · AdaSPACE</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/duvidas.css">
    <link rel="stylesheet" href="../../public/css/adaptacao.css?v=<?= filemtime(__DIR__ . "/../../public/css/adaptacao.css") ?>">
</head>
<body class="app-shell questions-page editorial-app" data-module="duvidas" data-page="recebidas">
<?php require __DIR__ . "/../menu/menu.php"; ?>
<main class="app-content editorial-main" id="adaspace-content" tabindex="-1">
    <header class="ed-hero ed-hero--duvidas">
        <a class="ed-back" href="../inicio/inicio.php">← Voltar</a>
        <h1>Dúvidas recebidas</h1>
        <p>Acompanhe e responda às perguntas enviadas diretamente <?= $tipo_responsavel === "EMPRESA" ? "para sua empresa" : "para você" ?>.</p>
    </header>
    <ul class="ed-stats" aria-label="Resumo da caixa de dúvidas">
        <?php foreach ([["▤", count($duvidas), "Total"], ["◷", $totais["ABERTA"] ?? 0, "Pendentes"], ["✓", $totais["RESPONDIDA"] ?? 0, "Respondidas"]] as [$icone, $numero, $rotulo]): ?>
            <li class="ed-stat"><i aria-hidden="true"><?= $icone ?></i><strong><?= $numero ?></strong><small><?= $rotulo ?></small></li>
        <?php endforeach; ?>
    </ul>
    <form method="get" class="ed-toolbar">
        <input type="hidden" name="status" value="<?= $filtro ?>">
        <div class="ed-search"><input type="search" name="busca" aria-label="Pesquisar nas dúvidas" placeholder="Buscar por título ou assunto…" value="<?= htmlspecialchars($busca) ?>" maxlength="120"></div>
        <div><select name="ordem" aria-label="Ordenar dúvidas">
            <option value="">Mais recentes</option><option value="antigas"<?= $ordem === "antigas" ? " selected" : "" ?>>Mais antigas</option>
        </select></div>
        <button class="ed-button">Buscar</button>
    </form>
    <nav class="ed-toolbar" aria-label="Filtrar por status">
        <?php foreach (["" => "Todas", "abertas" => "Pendentes", "respondidas" => "Respondidas", "encerradas" => "Encerradas"] as $valor => $rotulo): ?>
            <a class="ed-pill" href="?<?= htmlspecialchars(http_build_query(array_replace($parametros, ["status" => $valor]))) ?>"<?= $valor === $filtro ? ' aria-current="page"' : "" ?>><?= $rotulo ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="ed-split ed-inbox">
        <section class="ed-surface" aria-labelledby="caixa-titulo">
            <div class="ed-title"><h2 id="caixa-titulo">Sua caixa de dúvidas</h2><small><?= count($itens) ?></small></div>
            <?php if (!$itens): ?>
                <p><?= $duvidas ? "Nenhuma dúvida corresponde aos filtros." : "Você ainda não recebeu nenhuma dúvida." ?></p>
            <?php else: ?>
                <ul class="ed-list">
                    <?php foreach ($itens as $item): ?>
                        <li>
                            <a class="ed-item" href="?<?= htmlspecialchars(http_build_query($parametros + ["id" => $item["id_duvida"]])) ?>#duvida-selecionada"<?= (int) $item["id_duvida"] === $selecao ? ' aria-current="true"' : "" ?>>
                                <span class="ed-row"><strong><?= htmlspecialchars($item["titulo"]) ?></strong>
                                <span class="ed-tag<?= $item["status"] === "RESPONDIDA" ? " ed-tag--ok" : "" ?>"><?= $estados[$item["status"]][1] ?? "Recebida" ?></span></span>
                                <small><?= htmlspecialchars($item["nome_autora"]) ?> · <?= date("d/m/Y H:i", strtotime($item["data_criacao"])) ?></small>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <?php if ($duvida): ?>
            <article class="ed-card" id="duvida-selecionada">
                <div class="ed-row">
                    <?= renderIdentificacaoDuvida([
                        "id_usuario" => $duvida["id_usuario"], "nome" => $duvida["nome_autora"],
                        "tipo" => $duvida["tipo_autora"], "status_usuario" => $duvida["status_autora"],
                        "foto_perfil" => $duvida["foto_autora"], "id_profissional" => $duvida["id_profissional_autora"],
                        "status_profissional" => $duvida["status_profissional_autora"]
                    ], "Autora da pergunta") ?>
                    <span class="ed-tag<?= $duvida["status"] === "RESPONDIDA" ? " ed-tag--ok" : "" ?>"><?= $estados[$duvida["status"]][1] ?? "Recebida" ?></span>
                </div>
                <h2><?= htmlspecialchars($duvida["titulo"]) ?></h2>
                <small><?= htmlspecialchars($duvida["area"]) ?> · <?= date("d/m/Y H:i", strtotime($duvida["data_criacao"])) ?></small>
                <p class="ed-text"><?= htmlspecialchars($duvida["pergunta"]) ?></p>
                <?php if (!empty($duvida["respostas"])): ?>
                    <div class="question-response-authors">
                        <?php foreach ($duvida["respostas"] as $resposta): ?>
                            <?= renderIdentificacaoDuvida($resposta, "Respondeu") ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($duvida["status"] === "ABERTA"): ?>
                    <form method="post" action="responder.php?id=<?= $selecao ?>" class="ed-stack">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfResposta) ?>">
                        <label for="texto-resposta"><strong>Sua resposta</strong></label>
                        <textarea id="texto-resposta" name="resposta" placeholder="Escreva sua resposta aqui…" maxlength="10000" required></textarea>
                        <div class="ed-row"><button class="ed-button">Enviar resposta →</button><a class="ed-pill" href="visualizar.php?id=<?= $selecao ?>">Ver conversa</a></div>
                    </form>
                <?php else: ?>
                    <div><a class="ed-pill" href="visualizar.php?id=<?= $selecao ?>">Ver conversa →</a></div>
                <?php endif; ?>
            </article>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
