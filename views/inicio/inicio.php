<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../config/conexao.php";
require_once __DIR__ . "/../../controllers/ConteudoController.php";
require_once __DIR__ . "/../../controllers/CursoController.php";
require_once __DIR__ . "/../../controllers/EventoController.php";
require_once __DIR__ . "/../../controllers/OportunidadeController.php";
require_once __DIR__ . "/../../controllers/NotificacaoController.php";

$id_usuario = $_SESSION["id_usuario"];
$nome = $_SESSION["nome"];

/*
|--------------------------------------------------------------------------
| Buscar preferências da usuária
|--------------------------------------------------------------------------
*/

$sqlPreferencia = "SELECT
                        nivel_ti,
                        objetivo
                   FROM preferencia_usuario
                   WHERE id_usuario = ?";

$stmtPreferencia = $conexao->prepare($sqlPreferencia);

$stmtPreferencia->bind_param(
    "i",
    $id_usuario
);

$stmtPreferencia->execute();

$resultadoPreferencia = $stmtPreferencia->get_result();

$preferencia = $resultadoPreferencia->fetch_assoc();

/*
|--------------------------------------------------------------------------
| Buscar áreas escolhidas
|--------------------------------------------------------------------------
*/

$sqlAreas = "SELECT
                a.nome
             FROM usuario_area ua

             INNER JOIN area_ti a
                ON ua.id_area = a.id_area

             WHERE ua.id_usuario = ?

             ORDER BY a.nome";

$stmtAreas = $conexao->prepare($sqlAreas);

$stmtAreas->bind_param(
    "i",
    $id_usuario
);

$stmtAreas->execute();

$resultadoAreas = $stmtAreas->get_result();

$areas = [];

while ($area = $resultadoAreas->fetch_assoc()) {
    $areas[] = $area["nome"];
}

/*
|--------------------------------------------------------------------------
| Buscar conteúdos personalizados
|--------------------------------------------------------------------------
*/

$conteudoController = new ConteudoController();

$conteudos = $conteudoController->listarConteudosPorUsuario(
    $id_usuario
);

/*
|--------------------------------------------------------------------------
| Buscar cursos personalizados
|--------------------------------------------------------------------------
*/

$cursoController = new CursoController();

$cursos = $cursoController->listarCursosPorUsuario(
    $id_usuario
);

$eventoController = new EventoController();

$eventos = $eventoController->listarEventosPorUsuario(
    $id_usuario
);

$oportunidadeController = new OportunidadeController();

$oportunidades = $oportunidadeController->listarOportunidadesPorUsuario(
    $id_usuario
);

$notificacaoController = new NotificacaoController();
$totalNaoLidas = (int) $notificacaoController->contarNaoLidas($id_usuario);

$primeiroNome = explode(" ", trim((string) $nome), 2)[0];

$imagensEventos = [
    "/ProjetoConectaTI/ConectaTI/public/images/events/feedback-workshop.webp",
    "/ProjetoConectaTI/ConectaTI/public/images/events/hackathon-ia.webp",
    "/ProjetoConectaTI/ConectaTI/public/images/events/lideranca-tecnica.webp",
    "/ProjetoConectaTI/ConectaTI/public/images/events/mentoria-dados.webp",
];

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Início - AdaSpace</title>
    <link rel="stylesheet" href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>">
    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/home-redesign.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/home-redesign.css") ?>"
    >
    <script
        src="/ProjetoConectaTI/ConectaTI/public/js/home.js?v=<?= (int) filemtime(__DIR__ . "/../../public/js/home.js") ?>"
        defer
    ></script>
