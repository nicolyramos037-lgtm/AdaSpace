
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$currentScript = $_SERVER["SCRIPT_NAME"] ?? "";

$currentRoute = basename(dirname($currentScript))
    . "/" . basename($currentScript);

$navPageMap = [
    "inicio/inicio.php" => "inicio",
    "conteudos/conteudos.php" => "cursos",
    "historias/historias.php" => "historias",
    "conteudos/visualizar.php" => "cursos",
    "cursos/cursos.php" => "cursos",
    "cursos/detalhes.php" => "cursos",
    "eventos/eventos.php" => "eventos",
    "oportunidades/oportunidades.php" => "oportunidades",
    "oportunidades/cadastrar.php" => "oportunidades_cadastrar",
    "empresa/perfil.php" => "empresa_perfil",
    "empresa/editar.php" => "empresa_editar",
    "profissionais/profissionais.php" => "profissionais",
    "profissionais/perfil.php" => "profissionais",
    "mentoria/solicitar.php" => "mentoria",
    "duvidas/duvidas.php" => "duvidas",
    "duvidas/cadastrar.php" => "duvidas",
    "duvidas/recebidas.php" => "duvidas_recebidas",
    "duvidas/responder.php" => "duvidas_recebidas",
    "duvidas/visualizar.php" => "duvidas",
    "notificacoes/notificacoes.php" => "notificacoes",
    "favoritos/favoritos.php" => "favoritos",
    "perfil/perfil.php" => "perfil",
    "perfil/conexoes.php" => "conexoes",
    "perfil/dados-seguranca.php" => "dados_seguranca",
    "perfil/editar.php" => "perfil",
    "perfil/publico.php" => "perfil",
    "admin/admin.php" => "administracao",
    "admin/dashboard.php" => "administracao",
    "admin/cadastrar_conteudo.php" => "administracao",
    "admin/conteudos.php" => "administracao",
    "admin/cursos.php" => "administracao",
    "admin/eventos.php" => "administracao",
    "admin/moderacao.php" => "administracao",
    "admin/oportunidades.php" => "administracao",
    "admin/usuarios.php" => "administracao",
    "admin/solicitacoes_mentoria.php" => "solicitacoes_mentoria",
    "admin/solicitacoes_profissionais.php" => "administracao",
];

$currentNavItem = $navPageMap[$currentRoute] ?? "";

$tipoUsuario = $_SESSION["tipo"] ?? "";

$communityLinks = [
    ["Para você", "/ProjetoConectaTI/ConectaTI/views/inicio/inicio.php", "inicio", "⌂"],
    ["Aprendizado", "/ProjetoConectaTI/ConectaTI/views/conteudos/conteudos.php", "cursos", "✦"],
    ["Eventos", "/ProjetoConectaTI/ConectaTI/views/eventos/eventos.php", "eventos", "▣"],
    ["Histórias inspiradoras", "/ProjetoConectaTI/ConectaTI/views/historias/historias.php", "historias", "♡"],
];

$networkLinks = [
    ["Profissionais", "/ProjetoConectaTI/ConectaTI/views/profissionais/profissionais.php", "profissionais", "♙"],
    ["Comunidade", "/ProjetoConectaTI/ConectaTI/views/duvidas/duvidas.php", "duvidas", "?"],
    ["Oportunidades", "/ProjetoConectaTI/ConectaTI/views/oportunidades/oportunidades.php", "oportunidades", "↗"],
];

$accountLinks = [
    ["Favoritos", "/ProjetoConectaTI/ConectaTI/views/favoritos/favoritos.php", "favoritos", "☆"],
    ["Meu perfil", "/ProjetoConectaTI/ConectaTI/views/perfil/perfil.php", "perfil", "♙"],
    ["Dados e segurança", "/ProjetoConectaTI/ConectaTI/views/perfil/dados-seguranca.php", "dados_seguranca", "⚙"],
    ["Sair", "/ProjetoConectaTI/ConectaTI/logout.php", "", "↪"],
];

$roleLinks = [];

