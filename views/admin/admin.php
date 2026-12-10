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

$nome = $_SESSION["nome"] ?? "Administradora";

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administração - AdaSpace</title>

</head>

<body data-module="admin" data-page="admin">

    <?php
    require_once __DIR__ . "/../menu/menu.php";
    ?>

    <main class="app-content" id="adaspace-content" tabindex="-1">

    <h1>Área administrativa</h1>

    <p>
        Olá, <?php echo htmlspecialchars($nome); ?>!
    </p>

    <p>
        Bem-vinda ao painel de administração da AdaSpace.
    </p>

    <hr>

    <h3>Gerenciamento</h3>

    <p>
        <a href="dashboard.php">
            📊 Dashboard Administrativo
        </a>
    </p>

    <p>
        <a href="usuarios.php">
            👥 Gerenciar Usuários
        </a>
    </p>

    <p>
        <a href="solicitacoes_profissionais.php">
            Solicitações Profissionais
        </a>
    </p>

    <p>
        <a href="solicitacoes_mentoria.php">
            Solicitações de Mentoria
        </a>
    </p>

    <p>
        <a href="conteudos.php">
            📚 Gerenciar Conteúdos
        </a>
    </p>

    <p>
        <a href="cursos.php">
            🎓 Gerenciar Cursos
        </a>
    </p>

    <p>
        <a href="eventos.php">
            📅 Gerenciar Eventos
        </a>
    </p>

    <p>
        <a href="oportunidades.php">
            💼 Gerenciar Oportunidades
        </a>
    </p>

    <hr>

    <h3>🛡️ Moderação</h3>

    <p>
        Acesse a área de moderação para gerenciar
        contas que possam estar violando as diretrizes
        da plataforma.
    </p>

    <p>
        <a href="moderacao.php">
            🛡️ Gerenciar Moderação
        </a>
    </p>

    <hr>

    <h3>Dashboard</h3>

    <p>
        O dashboard reúne o gerenciamento geral do sistema,
        incluindo usuários, empresas, conteúdos, cursos,
        eventos e oportunidades.
    </p>

    <p>
        <a href="dashboard.php">
            ➜ Acessar gerenciamento geral
        </a>
    </p>

    <hr>

    <p>
        <a href="../inicio/inicio.php">
            ← Voltar para o início
        </a>
    </p>

    </main>
</body>

</html>