</head>
<body class="home-body app-shell" data-module="inicio" data-page="inicio">
    <a class="home-skip-link" href="#home-content">Pular para o conteúdo</a>
    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main id="home-content" class="app-content home-page" tabindex="-1">
        <header class="home-section-bar">
            <h1><?= $primeiroNome !== "" ? "Olá, " . htmlspecialchars($primeiroNome, ENT_QUOTES, "UTF-8") : "Para você" ?></h1>
        </header>

        <p class="home-search-feedback" role="status" aria-live="polite" data-search-empty hidden>
            Nenhum resultado encontrado nesta página.
        </p>

        <section class="home-hero-carousel" aria-label="Destaques do AdaSpace" data-home-carousel>
        <section class="home-welcome-banner home-welcome-banner--community" aria-labelledby="home-community-title" data-home-slide>
            <div class="home-welcome-banner__message">
                <h2 id="home-community-title">Sua comunidade de mulheres em tecnologia</h2>
                <p>Compartilhe projetos, tire dúvidas e encontre mulheres que também estão construindo seu caminho na tecnologia.</p>
                <a class="home-welcome-banner__action" href="../duvidas/duvidas.php">Entrar na Comunidade <span aria-hidden="true">↗</span></a>
            </div>
            <div class="home-new-art">
                <img class="home-welcome-banner__art"
                    src="/ProjetoConectaTI/ConectaTI/public/images/events/web-em-dupla.jpg"
                    alt="Duas mulheres conversam enquanto trabalham juntas em um notebook"
                    width="682" height="381" fetchpriority="high">
            </div>
        </section>
        <section class="home-welcome-banner" aria-labelledby="home-welcome-title" data-home-slide>
            <div class="home-welcome-banner__message">
                <h2 id="home-welcome-title">Seu próximo passo começa aqui.</h2>
                <p>Cursos, oportunidades e conexões com mulheres em tecnologia.</p>
                <a class="home-welcome-banner__action" href="../conteudos/conteudos.php?formato=curso">Ver cursos <span aria-hidden="true">↗</span></a>
            </div>
            <div class="home-new-art">
                <img class="home-welcome-banner__art"
                    src="/ProjetoConectaTI/ConectaTI/public/img/home/ada-lovelace-aquarela.jpg"
                    alt="Ada Lovelace em aquarela, junto a engrenagens e desenhos mecânicos"
                    width="1536" height="1024" loading="lazy">
            </div>
        </section>
        <div class="home-hero-carousel__controls" role="group" aria-label="Escolher destaque" data-home-slide-controls hidden>
            <button type="button" aria-pressed="true">Comunidade</button>
            <button type="button" aria-pressed="false">Aprendizado</button>
        </div>
        </section>
        <script src="/ProjetoConectaTI/ConectaTI/public/js/destaques-inicio.js?v=<?= (int) filemtime(__DIR__ . "/../../public/js/destaques-inicio.js") ?>" defer></script>

        <div class="home-lower">
            <div class="home-recommendations">
                <?php if ($conteudos !== []): ?>
                    <section class="recommendation-section home-data-section" aria-labelledby="home-contents-title" data-search-section>
                        <header class="section-heading">
                            <h2 id="home-contents-title">Conteúdos recomendados</h2>
                            <a class="section-link" href="../conteudos/conteudos.php?formato=conteudo">Ver conteúdos</a>
                        </header>
                        <div class="card-grid">
                            <?php foreach ($conteudos as $conteudo): ?>
                                <article class="home-content-card" data-search-item>
                                    <span class="content-label"><?= htmlspecialchars($conteudo["tipo"], ENT_QUOTES, "UTF-8") ?></span>
                                    <h3><?= htmlspecialchars($conteudo["titulo"], ENT_QUOTES, "UTF-8") ?></h3>
                                    <p><?= htmlspecialchars($conteudo["descricao"], ENT_QUOTES, "UTF-8") ?></p>
                                    <a href="../conteudos/visualizar.php?id=<?= (int) $conteudo["id_conteudo"] ?>">Ver conteúdo <span aria-hidden="true">↗</span></a>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ($cursos !== []): ?>
                    <section class="recommendation-section home-data-section" aria-labelledby="home-courses-title" data-search-section>
                        <header class="section-heading">
                            <h2 id="home-courses-title">Cursos para você</h2>
                            <a class="section-link" href="../conteudos/conteudos.php?formato=curso">Ver cursos</a>
                        </header>
                        <div class="card-grid">
                            <?php foreach ($cursos as $curso): ?>
                                <article class="home-content-card" data-search-item>
                                    <span class="content-label"><?= !empty($curso["gratuito"]) ? "Curso gratuito" : "Curso pago" ?></span>
                                    <h3><?= htmlspecialchars($curso["titulo"], ENT_QUOTES, "UTF-8") ?></h3>
                                    <p><?= htmlspecialchars($curso["descricao"], ENT_QUOTES, "UTF-8") ?></p>
                                    <ul class="home-card-details">
                                        <li><?= htmlspecialchars($curso["instituicao"], ENT_QUOTES, "UTF-8") ?></li>
                                        <li><?= htmlspecialchars($curso["modalidade"], ENT_QUOTES, "UTF-8") ?></li>
                                        <li><?= htmlspecialchars($curso["nivel"], ENT_QUOTES, "UTF-8") ?></li>
                                    </ul>
                                    <a href="../cursos/detalhes.php?id=<?= (int) $curso["id_curso"] ?>">Ver detalhes <span aria-hidden="true">↗</span></a>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

            <?php if ($oportunidades !== []): ?>
            <section
                class="recommendation-section home-data-section home-career-notes"
                aria-labelledby="home-opportunities-title"
                data-search-section
            >
                <div class="section-heading">
                    <div>
                        <h2 id="home-opportunities-title">Oportunidades para você</h2>
                    </div>
                    <a class="section-link" href="/ProjetoConectaTI/ConectaTI/views/oportunidades/oportunidades.php">
                        Ver oportunidades
                    </a>
                </div>

                    <div class="card-grid">
                        <?php foreach ($oportunidades as $oportunidade): ?>
                            <article class="home-content-card" data-search-item>
                                <span class="content-label">
                                    <?= htmlspecialchars($oportunidade["tipo"], ENT_QUOTES, "UTF-8") ?>
                                </span>
                                <h3><?= htmlspecialchars($oportunidade["titulo"], ENT_QUOTES, "UTF-8") ?></h3>
                                <p><?= htmlspecialchars($oportunidade["descricao"], ENT_QUOTES, "UTF-8") ?></p>
                                <ul class="home-card-details">
                                    <li><strong>Empresa:</strong> <?= htmlspecialchars($oportunidade["empresa"], ENT_QUOTES, "UTF-8") ?></li>
                                    <li><strong>Modalidade:</strong> <?= htmlspecialchars($oportunidade["modalidade"], ENT_QUOTES, "UTF-8") ?></li>
                                    <?php if (!empty($oportunidade["local_oportunidade"])): ?>
                                        <li><strong>Local:</strong> <?= htmlspecialchars($oportunidade["local_oportunidade"], ENT_QUOTES, "UTF-8") ?></li>
                                    <?php endif; ?>
                                    <?php if (!empty($oportunidade["data_limite"])): ?>
                                        <li><strong>Inscrições até:</strong> <?= date("d/m/Y", strtotime($oportunidade["data_limite"])) ?></li>
                                    <?php endif; ?>
                                </ul>
                                <?php if (!empty($oportunidade["link"])): ?>
                                    <a href="<?= htmlspecialchars($oportunidade["link"], ENT_QUOTES, "UTF-8") ?>" target="_blank" rel="noopener noreferrer">
                                        Ver oportunidade <span aria-hidden="true">→</span>
                                    </a>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
            </section>
            <?php endif; ?>
            </div>

            <aside class="home-context" aria-label="Perfil e agenda">
        <section class="home-profile-summary" aria-labelledby="home-profile-title">
            <div class="home-profile-summary__heading">
                <h2 id="home-profile-title">Seu perfil de interesse</h2>
                <a class="section-link" href="../perfil/perfil.php">Editar interesses</a>
            </div>
            <div class="home-profile-summary__details">
                <?php if ($preferencia): ?>
                    <p>
                        <span>Seu nível em TI</span>
                        <strong>
                            <?php
                            $nivel = $preferencia["nivel_ti"];
                            if ($nivel === "INICIANTE") {
                                echo "Estou começando agora";
                            } elseif ($nivel === "BASICO") {
                                echo "Já tenho algum conhecimento";
                            } elseif ($nivel === "ESTUDANTE") {
                                echo "Sou estudante de TI";
                            } elseif ($nivel === "PROFISSIONAL") {
                                echo "Já trabalho com TI";
                            }
                            ?>
                        </strong>
                    </p>
                    <p>
                        <span>Seu objetivo</span>
                        <strong>
                            <?php
                            $objetivo = $preferencia["objetivo"];
                            if ($objetivo === "CONHECER_TI") {
                                echo "Conhecer mais sobre TI";
                            } elseif ($objetivo === "APRENDER") {
                                echo "Aprender e estudar";
                            } elseif ($objetivo === "CONSEGUIR_EMPREGO") {
                                echo "Encontrar oportunidades de trabalho";
                            } elseif ($objetivo === "MELHORAR_CARREIRA") {
                                echo "Melhorar minha carreira";
                            } elseif ($objetivo === "NETWORKING") {
                                echo "Conhecer pessoas da área";
                            }
                            ?>
                        </strong>
                    </p>
                <?php endif; ?>
                <div class="home-profile-summary__interests">
                    <span>Áreas que interessam você</span>
                    <?php if (empty($areas)): ?>
                        <p>Você ainda não selecionou nenhuma área.</p>
                    <?php else: ?>
                        <ul class="interest-list">
                            <?php foreach ($areas as $area): ?>
                                <li><?= htmlspecialchars($area, ENT_QUOTES, "UTF-8") ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            <nav class="home-context__questions" aria-label="Perguntas e respostas">
                <a href="../duvidas/cadastrar.php">Fazer uma pergunta</a>
                <a href="../duvidas/duvidas.php?tipo=duvidas">Minhas dúvidas</a>
            </nav>
        </section>
        <?php if ($eventos !== []): ?>
        <section
            class="home-events-section"
            aria-labelledby="home-events-title"
            data-search-section
        >
            <div class="section-heading">
                <div>
                    <span class="section-eyebrow">Encontros e experiências</span>
                    <h2 id="home-events-title">Eventos</h2>
                </div>
                <div class="home-events-controls">
                    <a
                        class="section-link"
                        href="/ProjetoConectaTI/ConectaTI/views/eventos/eventos.php"
                    >Ver agenda</a>
                </div>
            </div>

                <div class="home-event-track" data-events-track>
                    <?php foreach ($eventos as $indiceEvento => $evento): ?>
                        <?php
                        $imagemEvento = $imagensEventos[
                            $indiceEvento % count($imagensEventos)
                        ];
                        $timestampEvento = strtotime($evento["data_inicio"]);
                        $dataEvento = $timestampEvento !== false
                            ? date("d/m/Y", $timestampEvento)
                            : "Data a confirmar";
                        $horaEvento = $timestampEvento !== false
                            ? date("H:i", $timestampEvento)
                            : "";
                        $urlEvento = !empty($evento["link"])
                            ? $evento["link"]
                            : "/ProjetoConectaTI/ConectaTI/views/eventos/eventos.php#evento-"
                                . (int) $evento["id_evento"];
                        $eventoExterno = !empty($evento["link"]);
                        ?>
                        <article
                            class="home-event-card"
                            data-search-item
                        >
                            <div class="home-event-card__image" aria-hidden="true">
                                <img
                                    src="<?= htmlspecialchars($imagemEvento, ENT_QUOTES, "UTF-8") ?>"
                                    alt=""
                                    loading="lazy"
                                >
                            </div>
                            <div class="home-event-card__body">
                                <span class="home-event-card__category">
                                    <?= htmlspecialchars($evento["modalidade"] ?? "Evento", ENT_QUOTES, "UTF-8") ?>
                                </span>
                                <h3>
                                    <a
                                        href="<?= htmlspecialchars($urlEvento, ENT_QUOTES, "UTF-8") ?>"
                                        <?= $eventoExterno ? 'target="_blank" rel="noopener noreferrer"' : "" ?>
                                    >
                                        <?= htmlspecialchars($evento["titulo"], ENT_QUOTES, "UTF-8") ?>
                                    </a>
                                </h3>
                                <p class="home-event-card__date">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="4" y="5.5" width="16" height="15" rx="2"></rect>
                                        <path d="M8 3.5v4M16 3.5v4M4 10h16"></path>
                                    </svg>
                                    <time<?= $timestampEvento !== false ? ' datetime="' . date("c", $timestampEvento) . '"' : "" ?>>
                                        <?= htmlspecialchars($dataEvento, ENT_QUOTES, "UTF-8") ?>
                                        <?= $horaEvento !== "" ? " às " . htmlspecialchars($horaEvento, ENT_QUOTES, "UTF-8") : "" ?>
                                    </time>
                                </p>
                                <p class="home-event-card__description">
                                    <?= htmlspecialchars($evento["descricao"], ENT_QUOTES, "UTF-8") ?>
                                </p>
                                <p class="home-event-card__meta">
                                    <span><?= (int) $evento["gratuito"] === 1 ? "Evento gratuito" : "Evento pago" ?></span>
                                    <span><?= htmlspecialchars($evento["organizador"], ENT_QUOTES, "UTF-8") ?></span>
                                    <?php if (!empty($evento["local_evento"])): ?>
                                        <span><?= htmlspecialchars($evento["local_evento"], ENT_QUOTES, "UTF-8") ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($evento["data_fim"])): ?>
                                        <span>Até <?= date("d/m/Y H:i", strtotime($evento["data_fim"])) ?></span>
                                    <?php endif; ?>
                                </p>
                                <a
                                    class="home-event-card__link"
                                    href="<?= htmlspecialchars($urlEvento, ENT_QUOTES, "UTF-8") ?>"
                                    <?= $eventoExterno ? 'target="_blank" rel="noopener noreferrer"' : "" ?>
                                >
                                    Ver evento
                                    <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
        </section>
        <?php else: ?>
            <section class="home-events-section" aria-labelledby="home-events-title">
                <div class="section-heading">
                    <h2 id="home-events-title">Eventos</h2>
                </div>
                <p>Nenhum encontro nas suas áreas por enquanto.</p>
                <a class="section-link" href="../eventos/eventos.php">Ver agenda</a>
            </section>
        <?php endif; ?>

            </aside>
        </div>
    </main>
</body>
</html>
