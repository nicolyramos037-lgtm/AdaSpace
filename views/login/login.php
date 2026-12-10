<?php

session_start();

require_once __DIR__ . "/../../controllers/UsuarioController.php";
require_once __DIR__ . "/../../controllers/QuestionarioController.php";

$mensagem = "";
$cookieEmail = $_COOKIE["adaspace_email"] ?? "";
$emailExibido = is_string($cookieEmail) ? $cookieEmail : "";
$lembrarEmail = $emailExibido !== "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = $_POST["email"] ?? null;
    $senha = $_POST["senha"] ?? null;

    $emailExibido = is_string($email) ? $email : "";
    $lembrarEmail = ($_POST["lembrar_email"] ?? "") === "1";
    $controller = new UsuarioController();

    $usuario = is_string($email) && is_string($senha)
        ? $controller->login($email, $senha)
        : false;

    if ($usuario !== false) {

        session_regenerate_id(true);
        $_SESSION["id_usuario"] = $usuario["id_usuario"];
        $_SESSION["nome"] = $usuario["nome"];
        $_SESSION["email"] = $usuario["email"];
        $_SESSION["tipo"] = $usuario["tipo"];

        setcookie("adaspace_email", $lembrarEmail ? $usuario["email"] : "", [
            "expires" => time() + ($lembrarEmail ? 30 * 86400 : -3600),
            "path" => "/ProjetoConectaTI/ConectaTI/views/login/",
            "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
            "httponly" => true,
            "samesite" => "Lax",
        ]);

        try {
            if ($usuario["tipo"] === "EMPRESA") {
                require_once __DIR__ . "/../../controllers/EmpresaController.php";
                if ((new EmpresaController())->buscarPorUsuario((int) $usuario["id_usuario"]) === null) {
                    header("Location: /ProjetoConectaTI/ConectaTI/views/empresa/cadastro.php");
                    exit;
                }
            }

            if (
                $usuario["tipo"] === "USUARIA" &&
                !(new QuestionarioController())->estaConcluido((int) $usuario["id_usuario"])
            ) {
                header("Location: /ProjetoConectaTI/ConectaTI/views/questionario/questionario.php");
                exit;
            }

            header("Location: /ProjetoConectaTI/ConectaTI/views/inicio/inicio.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            error_log("Falha ao verificar conclusão do cadastro após login: " . $e->getMessage());
            $mensagem = "Login efetuado, mas não foi possível verificar seu cadastro. Tente novamente.";
        }

    } else {

        $mensagem = "E-mail ou senha incorretos.";
    }
}

require_once __DIR__ . "/../acesso/componentes.php";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · AdaSPACE</title>
    <link rel="stylesheet" href="../../public/css/acesso.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/acesso.css") ?>">
    <script src="../../public/js/acesso.js" defer></script>
</head>
<body class="papel papel-login">
<main class="papel-cena">
    <h1 class="papel-titulo">Login AdaSPACE</h1>
    <form class="papel-form" method="post">
        <header class="login-intro">
            <h2>Entre na <em>sua conta</em></h2>
            <p>e continue explorando a <u>comunidade</u>.</p>
        </header>
        <?php if ($mensagem !== ""): ?>
            <p class="acesso-alerta" role="alert"><?= htmlspecialchars($mensagem) ?></p>
        <?php endif; ?>
        <div class="papel-campo">
            <?= iconeAcesso("mail") ?>
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" placeholder="seuemail@exemplo.com" autocomplete="username" value="<?= htmlspecialchars($emailExibido) ?>" required>
        </div>
        <div class="papel-campo">
            <?= iconeAcesso("lock") ?>
            <label for="senha">Senha</label>
            <div class="senha-controle">
                <input id="senha" name="senha" type="password" placeholder="Digite sua senha" autocomplete="current-password" required>
                <button type="button" data-senha="senha" aria-label="Mostrar senha" aria-pressed="false" hidden><?= iconeAcesso("eye") ?></button>
            </div>
        </div>
        <div class="login-opcoes">
            <label><input type="checkbox" name="lembrar_email" value="1"<?= $lembrarEmail ? " checked" : "" ?> title="Salva seu e-mail neste dispositivo"> Lembrar de mim</label>
            <button type="button" class="link-texto" data-dialogo="recuperacao" hidden>Esqueci minha senha?</button>
        </div>
        <button class="acesso-botao" type="submit">Entrar <span aria-hidden="true">→</span></button>
        <p class="papel-rodape"><span aria-hidden="true">✦</span> <span>Ainda não tem uma conta? <a href="../cadastro/cadastro.php">Cadastre-se</a></span> <span aria-hidden="true">✦</span></p>
    </form>
    <dialog id="recuperacao">
        <h2>Esqueci minha senha</h2>
        <p>A recuperação de senha por e-mail ainda não está disponível no AdaSPACE.</p>
        <form method="dialog"><button class="acesso-botao">Voltar ao login</button></form>
    </dialog>
</main>
</body>
</html>