if ($tipoUsuario === "EMPRESA") {
    $roleLinks = [
        ["Cadastrar oportunidade", "/ProjetoConectaTI/ConectaTI/views/oportunidades/cadastrar.php", "oportunidades_cadastrar", "＋"],
        ["Meu perfil empresarial", "/ProjetoConectaTI/ConectaTI/views/empresa/perfil.php", "empresa_perfil", "♙"],
        ["Editar empresa", "/ProjetoConectaTI/ConectaTI/views/empresa/editar.php", "empresa_editar", "✎"],
        ["Dúvidas recebidas", "/ProjetoConectaTI/ConectaTI/views/duvidas/recebidas.php", "duvidas_recebidas", "?"],
    ];
} elseif ($tipoUsuario === "PROFISSIONAL") {
    $roleLinks = [
        ["Quero ser mentora", "/ProjetoConectaTI/ConectaTI/views/mentoria/solicitar.php", "mentoria", "✦"],
        ["Dúvidas recebidas", "/ProjetoConectaTI/ConectaTI/views/duvidas/recebidas.php", "duvidas_recebidas", "?"],
    ];
} elseif ($tipoUsuario === "ADMINISTRADORA") {
    $roleLinks = [
        ["Administração", "/ProjetoConectaTI/ConectaTI/views/admin/admin.php", "administracao", "⚙"],
        ["Solicitações de Mentoria", "/ProjetoConectaTI/ConectaTI/views/admin/solicitacoes_mentoria.php", "solicitacoes_mentoria", "✦"],
    ];
}

$navIcons = [
    "inicio" => '<path d="m3 10 9-7 9 7v10H3zM9 20v-6h6v6"/>',
    "cursos" => '<path d="M12 6v14M3 4c4 0 6 0 9 2 3-2 5-2 9-2v14c-4 0-6 0-9 2-3-2-5-2-9-2z"/>',
    "eventos" => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/>',
    "historias" => '<path d="M9 18h6m-5 3h4m-5-3v-1a4 4 0 0 0-1.2-3 6 6 0 1 1 8.4 0 4 4 0 0 0-1.2 3v1"/>',
    "profissionais" => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v2m2-15a3 3 0 0 1 0 6m4 9v-2a5 5 0 0 0-3-4.6"/>',
    "duvidas" => '<path d="M21 11a8 8 0 0 1-8 8H8l-4 2v-5a8 8 0 0 1 17-5Z"/><path d="M10 8a2 2 0 1 1 3 2c-.8.4-1 1-1 2m0 3h.01"/>',
    "oportunidades" => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V4h8v3M3 12a24 24 0 0 0 18 0m-9 1v2"/>',
];

$renderLink = static function (array $item, bool $searchable = true) use ($currentNavItem, $navIcons): void {
    [$label, $href, $navItem, $icon] = $item;
    $active = $navItem !== "" && $currentNavItem === $navItem;
    $navIcon = $searchable ? ($navIcons[$navItem] ?? null) : null;
    $iconMarkup = $navIcon === null
        ? htmlspecialchars($icon, ENT_QUOTES, "UTF-8")
        : '<svg viewBox="0 0 24 24" focusable="false">' . $navIcon . '</svg>';

    echo '<a class="home-sidebar-link' . ($active ? " is-active" : "")
        . '" href="' . htmlspecialchars($href, ENT_QUOTES, "UTF-8") . '"'
        . ($active ? ' aria-current="page"' : "")
        . ($searchable ? ' data-shell-search-item' : '')
        . '><span aria-hidden="true">'
        . $iconMarkup . '</span>'
        . ($navIcon !== null ? '<span class="home-nav-label">' : '')
        . htmlspecialchars($label, ENT_QUOTES, "UTF-8")
        . ($navIcon !== null ? '</span>' : '') . '</a>';
};

$renderGroup = static function (string $title, array $items, bool $searchable = true) use ($renderLink): void {
    if ($items === []) {
        return;
    }

    echo '<div class="home-sidebar-group"' . ($searchable ? ' data-shell-search-section' : '') . '>';
    echo '<p class="home-sidebar-group__title">'
        . htmlspecialchars($title, ENT_QUOTES, "UTF-8") . '</p>';
    foreach ($items as $item) {
        $renderLink($item, $searchable);
    }
    echo '</div>';
};

