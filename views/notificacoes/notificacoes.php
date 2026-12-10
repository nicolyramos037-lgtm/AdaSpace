<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/NotificacaoController.php";

$id_usuario = $_SESSION["id_usuario"];
$painel = ($_GET["painel"] ?? "") === "1";

$notificacaoController = new NotificacaoController();

$mensagemDestino = "";

require_once __DIR__ . "/../../config/csrf.php";
$csrfTokenNotificacoes = validarFormularioCsrf("notificacoes");

// Marcar uma notificação como lida
if (($_POST["acao"] ?? null) === "ler") {

    $id_notificacao = is_string($_POST["id"] ?? null)
        ? filter_var(
            $_POST["id"],
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        )
        : false;

    if ($id_notificacao !== false) {
        $notificacaoController->marcarComoLida(
            $id_notificacao,
            $id_usuario
        );
    }

    if (!$painel) {
        header("Location: /ProjetoConectaTI/ConectaTI/views/notificacoes/notificacoes.php", true, 303);
        exit;
    }
}

// Abrir somente destinos existentes em notificações da própria conta.
if (($_POST["acao"] ?? null) === "abrir") {
    $id_notificacao = is_string($_POST["id"] ?? null)
        ? filter_var(
            $_POST["id"],
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        )
        : false;

    if ($id_notificacao === false) {
        http_response_code(400);
        $mensagemDestino =
            "Não foi possível identificar esta notificação.";
    } else {
        $id_duvida = $notificacaoController
            ->buscarIdDuvidaRelacionada(
                $id_notificacao,
                $id_usuario
            );

        if ($id_duvida === false) {
            http_response_code(404);
            $mensagemDestino =
                "O conteúdo relacionado a esta notificação não está disponível.";
        } elseif (
            !$notificacaoController->marcarComoLida(
                $id_notificacao,
                $id_usuario
            )
        ) {
            http_response_code(503);
            $mensagemDestino =
                "Não foi possível atualizar o status da notificação.";
        } else {
            $destino = "/ProjetoConectaTI/ConectaTI/views/duvidas/visualizar.php?id=" . $id_duvida . "#respostas";
            if ($painel) {
                header("X-Notification-Location: " . $destino, true, 204);
            } else {
                header("Location: " . $destino, true, 303);
            }
            exit;
        }
    }
}


// Marcar todas como lidas
if (($_POST["acao"] ?? null) === "ler_todas") {

    $notificacaoController->marcarTodasComoLidas(
        $id_usuario
    );

    if (!$painel) {
        header("Location: /ProjetoConectaTI/ConectaTI/views/notificacoes/notificacoes.php", true, 303);
        exit;
    }
}


// Buscar notificações
$notificacoes = $notificacaoController->listarPorUsuario(
    $id_usuario
);

$totalNaoLidas = $notificacaoController->contarNaoLidas(
    $id_usuario
);

if ($painel) {
    header("Cache-Control: no-store");
    require __DIR__ . "/_painel.php";
    exit;
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificações - AdaSpace</title>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">
</head>

<body class="app-shell" data-module="notificacoes" data-page="notificacoes">

<?php require_once __DIR__ . "/../menu/menu.php"; ?>

<main class="app-content notifications-page" id="adaspace-content" tabindex="-1">

<h1>Notificações</h1>

<?php if ($mensagemDestino !== ""): ?>
    <p role="status">
        <?= htmlspecialchars($mensagemDestino, ENT_QUOTES, "UTF-8") ?>
    </p>
<?php endif; ?>

<p>
    Você possui
    <strong><?= $totalNaoLidas ?></strong>
    notificação(ões) não lida(s).
</p>


<?php if (count($notificacoes) === 0): ?>

    <p>
        Você ainda não possui notificações.
    </p>

<?php else: ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrfTokenNotificacoes ?>">
        <button class="notification-action" type="submit" name="acao" value="ler_todas">
            Marcar todas como lidas
        </button>
    </form>


    <div class="notifications-list">

        <?php foreach ($notificacoes as $notificacao): ?>

            <?php
            $idDuvidaDestino = filter_var(
                $notificacao["id_duvida_destino"] ?? null,
                FILTER_VALIDATE_INT,
                ["options" => ["min_range" => 1]]
            );
            $possuiDestino =
                $notificacao["tipo"] === "DUVIDA" &&
                $idDuvidaDestino !== false;
            ?>

            <article class="notification-card">
                <?php if ($possuiDestino): ?>
                    <form method="POST" class="notification-card__link">
                        <input type="hidden" name="csrf_token" value="<?= $csrfTokenNotificacoes ?>">
                        <input type="hidden" name="id" value="<?= (int) $notificacao["id_notificacao"] ?>">
                        <button class="notification-open" type="submit" name="acao" value="abrir"
                            aria-label="Abrir <?= htmlspecialchars($notificacao["titulo"], ENT_QUOTES, "UTF-8") ?>"></button>
                <?php endif; ?>
                    <div class="notification-card__header">
                        <?php if ($notificacao["lida"] == 0): ?>

                            <span class="notification-indicator" aria-label="Não lida">
                                🔵
                            </span>

                        <?php else: ?>

                            <span class="notification-indicator" aria-label="Lida">
                                ⚪
                            </span>

                        <?php endif; ?>

                        <h2>
                            <?= htmlspecialchars($notificacao["titulo"]) ?>
                        </h2>
                    </div>

                    <p>
                        <?= htmlspecialchars($notificacao["mensagem"]) ?>
                    </p>

                    <p class="notification-meta">
                        Tipo:
                        <?= htmlspecialchars($notificacao["tipo"]) ?>
                    </p>

                    <p class="notification-meta">
                        Data:
                        <?= htmlspecialchars($notificacao["data_criacao"]) ?>
                    </p>

                <?php if ($possuiDestino): ?>
                    </form>
                <?php else: ?>
                    <p class="notification-meta">
                        O conteúdo relacionado não está disponível.
                    </p>
                <?php endif; ?>

                <?php if ($notificacao["lida"] == 0): ?>

                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $csrfTokenNotificacoes ?>">
                        <input type="hidden" name="id" value="<?= (int) $notificacao["id_notificacao"] ?>">
                        <button class="notification-action" type="submit" name="acao" value="ler">
                            Marcar como lida
                        </button>
                    </form>

                <?php else: ?>

                    <span>
                        Lida
                    </span>

                <?php endif; ?>
            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

</main>

</body>

</html>
