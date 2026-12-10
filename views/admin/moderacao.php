<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../login/login.php");
    exit;
}

if (
    !isset($_SESSION["tipo"]) ||
    $_SESSION["tipo"] !== "ADMINISTRADORA"
) {
    echo "Acesso permitido somente para administradoras.";
    exit;
}

require_once __DIR__ . "/../../controllers/AdminController.php";

$adminController = new AdminController();


// PROCESSAR BLOQUEIO OU REATIVAÇÃO

require_once __DIR__ . "/../../config/csrf.php";
$csrfTokenAdmin = validarFormularioCsrf("admin");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_usuario = intval($_POST["id_usuario"] ?? 0);
    $status = $_POST["status"] ?? "";

    if (
        $id_usuario > 0 &&
        ($status === "ATIVO" || $status === "INATIVO")
    ) {

        $adminController->alterarStatusUsuario(
            $id_usuario,
            $status
        );
    }

    header("Location: moderacao.php");
    exit;
}


// LISTAR USUÁRIOS

$usuarios = $adminController->listarUsuarios();

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Moderação - AdaSpace</title>

</head>

<body data-module="admin" data-page="moderacao">

    <?php
    require_once __DIR__ . "/../menu/menu.php";
    ?>

    <main class="app-content" id="adaspace-content" tabindex="-1">

    <h1>Moderação</h1>

    <p>
        Área destinada ao gerenciamento de contas da plataforma.
    </p>

    <hr>

    <h3>Contas cadastradas</h3>

    <?php if (empty($usuarios)): ?>

        <p>
            Nenhuma conta encontrada.
        </p>

    <?php else: ?>

        <table border="1" cellpadding="8">

            <tr>

                <th>Nome</th>

                <th>E-mail</th>

                <th>Tipo</th>

                <th>Status</th>

                <th>Ação</th>

            </tr>

            <?php foreach ($usuarios as $usuario): ?>

                <tr>

                    <td>
                        <?php
                        echo htmlspecialchars(
                            $usuario["nome"]
                        );
                        ?>
                    </td>

                    <td>
                        <?php
                        echo htmlspecialchars(
                            $usuario["email"]
                        );
                        ?>
                    </td>

                    <td>
                        <?php
                        echo htmlspecialchars(
                            $usuario["tipo"]
                        );
                        ?>
                    </td>

                    <td>
                        <?php
                        echo htmlspecialchars(
                            $usuario["status"]
                        );
                        ?>
                    </td>

                    <td>

                        <?php if ($usuario["status"] === "ATIVO"): ?>

                            <form
                                method="POST"
                                action="moderacao.php"
                            >
                                <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">

                                <input
                                    type="hidden"
                                    name="id_usuario"
                                    value="<?php
                                        echo $usuario["id_usuario"];
                                    ?>"
                                >

                                <input
                                    type="hidden"
                                    name="status"
                                    value="INATIVO"
                                >

                                <button type="submit">
                                    🚫 Bloquear
                                </button>

                            </form>

                        <?php else: ?>

                            <form
                                method="POST"
                                action="moderacao.php"
                            >
                                <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">

                                <input
                                    type="hidden"
                                    name="id_usuario"
                                    value="<?php
                                        echo $usuario["id_usuario"];
                                    ?>"
                                >

                                <input
                                    type="hidden"
                                    name="status"
                                    value="ATIVO"
                                >

                                <button type="submit">
                                    ✅ Reativar
                                </button>

                            </form>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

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