$renderSidebar = static function () use ($renderGroup, $communityLinks, $networkLinks): void {
    ?>
<aside class="home-community-sidebar">
    <nav class="home-sidebar-nav" aria-label="Seções da plataforma">
        <?php
        $renderGroup("Explorar", $communityLinks);
        $renderGroup("Rede e carreira", $networkLinks);
        ?>

        <p
            class="home-search-feedback"
            role="status"
            aria-live="polite"
            data-shell-search-empty
            hidden
        >Nenhuma funcionalidade encontrada.</p>
    </nav>
</aside>
    <?php
};

$isHome = $currentRoute === "inicio/inicio.php";
$nomeMenu = $_SESSION["nome"] ?? "Meu perfil";
if (!isset($fotoContaMenu) && isset($_SESSION["id_usuario"])) {
    require_once __DIR__ . "/../../controllers/PerfilUsuarioController.php";
    try {
        $contaMenu = new PerfilUsuarioController();
        $dadosContaMenu = $contaMenu->buscarPerfil();
        $fotoContaMenu = $contaMenu->imagemPublicaSegura($dadosContaMenu["foto_perfil"] ?? "");
    } catch (mysqli_sql_exception $erroContaMenu) {
        error_log("Não foi possível carregar a foto do menu: " . $erroContaMenu->getCode());
    }
}
$fotoContaMenu = $fotoContaMenu ?? "";
$notificacoesNaoLidas = (int) ($totalNaoLidas ?? 0);
if (!isset($totalNaoLidas) && isset($_SESSION["id_usuario"])) {
    require_once __DIR__ . "/../../controllers/NotificacaoController.php";
    try {
        $notificacoesNaoLidas = (int) (new NotificacaoController())->contarNaoLidas((int) $_SESSION["id_usuario"]);
    } catch (mysqli_sql_exception $erroNotificacoes) {
        error_log("Não foi possível contar as notificações: " . $erroNotificacoes->getCode());
    }
}


?>

