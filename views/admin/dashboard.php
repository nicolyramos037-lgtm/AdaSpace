<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (
    !isset($_SESSION["tipo"]) ||
    $_SESSION["tipo"] !== "ADMINISTRADORA"
) {
    header("Location: ../login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/AdminController.php";

$adminController = new AdminController();


// ==============================
// ALTERAÇÕES DE STATUS
// ==============================

require_once __DIR__ . "/../../config/csrf.php";
$csrfTokenAdmin = validarFormularioCsrf("admin");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (isset($_POST["id_usuario"], $_POST["status_usuario"])) {

        $adminController->alterarStatusUsuario(
            $_POST["id_usuario"],
            $_POST["status_usuario"]
        );
    }

    if (isset($_POST["id_empresa"], $_POST["status_empresa"])) {

        $adminController->alterarStatusEmpresa(
            $_POST["id_empresa"],
            $_POST["status_empresa"]
        );
    }

    if (isset($_POST["id_conteudo"], $_POST["status_conteudo"])) {

        $adminController->alterarStatusConteudo(
            $_POST["id_conteudo"],
            $_POST["status_conteudo"]
        );
    }

    if (isset($_POST["id_curso"], $_POST["status_curso"])) {

        $adminController->alterarStatusCurso(
            $_POST["id_curso"],
            $_POST["status_curso"]
        );
    }

    if (isset($_POST["id_evento"], $_POST["status_evento"])) {

        $adminController->alterarStatusEvento(
            $_POST["id_evento"],
            $_POST["status_evento"]
        );
    }

    if (isset($_POST["id_oportunidade"], $_POST["status_oportunidade"])) {

        $adminController->alterarStatusOportunidade(
            $_POST["id_oportunidade"],
            $_POST["status_oportunidade"]
        );
    }

    header("Location: dashboard.php");
    exit;
}


// ==============================
// LISTAGENS
// ==============================

$usuarios = $adminController->listarUsuarios();
$empresas = $adminController->listarEmpresas();
$conteudos = $adminController->listarConteudos();
$cursos = $adminController->listarCursos();
$eventos = $adminController->listarEventos();
$oportunidades = $adminController->listarOportunidades();

?>

<!DOCTYPE html>

<html lang="pt-br">

<head>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Painel Administrativo - AdaSpace</title>

</head>

<body data-module="admin" data-page="dashboard">

<?php
require_once __DIR__ . "/../menu/menu.php";
?>

<main class="page-container admin-dashboard" id="adaspace-content" tabindex="-1">

<h1>Painel Administrativo</h1>

<p>
    Bem-vinda,
    <?php echo htmlspecialchars($_SESSION["nome"] ?? "Administradora"); ?>.
</p>


<!-- ============================== -->
<!-- RESUMO -->
<!-- ============================== -->

<h2>Resumo</h2>

<div class="admin-summary-grid">

<p>
    Usuários:
    <?php echo count($usuarios); ?>
</p>

<p>
    Empresas:
    <?php echo count($empresas); ?>
</p>

<p>
    Conteúdos:
    <?php echo count($conteudos); ?>
</p>

<p>
    Cursos:
    <?php echo count($cursos); ?>
</p>

<p>
    Eventos:
    <?php echo count($eventos); ?>
</p>

<p>
    Oportunidades:
    <?php echo count($oportunidades); ?>
</p>

</div>

<!-- ============================== -->
<!-- USUÁRIOS -->
<!-- ============================== -->

<h2>Usuários</h2>

<table>

    <tr>

        <th>ID</th>
        <th>Nome</th>
        <th>Email</th>
        <th>Tipo</th>
        <th>Status</th>
        <th>Ação</th>

    </tr>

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

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">

                    <input
                        type="hidden"
                        name="id_usuario"
                        value="<?php echo $usuario["id_usuario"]; ?>"
                    >

                    <input
                        type="hidden"
                        name="status_usuario"
                        value="<?php
                            echo $usuario["status"] === "ATIVO"
                                ? "INATIVO"
                                : "ATIVO";
                        ?>"
                    >

                    <button type="submit">

                        <?php
                        echo $usuario["status"] === "ATIVO"
                            ? "Inativar"
                            : "Ativar";
                        ?>

                    </button>

                </form>

            </td>

        </tr>

    <?php endforeach; ?>

</table>


<!-- ============================== -->
<!-- EMPRESAS -->
<!-- ============================== -->

<h2>Empresas</h2>

<table>

    <tr>

        <th>ID</th>
        <th>Nome</th>
        <th>CNPJ</th>
        <th>Status</th>
        <th>Ação</th>

    </tr>

    <?php foreach ($empresas as $empresa): ?>

        <tr>

            <td>
                <?php echo $empresa["id_empresa"]; ?>
            </td>

            <td>
                <?php echo htmlspecialchars($empresa["nome_fantasia"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($empresa["cnpj"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($empresa["status"]); ?>
            </td>

            <td>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">

                    <input
                        type="hidden"
                        name="id_empresa"
                        value="<?php echo $empresa["id_empresa"]; ?>"
                    >

                    <input
                        type="hidden"
                        name="status_empresa"
                        value="<?php
                            echo $empresa["status"] === "ATIVA"
                                ? "INATIVA"
                                : "ATIVA";
                        ?>"
                    >

                    <button type="submit">

                        <?php
                        echo $empresa["status"] === "ATIVA"
                            ? "Inativar"
                            : "Ativar";
                        ?>

                    </button>

                </form>

            </td>

        </tr>

    <?php endforeach; ?>

</table>


<!-- ============================== -->
<!-- CONTEÚDOS -->
<!-- ============================== -->

<h2>Conteúdos</h2>

<table>

    <tr>

        <th>ID</th>
        <th>Título</th>
        <th>Status</th>
        <th>Ação</th>

    </tr>

    <?php foreach ($conteudos as $conteudo): ?>

        <tr>

            <td>
                <?php echo $conteudo["id_conteudo"]; ?>
            </td>

            <td>
                <?php echo htmlspecialchars($conteudo["titulo"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($conteudo["status"]); ?>
            </td>

            <td>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">

                    <input
                        type="hidden"
                        name="id_conteudo"
                        value="<?php echo $conteudo["id_conteudo"]; ?>"
                    >

                    <input
                        type="hidden"
                        name="status_conteudo"
                        value="<?php
                            echo $conteudo["status"] === "PUBLICADO"
                                ? "INATIVO"
                                : "PUBLICADO";
                        ?>"
                    >

                    <button type="submit">

                        <?php
                        echo $conteudo["status"] === "PUBLICADO"
                            ? "Inativar"
                            : "Publicar";
                        ?>

                    </button>

                </form>

            </td>

        </tr>

    <?php endforeach; ?>

</table>


<!-- ============================== -->
<!-- CURSOS -->
<!-- ============================== -->

<h2>Cursos <a href="cursos.php">Abrir módulo</a></h2>

<table>

    <tr>

        <th>ID</th>
        <th>Título</th>
        <th>Instituição</th>
        <th>Status</th>
        <th>Ação</th>

    </tr>

    <?php foreach ($cursos as $curso): ?>

        <tr>

            <td>
                <?php echo $curso["id_curso"]; ?>
            </td>

            <td>
                <?php echo htmlspecialchars($curso["titulo"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($curso["instituicao"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($curso["status"]); ?>
            </td>

            <td>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">

                    <input
                        type="hidden"
                        name="id_curso"
                        value="<?php echo $curso["id_curso"]; ?>"
                    >

                    <input
                        type="hidden"
                        name="status_curso"
                        value="<?php
                            echo $curso["status"] === "ATIVO"
                                ? "INATIVO"
                                : "ATIVO";
                        ?>"
                    >

                    <button type="submit">

                        <?php
                        echo $curso["status"] === "ATIVO"
                            ? "Inativar"
                            : "Ativar";
                        ?>

                    </button>

                </form>

            </td>

        </tr>

    <?php endforeach; ?>

</table>


<!-- ============================== -->
<!-- EVENTOS -->
<!-- ============================== -->

<h2>Eventos <a href="eventos.php">Abrir módulo</a></h2>

<table>

    <tr>

        <th>ID</th>
        <th>Título</th>
        <th>Organizador</th>
        <th>Modalidade</th>
        <th>Data de início</th>
        <th>Status</th>
        <th>Ação</th>

    </tr>

    <?php foreach ($eventos as $evento): ?>

        <tr>

            <td>
                <?php echo $evento["id_evento"]; ?>
            </td>

            <td>
                <?php echo htmlspecialchars($evento["titulo"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($evento["organizador"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($evento["modalidade"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($evento["data_inicio"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($evento["status"]); ?>
            </td>

            <td>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">

                    <input
                        type="hidden"
                        name="id_evento"
                        value="<?php echo $evento["id_evento"]; ?>"
                    >

                    <input
                        type="hidden"
                        name="status_evento"
                        value="<?php
                            echo $evento["status"] === "ATIVO"
                                ? "INATIVO"
                                : "ATIVO";
                        ?>"
                    >

                    <button type="submit">

                        <?php
                        echo $evento["status"] === "ATIVO"
                            ? "Inativar"
                            : "Ativar";
                        ?>

                    </button>

                </form>

            </td>

        </tr>

    <?php endforeach; ?>

</table>


<!-- ============================== -->
<!-- OPORTUNIDADES -->
<!-- ============================== -->

<h2>Oportunidades <a href="oportunidades.php">Abrir módulo</a></h2>

<table>

    <tr>

        <th>ID</th>
        <th>Título</th>
        <th>Empresa</th>
        <th>Tipo</th>
        <th>Modalidade</th>
        <th>Data limite</th>
        <th>Status</th>
        <th>Ação</th>

    </tr>

    <?php foreach ($oportunidades as $oportunidade): ?>

        <tr>

            <td>
                <?php echo $oportunidade["id_oportunidade"]; ?>
            </td>

            <td>
                <?php echo htmlspecialchars($oportunidade["titulo"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($oportunidade["empresa"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($oportunidade["tipo"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($oportunidade["modalidade"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($oportunidade["data_limite"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($oportunidade["status"]); ?>
            </td>

            <td>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrfTokenAdmin ?>">

                    <input
                        type="hidden"
                        name="id_oportunidade"
                        value="<?php echo $oportunidade["id_oportunidade"]; ?>"
                    >

                    <input
                        type="hidden"
                        name="status_oportunidade"
                        value="<?php
                            echo $oportunidade["status"] === "ATIVA"
                                ? "INATIVA"
                                : "ATIVA";
                        ?>"
                    >

                    <button type="submit">

                        <?php
                        echo $oportunidade["status"] === "ATIVA"
                            ? "Inativar"
                            : "Ativar";
                        ?>

                    </button>

                </form>

            </td>

        </tr>

    <?php endforeach; ?>

</table>

</main>

</body>

</html>