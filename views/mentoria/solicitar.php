<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/MentoriaController.php";

$controller = new MentoriaController();
$permissaoValida = false;
$falhaVerificacaoPermissao = false;
$erroCarregamento = false;
$mensagem = "";
$sucesso = false;
$motivacao = "";
$solicitacao = null;
$perfilMentora = null;
$fotoMentora = "";
$atuacaoMentora = "";
$areasMentora = [];
$habilidadesMentora = [];

try {
    $permissaoValida = $controller->verificarPermissao();

    if ($permissaoValida) {
        $solicitacao = $controller->buscarMinhaSolicitacao();

        if (empty($_SESSION["csrf_solicitacao_mentoria"])) {
            $_SESSION["csrf_solicitacao_mentoria"] =
                bin2hex(random_bytes(32));
        }

        if (
            $_SERVER["REQUEST_METHOD"] === "GET" &&
            isset($_SESSION["flash_solicitacao_mentoria"])
        ) {
            $flash = $_SESSION["flash_solicitacao_mentoria"];
            unset($_SESSION["flash_solicitacao_mentoria"]);

            $mensagem = (string) ($flash["mensagem"] ?? "");
            $sucesso = (bool) ($flash["sucesso"] ?? false);
        } elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
            $csrfToken =
                (string) $_SESSION["csrf_solicitacao_mentoria"];
            $tokenRecebido = $_POST["csrf_token"] ?? "";

            if (
                !is_string($tokenRecebido) ||
                $tokenRecebido === "" ||
                !hash_equals($csrfToken, $tokenRecebido)
            ) {
                http_response_code(403);
                $mensagem =
                    "A sessão do formulário expirou. Atualize a página e tente novamente.";
            } elseif (($_POST["acao"] ?? "") !== "solicitar") {
                http_response_code(400);
                $mensagem = "A ação solicitada não é válida.";
            } elseif ($solicitacao !== null) {
                $mensagem =
                    "Você já possui uma solicitação de Mentoria.";
            } else {
                $motivacaoRecebida = $_POST["motivacao"] ?? "";
                $motivacao = is_string($motivacaoRecebida)
                    ? $motivacaoRecebida
                    : "";

                $resultado = $controller->solicitar(
                    $motivacaoRecebida
                );

                $sucesso = (bool) ($resultado["sucesso"] ?? false);
                $mensagem = (string) (
                    $resultado["mensagem"] ??
                    "Não foi possível enviar a solicitação no momento."
                );

                if ($sucesso) {
                    $_SESSION["flash_solicitacao_mentoria"] = [
                        "sucesso" => true,
                        "mensagem" => $mensagem
                    ];
                    $_SESSION["csrf_solicitacao_mentoria"] =
                        bin2hex(random_bytes(32));

                    header(
                        "Location: /ProjetoConectaTI/ConectaTI/views/mentoria/solicitar.php",
                        true,
                        303
                    );
                    exit;
                }

                if (($resultado["codigo"] ?? "") === "JA_EXISTE") {
                    $solicitacao =
                        $controller->buscarMinhaSolicitacao();
                }
            }
        } elseif ($_SERVER["REQUEST_METHOD"] !== "GET") {
            http_response_code(405);
            header("Allow: GET, POST");
            $mensagem = "Método de solicitação não permitido.";
        }

        if (($solicitacao["status"] ?? "") === "APROVADA") {
            require_once __DIR__ . "/../../controllers/PerfilUsuarioController.php";

            $perfilController = new PerfilUsuarioController();
            $perfilMentora = $perfilController->buscarPerfil();
            $fotoMentora = $perfilController->imagemPublicaSegura(
                $perfilMentora["foto_perfil"] ?? ""
            );
            $atuacaoMentora = trim($perfilMentora["titulo_profissional"] ?? "");

            if ((int) ($perfilMentora["eh_mentora"] ?? 0) === 1) {
                $areasSelecionadas = array_filter(
                    $perfilController->listarAreas(),
                    static fn ($area) => (int) $area["selecionada"] === 1
                );
                $areasMentora = array_column($areasSelecionadas, "nome");
                $habilidadesMentora = $perfilController->listarHabilidades();
                if ($atuacaoMentora === "") {
                    $atuacaoMentora = implode(", ", $areasMentora);
                }
            }
        }
    } else {
        http_response_code(403);
    }
} catch (mysqli_sql_exception $erro) {
    error_log(
        "Erro ao carregar ou enviar solicitação de Mentoria: "
        . $erro->getMessage()
    );
    http_response_code(503);
    $erroCarregamento = true;
    $falhaVerificacaoPermissao = !$permissaoValida;
    $mensagem =
        "Não foi possível processar sua solicitação no momento. Tente novamente mais tarde.";
}