<a class="adaspace-skip" href="#<?= $isHome ? "home-content" : "adaspace-content" ?>">Ir para o conteúdo</a>
<header class="home-topbar">
    <a
        class="home-brand"
        href="/ProjetoConectaTI/ConectaTI/views/inicio/inicio.php"
        aria-label="AdaSpace - Início"
    >
        <img class="home-brand__art" src="/ProjetoConectaTI/ConectaTI/public/img/logo-aquarela.png" alt="" width="705" height="355">
    </a>

    <?php if (isset($buscaComunidadeMenu)): ?>
        <form class="home-search community-menu-search" action="/ProjetoConectaTI/ConectaTI/views/duvidas/duvidas.php" method="get" role="search">
            <button type="submit" aria-label="Buscar na Comunidade">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
            </button>
            <input type="search" id="community-search-feed" name="q" placeholder="Buscar no AdaSpace..." aria-label="Buscar na Comunidade" maxlength="100" value="<?= htmlspecialchars($buscaComunidadeMenu["termo"], ENT_QUOTES, "UTF-8") ?>">
            <?php if ($buscaComunidadeMenu["tipo"] !== ""): ?>
                <input type="hidden" name="tipo" value="<?= htmlspecialchars($buscaComunidadeMenu["tipo"], ENT_QUOTES, "UTF-8") ?>">
            <?php endif; ?>
        </form>
    <?php else: ?>
    <label class="home-search">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="10.8" cy="10.8" r="6.8"></circle>
            <path d="m16 16 4.5 4.5"></path>
        </svg>
        <input
            type="search"
            placeholder="Buscar…"
            aria-label="<?= $isHome ? "Buscar nesta página" : "Buscar nas seções da plataforma" ?>"
            <?= $isHome ? "data-home-search" : "data-shell-search" ?>
        >
    </label>
    <?php endif; ?>

    <div class="home-topbar__actions">
        <a class="home-notifications" href="/ProjetoConectaTI/ConectaTI/views/perfil/conexoes.php"
            data-topbar-open="connections" aria-label="Conexões" title="Conexões">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="10" cy="8" r="3.3"></circle>
                <path d="M3.5 20v-1.5a5 5 0 0 1 5-5h3a5 5 0 0 1 5 5V20M19 8v6m-3-3h6"></path>
            </svg>
        </a>
        <section id="home-connections-panel" class="home-notifications-panel" data-topbar-panel="connections" popover role="dialog" aria-labelledby="home-connections-title">
            <div class="home-notifications-panel__heading">
                <h2 id="home-connections-title">Conexões</h2>
                <button type="button" data-panel-close aria-label="Fechar conexões">×</button>
            </div>
            <p class="home-notifications-panel__error" role="alert" hidden></p>
            <div class="home-notifications-panel__body" data-panel-body>
                <p role="status">Carregando conexões…</p>
            </div>
        </section>
        <a
            class="home-notifications"
            href="/ProjetoConectaTI/ConectaTI/views/notificacoes/notificacoes.php"
            data-notifications-trigger
            data-topbar-open="notifications"
            aria-label="Notificações, <?= $notificacoesNaoLidas ?> não lidas"
            <?= $currentNavItem === "notificacoes" ? 'aria-current="page"' : "" ?>
        >
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                <path d="M10 21h4"></path>
            </svg>
            <span class="home-notifications__count" aria-hidden="true"<?= $notificacoesNaoLidas === 0 ? " hidden" : "" ?>>
                <?= $notificacoesNaoLidas > 9 ? "9+" : $notificacoesNaoLidas ?>
            </span>
        </a>
        <section id="home-notifications-panel" class="home-notifications-panel" data-topbar-panel="notifications" popover role="dialog" aria-labelledby="home-notifications-title">
            <div class="home-notifications-panel__heading">
                <h2 id="home-notifications-title">Notificações</h2>
                <button type="button" data-panel-close data-notifications-close aria-label="Fechar notificações">×</button>
            </div>
            <p class="home-notifications-panel__error" role="alert" hidden></p>
            <div class="home-notifications-panel__body" data-panel-body data-notifications-body>
                <p role="status">Carregando notificações…</p>
            </div>
        </section>
        <details class="home-account" data-account-menu>
            <summary class="home-user">
                <span class="home-user__avatar" aria-hidden="true">
                    <?php if ($fotoContaMenu !== ""): ?>
                        <img src="<?= htmlspecialchars($fotoContaMenu, ENT_QUOTES, "UTF-8") ?>" alt="" width="36" height="36">
                    <?php else: ?>
                        <svg viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="3.5"></circle>
                            <path d="M5 20a7 7 0 0 1 14 0"></path>
                        </svg>
                    <?php endif; ?>
                </span>
                <span class="home-user__name">
                    <?= htmlspecialchars($nomeMenu, ENT_QUOTES, "UTF-8") ?>
                </span>
                <span class="home-account__label">Minha conta</span>
            </summary>
            <nav class="home-account__panel" aria-label="Minha conta">
                <?php
                $renderGroup("Minha conta", $accountLinks, false);
                if ($roleLinks !== []) {
                    $roleHeading = match ($tipoUsuario) {
                        "ADMINISTRADORA" => "Administração",
                        "EMPRESA" => "Área da empresa",
                        default => "Área profissional",
                    };
                    $renderGroup($roleHeading, $roleLinks, false);
                }
                ?>
            </nav>
        </details>
    </div>
</header>

<?php $renderSidebar(); ?>

<?php if (!$isHome): ?>
<script
    src="/ProjetoConectaTI/ConectaTI/public/js/home.js?v=<?= (int) filemtime(__DIR__ . "/../../public/js/home.js") ?>"
    defer
></script>
<?php endif; ?>
<script
    src="/ProjetoConectaTI/ConectaTI/public/js/paineis-cabecalho.js?v=<?= (int) filemtime(__DIR__ . "/../../public/js/paineis-cabecalho.js") ?>"
    defer
></script>
