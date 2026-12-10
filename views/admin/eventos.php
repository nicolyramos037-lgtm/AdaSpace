<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../login/login.php");
    exit;
}

if (
    !isset($_SESSION["tipo"]) ||
    $_SESSION["tipo"] !== "ADMINISTRADORA"
) {
    http_response_code(403);
    echo "Acesso permitido somente para administradoras.";
    exit;
}

require_once __DIR__ . "/../../controllers/AdminController.php";

$adminController = new AdminController();
$mensagem = "";

require_once __DIR__ . "/../../config/csrf.php";
$csrfTokenAdmin = validarFormularioCsrf("admin");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_evento = filter_input(INPUT_POST, "id_evento", FILTER_VALIDATE_INT);
    $status = $_POST["status_evento"] ?? "";

    if ($id_evento && $adminController->alterarStatusEvento($id_evento, $status)) {
        header("Location: eventos.php?atualizado=1");
        exit;
    }

    $mensagem = "Não foi possível atualizar o status do evento.";
}

if (($_GET["atualizado"] ?? "") === "1") {
    $mensagem = "Status do evento atualizado.";
}

$eventos = $adminController->listarEventos();
$nome = $_SESSION["nome"] ?? "Administradora";

function escaparEventoAdmin($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eventos - Administração</title>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">
</head>
<body data-module="admin" data-page="eventos">
    <?php require_once __DIR__ . "/../menu/menu.php"; ?>
    <main class="page-container" id="adaspace-content" tabindex="-1">
        <h1>Gerenciamento de eventos</h1>
        <p>Olá, <?php echo escaparEventoAdmin($nome); ?>!</p>

        <?php if ($mensagem !== ""): ?>
            <p role="status"><?php echo escaparEventoAdmin($mensagem); ?></p>
        <?php endif; ?>

        <?php if (empty($eventos)): ?>
            <article><p>Nenhum evento cadastrado.</p></article>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Evento</th>
                            <th>Organizador</th>
                            <th>Local</th>
                            <th>Modalidade</th>
                            <th>Período</th>
                            <th>Gratuito</th>
                            <th>Link</th>
                            <th>Status</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eventos as $evento): ?>
                            <tr>
                                <td><?php echo (int) $evento["id_evento"]; ?></td>
                                <td>
                                    <strong><?php echo escaparEventoAdmin($evento["titulo"]); ?></strong>
                                    <br>
                                    <?php echo escaparEventoAdmin($evento["descricao"]); ?>
                                </td>
                                <td><?php echo escaparEventoAdmin($evento["organizador"]); ?></td>
                                <td><?php echo escaparEventoAdmin($evento["local_evento"]); ?></td>
                                <td><?php echo escaparEventoAdmin($evento["modalidade"]); ?></td>
                                <td>
                                    <?php echo escaparEventoAdmin($evento["data_inicio"]); ?>
                                    –
                                    <?php echo escaparEventoAdmin($evento["data_fim"]); ?>
                                </td>
                                <td><?php echo (int) $evento["gratuito"] === 1 ? "Sim" : "Não"; ?></td>
                                <td>
                                    <?php if (!empty($evento["link"])): ?>
                                        <a href="<?php echo escaparEventoAdmin($evento["link"]); ?>" target="_blank" rel="noopener noreferrer">
                                            Acessar
                                        </a>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td><?php echo escaparEventoAdmin($evento["status"]); ?></td>
                                <td>
                                    <form method="POST" action="eventos.php">
                                        <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">
                                        <input type="hidden" name="id_evento" value="<?php echo (int) $evento["id_evento"]; ?>">
                                        <input
                                            type="hidden"
                                            name="status_evento"
                                            value="<?php echo $evento["status"] === "ATIVO" ? "INATIVO" : "ATIVO"; ?>"
                                        >
                                        <button type="submit">
                                            <?php echo $evento["status"] === "ATIVO" ? "Inativar" : "Ativar"; ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <p><a href="admin.php">Voltar para administração</a></p>
    </main>
</body>
</html>