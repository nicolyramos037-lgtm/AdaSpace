
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header(
        "Location: /ProjetoConectaTI/ConectaTI/views/login/login.php"
    );
    exit;
}

require_once __DIR__ .
    "/../../controllers/ProfissionalController.php";
require_once __DIR__ .
    "/../../controllers/PerfilUsuarioController.php";

$nome = (string) ($_SESSION["nome"] ?? "Usuária");

$id_profissional = filter_var(
    $_GET["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if ($id_profissional === false) {
    header(
        "Location: /ProjetoConectaTI/ConectaTI/views/profissionais/profissionais.php"
    );
    exit;
}

$profissionalController = new ProfissionalController();

$profissional = $profissionalController->buscarProfissional(
    $id_profissional
);

if ($profissional === null) {
    header(
        "Location: /ProjetoConectaTI/ConectaTI/views/profissionais/profissionais.php"
    );
    exit;
}

$perfilUsuarioController = new PerfilUsuarioController();
$perfilPublico = $perfilUsuarioController->buscarDadosPublicos(
    $profissional["id_usuario"]
);
$habilidadesPublicas =
    $perfilUsuarioController->listarHabilidadesPublicas(
        $profissional["id_usuario"]
    );
$areasPublicas =
    $perfilUsuarioController->listarAreasPublicas(
        $profissional["id_usuario"]
    );
$fotoPublica = $perfilUsuarioController->imagemPublicaSegura(
    $perfilPublico["foto_perfil"] ?? $profissional["foto"] ?? ""
);
$capaPublica = $perfilUsuarioController->imagemPublicaSegura(
    $perfilPublico["imagem_capa"] ?? ""
);

$ehMentora = (int) ($profissional["eh_mentora"] ?? 0) === 1;

function escaparPerfilProfissional($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

$whatsapp = preg_replace(
    '/\D+/',
    '',
    (string) ($profissional["whatsapp"] ?? "")
);

$linkedin = trim(
    (string) (
        $perfilPublico["linkedin_url"] ??
        $profissional["linkedin"] ??
        ""
    )
);

$linkedinValido = false;

if ($linkedin !== "") {
    $partesUrl = parse_url($linkedin);

    if (is_array($partesUrl)) {
        $esquema = strtolower(
            (string) ($partesUrl["scheme"] ?? "")
        );

        $host = strtolower(
            (string) ($partesUrl["host"] ?? "")
        );

        $linkedinValido =
            $esquema === "https" &&
            in_array(
                $host,
                ["linkedin.com", "www.linkedin.com"],
                true
            );
    }
}

$github = trim((string) ($perfilPublico["github_url"] ?? ""));
$portfolio = trim((string) ($perfilPublico["portfolio_url"] ?? ""));

function urlWebValidaPerfil($url)
{
    if (!is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    return in_array(
        strtolower((string) parse_url($url, PHP_URL_SCHEME)),
        ["http", "https"],
        true
    );
}

$githubValido = urlWebValidaPerfil($github);
$portfolioValido = urlWebValidaPerfil($portfolio);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Perfil da Profissional - AdaSpace</title>

    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>"
    >
    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/perfil-interativo.css"
    >

    <style>
        .perfil-profissional-identificacao {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .perfil-profissional-mentora-selo {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.75rem;
            border: 1px solid #c6a188;
            border-radius: 999px;
            background: #f6ece0;
            color: #49352d;
            font-size: 0.85rem;
            font-weight: 700;
        }
    </style>
</head>

<body class="app-shell" data-module="profissionais" data-page="perfil">

    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="app-content profile-workspace" id="adaspace-content" tabindex="-1">

        <h1>AdaSpace</h1>

        <h2>Perfil da Profissional 👩‍💻</h2>

        <p>
            Olá, <?= escaparPerfilProfissional($nome) ?>!
        </p>

        <hr>

        <section class="profile-hero" aria-labelledby="perfil-profissional-nome">
            <div class="profile-cover">
                <?php if ($capaPublica !== ""): ?>
                    <img
                        class="profile-cover__image"
                        src="<?= escaparPerfilProfissional($capaPublica) ?>"
                        alt=""
                    >
                <?php endif; ?>
                <span class="profile-cover__sparkle" aria-hidden="true">✦</span>
            </div>
            <div class="profile-identity">
                <div class="profile-avatar">
                    <?php if ($fotoPublica !== ""): ?>
                        <img
                            src="<?= escaparPerfilProfissional($fotoPublica) ?>"
                            alt="Foto de <?= escaparPerfilProfissional(
                                $profissional["nome"] ?? ""
                            ) ?>"
                        >
                    <?php else: ?>
                        <span aria-hidden="true">
                            <?= escaparPerfilProfissional(
                                mb_strtoupper(
                                    mb_substr(
                                        (string) ($profissional["nome"] ?? ""),
                                        0,
                                        1,
                                        "UTF-8"
                                    ),
                                    "UTF-8"
                                )
                            ) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="profile-identity__copy">
                    <div class="perfil-profissional-identificacao">
                        <h2 id="perfil-profissional-nome">
                            <?= escaparPerfilProfissional(
                                $profissional["nome"] ?? ""
                            ) ?>
                        </h2>
                        <?php if ($ehMentora): ?>
                            <span class="perfil-profissional-mentora-selo">
                                ★ Mentora
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($perfilPublico["titulo_profissional"] ?? $profissional["cargo"])): ?>
                        <p class="profile-headline">
                            <?= escaparPerfilProfissional(
                                $perfilPublico["titulo_profissional"] ??
                                $profissional["cargo"]
                            ) ?>
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($perfilPublico["descricao_curta"])): ?>
                        <p><?= escaparPerfilProfissional($perfilPublico["descricao_curta"]) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($perfilPublico["localizacao"] ?? "")): ?>
                        <p class="profile-location">
                            <?= escaparPerfilProfissional(
                                $perfilPublico["localizacao"]
                            ) ?>
                        </p>
                    <?php endif; ?>
                    <?php if ($ehMentora): ?>
                        <?php
                        $socialAlvo = (int) $profissional["id_usuario"];
                        require __DIR__ . "/../perfil/_conexao.php";
                        ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <?php if ($ehMentora): ?>

            <p>
                Profissional aprovada pela administração
                para atuar como Mentora na comunidade.
            </p>

        <?php endif; ?>

        <?php if (!empty($profissional["empresa"])): ?>

            <p>
                <strong>Empresa:</strong>

                <?= escaparPerfilProfissional(
                    $profissional["empresa"]
                ) ?>
            </p>

        <?php endif; ?>

        <div class="profile-section-grid">
            <?php if (trim((string) ($perfilPublico["sobre"] ?? $profissional["biografia"] ?? "")) !== ""): ?>
                <article class="profile-card profile-card--about">
                    <p class="profile-eyebrow">Apresentação</p>
                    <h2>Sobre</h2>
                    <p>
                        <?= nl2br(
                            escaparPerfilProfissional(
                                $perfilPublico["sobre"] ??
                                $profissional["biografia"] ??
                                ""
                            )
                        ) ?>
                    </p>
                </article>
            <?php endif; ?>

            <?php if (!empty($habilidadesPublicas)): ?>
                <article class="profile-card">
                    <p class="profile-eyebrow">Conhecimentos</p>
                    <h2>Habilidades e tecnologias</h2>
                    <ul class="profile-tag-list profile-tag-list--skills">
                        <?php foreach ($habilidadesPublicas as $habilidade): ?>
                            <li><?= escaparPerfilProfissional($habilidade) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endif; ?>

            <?php
            $areasDeInteressePublicas = array_filter(
                $areasPublicas,
                static function ($area) {
                    return (int) $area["selecionada"] === 1;
                }
            );
            ?>
            <?php if ($areasDeInteressePublicas !== []): ?>
                <article class="profile-card">
                    <p class="profile-eyebrow">Interesses</p>
                    <h2>Áreas de tecnologia</h2>
                    <ul class="profile-tag-list">
                        <?php foreach ($areasDeInteressePublicas as $area): ?>
                            <li><?= escaparPerfilProfissional($area["nome"]) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endif; ?>

            <?php if (
                trim((string) ($perfilPublico["formacao"] ?? "")) !== "" ||
                trim((string) ($perfilPublico["experiencia"] ?? "")) !== ""
            ): ?>
                <article class="profile-card">
                    <p class="profile-eyebrow">Trajetória</p>
                    <h2>Formação e experiência</h2>
                    <?php if (trim((string) ($perfilPublico["formacao"] ?? "")) !== ""): ?>
                        <h3>Formação</h3>
                        <p><?= nl2br(escaparPerfilProfissional($perfilPublico["formacao"])) ?></p>
                    <?php endif; ?>
                    <?php if (trim((string) ($perfilPublico["experiencia"] ?? "")) !== ""): ?>
                        <h3>Experiência</h3>
                        <p><?= nl2br(escaparPerfilProfissional($perfilPublico["experiencia"])) ?></p>
                    <?php endif; ?>
                </article>
            <?php endif; ?>
        </div>

        <hr>

        <h3 id="contato" style="scroll-margin-top: 125px">Contato</h3>

        <?php if ($whatsapp !== ""): ?>

            <p>
                <strong>WhatsApp:</strong>

                <a
                    href="https://wa.me/<?= escaparPerfilProfissional($whatsapp) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Entrar em contato
                </a>
            </p>

        <?php else: ?>

            <p>WhatsApp não informado.</p>

        <?php endif; ?>

        <?php if ($linkedinValido): ?>

            <p>
                <strong>LinkedIn:</strong>

                <a
                    href="<?= escaparPerfilProfissional($linkedin) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Ver perfil no LinkedIn
                </a>
            </p>

        <?php else: ?>

            <p>LinkedIn não informado.</p>

        <?php endif; ?>

        <?php if ($githubValido): ?>
            <p>
                <strong>GitHub:</strong>
                <a
                    href="<?= escaparPerfilProfissional($github) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Ver perfil no GitHub
                </a>
            </p>
        <?php endif; ?>

        <?php if ($portfolioValido): ?>
            <p>
                <strong>Portfólio:</strong>
                <a
                    href="<?= escaparPerfilProfissional($portfolio) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Acessar portfólio ou site
                </a>
            </p>
        <?php endif; ?>

        <hr>

        <h3>Enviar dúvida 💬</h3>

        <p>
            Tem alguma dúvida sobre a área de atuação
            dessa profissional?
        </p>

        <p>
            <a
                href="/ProjetoConectaTI/ConectaTI/views/duvidas/cadastrar.php?id_profissional=<?= (int) $profissional["id_profissional"] ?>"
            >
                ❓ Enviar uma dúvida para esta profissional
            </a>
        </p>

        <hr>

        <p>
            <a href="/ProjetoConectaTI/ConectaTI/views/profissionais/profissionais.php">
                ← Voltar para profissionais
            </a>
        </p>

        <p>
            <a href="/ProjetoConectaTI/ConectaTI/views/inicio/inicio.php">
                ← Voltar para o início
            </a>
        </p>

    </main>

</body>

</html>