function escaparSolicitacaoMentoria($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

$status = (string) ($solicitacao["status"] ?? "");
$mostrarPainel = $permissaoValida && !$erroCarregamento
    && $status === "APROVADA" && (int) ($perfilMentora["eh_mentora"] ?? 0) === 1;
$mensagemStatus = [
    "PENDENTE" => "Recebemos sua solicitação. Aguarde a avaliação da administração.",
    "APROVADA" => "Atualize a página para consultar a situação atual da sua mentoria.",
    "RECUSADA" => "Sua solicitação foi recusada.",
    "REVOGADA" => "Sua função de Mentora foi revogada."
];
$classeStatus = [
    "PENDENTE" => "status-badge--warning",
    "APROVADA" => "status-badge--positive",
    "RECUSADA" => "status-badge--danger",
    "REVOGADA" => "status-badge--danger"
];

?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title><?= $mostrarPainel ? "Painel da Mentora" : "Quero ser Mentora" ?> | AdaSpace</title>
    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>"
    >
    <link rel="stylesheet" href="../../public/css/adaptacao.css?v=<?= filemtime(__DIR__ . "/../../public/css/adaptacao.css") ?>">
</head>

<body class="app-shell<?= $mostrarPainel ? " editorial-app editorial-mentor" : "" ?>" data-module="mentoria" data-page="solicitar">
    <?php if ($permissaoValida): ?>
        <?php require_once __DIR__ . "/../menu/menu.php"; ?>
    <?php endif; ?>

    <main class="app-content<?= $mostrarPainel ? " editorial-main" : "" ?>" id="adaspace-content" tabindex="-1">
        <section aria-labelledby="titulo-mentoria">
            <?php if (!$mostrarPainel): ?>
                <h1 id="titulo-mentoria">Quero ser Mentora</h1>
                <?php if ($solicitacao === null && $permissaoValida && !$erroCarregamento): ?>
                    <p>Compartilhe sua experiência em tecnologia e apoie outras mulheres no AdaSpace.</p>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($falhaVerificacaoPermissao): ?>
                <p class="message-error" role="alert">
                    Não foi possível validar seu acesso no momento.
                    Tente novamente mais tarde.
                </p>
            <?php elseif (!$permissaoValida): ?>
                <p class="message-error" role="alert">
                    Acesso permitido somente a profissionais com perfil ativo.
                </p>
            <?php else: ?>
                <?php if ($mensagem !== "" && !$erroCarregamento): ?>
                    <p
                        class="<?= $sucesso ? "message-success" : "message-error" ?>"
                        role="<?= $sucesso ? "status" : "alert" ?>"
                        aria-live="polite"
                    >
                        <?= escaparSolicitacaoMentoria($mensagem) ?>
                    </p>
                <?php endif; ?>

                <?php if ($erroCarregamento): ?>
                    <p class="message-error" role="alert">
                        Não foi possível carregar as informações da solicitação.
                    </p>
                <?php elseif ($mostrarPainel): ?>
                    <div class="ed-mentor-layout">
                        <nav class="ed-side-nav" aria-label="Painel de mentoria">
                            <a class="ed-pill" href="#titulo-mentoria" aria-current="page">⌂ Início</a>
                            <a class="ed-pill" href="#agenda-mentoria">▦ Minha agenda</a>
                            <a class="ed-pill" href="#pedidos-mentoria">✉ Pedidos recebidos</a>
                            <a class="ed-pill" href="#mentoradas">♧ Minhas mentoradas</a>
                            <a class="ed-pill" href="../perfil/perfil.php">Meu perfil</a>
                            <a class="ed-pill" href="../perfil/dados-seguranca.php">Configurações</a>
                        </nav>
                        <div class="ed-stack">
                            <header class="ed-hero ed-hero--mentoria">
                                <span class="ed-avatar" aria-hidden="true">
                                    <?php if ($fotoMentora !== ""): ?>
                                        <img src="<?= escaparSolicitacaoMentoria($fotoMentora) ?>" alt="" width="96" height="96">
                                    <?php else: ?>
                                        <?= escaparSolicitacaoMentoria(mb_substr(trim($perfilMentora["nome"]), 0, 1, "UTF-8")) ?>
                                    <?php endif; ?>
                                </span>
                                <div class="ed-stack">
                                    <p class="ed-kicker">Meu espaço de mentoria</p>
                                    <h1 id="titulo-mentoria">Olá, <?= escaparSolicitacaoMentoria($perfilMentora["nome"]) ?>!</h1>
                                    <p><?= $atuacaoMentora !== "" ? escaparSolicitacaoMentoria($atuacaoMentora) . " · " : "" ?>Mentora aprovada</p>
                                    <p>Seu conhecimento pode abrir caminhos.</p>
                                </div>
                            </header>
                            <div class="ed-split">
                                <div class="ed-stack">
                                    <section class="ed-surface" id="agenda-mentoria">
                                        <div class="ed-title"><h2>Minha agenda</h2></div>
                                        <p>O agendamento de encontros ainda não está disponível.</p>
                                    </section>
                                    <section class="ed-surface" id="pedidos-mentoria">
                                        <div class="ed-title"><h2>Pedidos recebidos</h2></div>
                                        <p>Quando abrir o envio de pedidos de mentoria, você poderá acompanhá-los aqui.</p>
                                    </section>
                                    <section class="ed-surface" aria-labelledby="titulo-apresentacao">
                                        <div class="ed-title"><h2 id="titulo-apresentacao">Minha apresentação como mentora</h2><a href="../perfil/perfil.php">Gerenciar perfil →</a></div>
                                        <dl>
                                            <?php foreach ([
                                                "Quem sou" => $perfilMentora["sobre"],
                                                "Minha trajetória na tecnologia" => $perfilMentora["experiencia"],
                                                "Formação" => $perfilMentora["formacao"],
                                                "Áreas de conhecimento" => implode(", ", $areasMentora),
                                                "Especialidades e tecnologias" => implode(", ", $habilidadesMentora)
                                            ] as $titulo => $conteudo): ?>
                                                <?php if (trim($conteudo) !== ""): ?>
                                                    <dt><strong><?= $titulo ?></strong></dt><dd><?= nl2br(escaparSolicitacaoMentoria($conteudo), false) ?></dd>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </dl>
                                        <a class="ed-pill" href="../perfil/publico.php?id=<?= (int) $perfilMentora["id_usuario"] ?>">Ver perfil público →</a>
                                    </section>
                                </div>
                                <aside class="ed-stack">
                                    <section class="ed-surface">
                                        <div class="ed-title"><h2>Sua atuação</h2></div>
                                        <p>Os indicadores estarão disponíveis quando o AdaSPACE registrar atividades de mentoria.</p>
                                    </section>
                                    <section class="ed-surface" id="mentoradas">
                                        <div class="ed-title"><h2>Minhas mentoradas</h2></div>
                                        <p>O acompanhamento depende do vínculo de mentoria, que ainda não está disponível.</p>
                                    </section>
                                    <section class="ed-surface">
                                        <div class="ed-title"><h2>Dica do AdaSPACE</h2></div>
                                        <p>Compartilhe na seção Em destaque do seu perfil os materiais que marcaram sua trajetória.</p>
                                    </section>
                                </aside>
                            </div>
                        </div>
                    </div>
                <?php elseif ($solicitacao !== null): ?>
                    <section class="mentoria-status" aria-labelledby="titulo-status-mentoria">
                        <h2 id="titulo-status-mentoria">
                            Sua solicitação de Mentoria
                        </h2>
                        <p>
                            <strong>Status:</strong>
                            <span class="status-badge <?= escaparSolicitacaoMentoria($classeStatus[$status] ?? "") ?>">
                                <?= escaparSolicitacaoMentoria($status) ?>
                            </span>
                        </p>
                        <p role="status">
                            <?= escaparSolicitacaoMentoria(
                                $mensagemStatus[$status] ??
                                "Sua solicitação está registrada."
                            ) ?>
                        </p>
                        <p>
                            <strong>Data da solicitação:</strong>
                            <?= escaparSolicitacaoMentoria(
                                $solicitacao["data_solicitacao"] ?? ""
                            ) ?>
                        </p>
                        <div>
                            <strong>Motivação registrada</strong>
                            <p><?= nl2br(
                                escaparSolicitacaoMentoria(
                                    $solicitacao["motivacao"] ?? ""
                                ),
                                false
                            ) ?></p>
                        </div>
                    </section>
                <?php else: ?>
                    <?php if ($mensagem === ""): ?>
                        <p>
                            As solicitações passam por avaliação administrativa.
                            O envio não confirma a aprovação da função de Mentora.
                        </p>
                    <?php endif; ?>

                    <form method="POST" class="specialty-form">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escaparSolicitacaoMentoria(
                                $_SESSION["csrf_solicitacao_mentoria"]
                            ) ?>"
                        >
                        <input
                            type="hidden"
                            name="acao"
                            value="solicitar"
                        >

                        <p>
                            <label for="motivacao">Por que deseja ser Mentora?</label>
                            <textarea
                                id="motivacao"
                                name="motivacao"
                                maxlength="5000"
                                rows="8"
                                required
                                aria-describedby="motivacao-ajuda motivacao-contador"
                            ><?= escaparSolicitacaoMentoria($motivacao) ?></textarea>
                            <small id="motivacao-ajuda">
                                Descreva sua motivação em até 5.000 caracteres.
                            </small>
                            <small
                                id="motivacao-contador"
                                aria-live="polite"
                            ><?= mb_strlen($motivacao, "UTF-8") ?> de 5.000 caracteres</small>
                        </p>

                        <p>
                            O pedido será avaliado pela administração antes
                            de qualquer aprovação.
                        </p>

                        <button type="submit">Enviar solicitação</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>

    <script>
        const campoMotivacao = document.getElementById("motivacao");
        const contadorMotivacao = document.getElementById("motivacao-contador");

        if (campoMotivacao && contadorMotivacao) {
            const atualizarContador = () => {
                const quantidade = Array.from(campoMotivacao.value).length;
                contadorMotivacao.textContent =
                    `${quantidade} de 5.000 caracteres`;
            };

            campoMotivacao.addEventListener("input", atualizarContador);
        }
    </script>
</body>

</html>
