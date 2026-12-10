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

require_once __DIR__ . "/../../controllers/UsuarioController.php";

$nome = $_SESSION["nome"] ?? "Administradora";

$controller = new UsuarioController();

$usuarios = $controller->listarUsuarios();

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Usuários - Administração</title>

</head>

<body data-module="admin" data-page="usuarios">

    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="page-container" id="adaspace-content" tabindex="-1">
    <h1>Gerenciamento de usuários</h1>

    <p>
        Olá, <?php echo htmlspecialchars($nome); ?>!
    </p>

    <hr>

    <h3>Usuários cadastrados</h3>

    <?php if (count($usuarios) > 0): ?>

        <div class="table-container">
        <table>

            <thead>
            <tr>

                <th>ID</th>

                <th>Nome</th>

                <th>E-mail</th>

                <th>Tipo</th>

                <th>Status</th>

                <th>Data de cadastro</th>

            </tr>
            </thead>

            <tbody>
            <?php foreach ($usuarios as $usuario): ?>

                <tr>

                    <td>
                        <?php echo $usuario["id_usuario"]; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($usuario["nome"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($usuario["email"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($usuario["tipo"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($usuario["status"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($usuario["data_cadastro"]); ?>
                    </td>

                </tr>

            <?php endforeach; ?>
            </tbody>

        </table>
        </div>

    <?php else: ?>

        <p>
            Nenhum usuário cadastrado.
        </p>

    <?php endif; ?>

    <hr>

    <p>
        <a href="admin.php">
            ← Voltar para administração
        </a>
    </p>

    </main>
</body>

</html>