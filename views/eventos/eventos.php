<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

require_once __DIR__ . "/../../controllers/EventoController.php";
require_once __DIR__ . "/../../controllers/FavoritoController.php";

$id_usuario = $_SESSION["id_usuario"];
$nome = $_SESSION["nome"] ?? "integrante";

$eventoController = new EventoController();
$favoritoController = new FavoritoController();
$eventos = $eventoController->listarEventosPorUsuario($id_usuario);

require_once __DIR__ . "/../../config/csrf.php";
$csrfTokenFormulario = validarFormularioCsrf("favoritos");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_evento = filter_input(INPUT_POST, "id_evento", FILTER_VALIDATE_INT);

    if ($id_evento && in_array($id_evento, array_map("intval", array_column($eventos, "id_evento")), true)) {
        if (($_POST["acao"] ?? "") === "remover") {
            $favoritoController->removerEvento($id_usuario, $id_evento);
        } else {
            $favoritoController->adicionarEvento($id_usuario, $id_evento);
        }
    }

    header("Location: /ProjetoConectaTI/ConectaTI/views/eventos/eventos.php");
    exit;
}

$escapar = static function ($valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
};

$categorizar = static function (array $evento): string {
    $texto = mb_strtolower(
        (string) ($evento["titulo"] ?? "") . " "
        . (string) ($evento["descricao"] ?? "")
    );

    $categorias = [
        "Design e acessibilidade" => ["design", "acessib", "inclusiv", "ux ", "interface"],
        "Dados e IA" => ["intelig", "artificial", "machine learning", "dados"],
        "Desenvolvimento web" => ["web", "frontend", "front-end", "backend", "back-end"],
        "Carreira e comunidade" => ["carreira", "liderança", "currículo", "networking", "conexão", "comunidade"],
        "Programação" => ["program", "código", "codigo", "software", "dev ", "robót", "segur", "ciber"],
    ];

    foreach ($categorias as $categoria => $termos) {
        foreach ($termos as $termo) {
            if (strpos($texto, $termo) !== false) {
                return $categoria;
            }
        }
    }

    return "Carreira e comunidade";
};

$formatarData = static function ($data): array {
    $timestamp = strtotime((string) $data);
    if ($timestamp === false) {
        return ["dia" => "--", "mes" => "A definir", "hora" => "A confirmar", "iso" => ""];
    }

    $meses = [
        1 => "jan", 2 => "fev", 3 => "mar", 4 => "abr",
        5 => "mai", 6 => "jun", 7 => "jul", 8 => "ago",
        9 => "set", 10 => "out", 11 => "nov", 12 => "dez",
    ];

    return [
        "dia" => date("d", $timestamp),
        "mes" => $meses[(int) date("n", $timestamp)],
        "hora" => date("H:i", $timestamp),
        "iso" => date("c", $timestamp),
    ];
};

$urlValida = static function ($url): string {
    $url = trim((string) $url);
    $esquema = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($esquema, ["http", "https"], true) ? $url : "";
};

$imagensEventosDemonstracao = [
    "feedback-workshop.webp",
    "hackathon-ia.webp",
    "lideranca-tecnica.webp",
    "mentoria-dados.webp",
];

$obterImagemCapa = static function (array $evento, int $indice) use ($imagensEventosDemonstracao): string {
    foreach (["imagem_capa", "imagem"] as $campo) {
        if (array_key_exists($campo, $evento)) {
            $arquivo = trim((string) $evento[$campo]);
            $caminho = __DIR__ . "/../../public/images/events/" . $arquivo;
            if (
                $arquivo === ""
                || !preg_match('/\A[a-z0-9][a-z0-9_-]*\.webp\z/i', $arquivo)
                || !is_file($caminho)
            ) {
                return "";
            }

            return "/ProjetoConectaTI/ConectaTI/public/images/events/" . $arquivo;
        }
    }

    $arquivo = $imagensEventosDemonstracao[$indice % count($imagensEventosDemonstracao)];
    return "/ProjetoConectaTI/ConectaTI/public/images/events/" . $arquivo;
};

$categorias = ["Dados e IA", "Design e acessibilidade", "Desenvolvimento web", "Carreira e comunidade", "Programação"];
$favoritosEvento = array_map("intval", array_column($favoritoController->listarEventos($id_usuario), "id_evento"));
$eventos = array_merge($eventos, require __DIR__ . "/../../config/eventos-curadoria.php");
$hoje = new DateTimeImmutable("today", new DateTimeZone("America/Sao_Paulo"));
$exibirData = static function (string $data): string {
    return (new DateTimeImmutable($data))->format("d/m/Y");
};

$eventosPreparados = [];
foreach ($eventos as $indice => $evento) {
    $evento["categoria_visual"] = $evento["categoria"] ?? $categorizar($evento);
    $evento["data_formatada"] = $formatarData($evento["data_inicio"] ?? "");
    $evento["link_seguro"] = $urlValida($evento["link"] ?? "");
    $modalidade = trim((string) ($evento["modalidade"] ?? ""));
    $evento["modalidade_exibicao"] = [
        "ONLINE" => "Online", "PRESENCIAL" => "Presencial", "HIBRIDO" => "Híbrido",
    ][$modalidade] ?? $modalidade;
    $evento["gratuito_exibicao"] = (int) ($evento["gratuito"] ?? 0) === 1
        ? "Gratuito"
        : "Pago";
    $evento["curado"] = (int) $evento["id_evento"] < 0;
    $evento["realizado"] = $evento["curado"] && new DateTimeImmutable($evento["data_fim"] ?? $evento["data_inicio"], $hoje->getTimezone()) < $hoje;
    $evento["imagem_capa_visual"] = $obterImagemCapa($evento, $indice);
    $eventosPreparados[] = $evento;
}

$modalidadesDisponiveis = array_values(array_unique(array_filter(array_map(
    static function (array $evento): string {
        return $evento["modalidade_exibicao"];
    },
    $eventosPreparados
))));

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eventos - AdaSpace</title>
    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/style.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/style.css") ?>"
    >
    <link
        rel="stylesheet"
        href="/ProjetoConectaTI/ConectaTI/public/css/eventos.css?v=<?= (int) filemtime(__DIR__ . "/../../public/css/eventos.css") ?>"
    >
    <script
        src="/ProjetoConectaTI/ConectaTI/public/js/eventos.js?v=<?= (int) filemtime(__DIR__ . "/../../public/js/eventos.js") ?>"
        defer
    ></script>
</head>
<body class="app-shell events-page" data-module="eventos" data-page="eventos">
    <?php require_once __DIR__ . "/../menu/menu.php"; ?>

    <main class="app-content events-content" id="adaspace-content" tabindex="-1">
        <header class="event-gallery-header">
            <h1>
                <img class="event-heading-moth" src="../../public/images/events/mariposa-marrom.png" alt="" width="479" height="292">
                <img class="event-heading-title" src="../../public/images/events/titulo-playlist.png" width="1344" height="251" alt="Eventos em tecnologia">
            </h1>
            <form class="event-gallery-filters" role="search" data-event-filters>
                <input type="search" placeholder="Buscar eventos" aria-label="Buscar eventos" data-event-search>
                <select aria-label="Data" data-event-period>
                    <option value="">Qualquer data</option>
                    <option value="30">Próximos 30 dias</option>
                    <option value="month">Este mês</option>
                </select>
                <select aria-label="Formato" data-event-modality>
                    <option value="">Qualquer formato</option>
                    <?php foreach ($modalidadesDisponiveis as $modalidade): ?>
                        <option value="<?= $escapar($modalidade) ?>"><?= $escapar($modalidade) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </header>
        <nav class="event-gallery-tabs" aria-label="Categorias de eventos">
            <?php foreach (["", ...$categorias] as $categoria): ?>
                <button type="button" aria-controls="eventos-resultados" data-event-category="<?= $escapar($categoria) ?>" aria-pressed="<?= $categoria === "" ? "true" : "false" ?>"><?= $escapar($categoria ?: "Todos os eventos") ?></button>
            <?php endforeach; ?>
        </nav>
        <?php $intervaloEntrada = min(60, 650 / max(1, count($eventosPreparados) - 1)); ?>
        <section class="event-gallery" id="eventos-resultados" aria-label="Eventos encontrados" data-event-intro>
            <?php foreach ($eventosPreparados as $indice => $evento): ?>
                <?php
                $id = (int) $evento["id_evento"];
                $curado = $evento["curado"];
                $salvo = in_array($id, $favoritosEvento, true);
                $data = $evento["data_formatada"];
                $dataCurta = (int) $data["dia"] . " de " . $data["mes"] . ($curado ? "" : ", " . $data["hora"]);
                $dataCompleta = $curado ? $exibirData($evento["data_inicio"]) . (isset($evento["data_fim"]) ? " a " . $exibirData($evento["data_fim"]) : "") : ($data["iso"] !== "" ? $exibirData($evento["data_inicio"]) : "");
                $busca = implode(" ", [$evento["titulo"], $evento["descricao"] ?? "", $evento["categoria_visual"], $evento["local_evento"] ?? ""]);
                ?>
                <article class="event-gallery-card" id="evento-<?= $id ?>" data-event-item
                    style="--event-intro-delay: <?= (int) round($indice * $intervaloEntrada) ?>ms"
                    data-search="<?= $escapar($busca) ?>" data-category="<?= $escapar($evento["categoria_visual"]) ?>"
                    data-modality="<?= $escapar($evento["modalidade_exibicao"]) ?>" data-date="<?= $escapar(substr($data["iso"], 0, 10)) ?>" data-end-date="<?= $escapar(substr($evento["data_fim"] ?? "", 0, 10)) ?>">
                    <div class="event-gallery-image">
                        <?php if ($evento["imagem_capa_visual"] !== ""): ?>
                            <img src="<?= $escapar($evento["imagem_capa_visual"]) ?>" alt="" width="391" height="220" <?= $indice >= 8 ? 'loading="lazy"' : "" ?>>
                        <?php endif; ?>
                        <?php if (!empty($evento["foto_oficial"])): ?>
                            <img class="event-gallery-photo" data-event-photo src="<?= $escapar($evento["foto_oficial"]) ?>" alt="" width="391" height="220" referrerpolicy="no-referrer">
                        <?php endif; ?>
                        <?php if ($curado): ?><span class="event-gallery-badge"><?= $evento["realizado"] ? "Realizado" : "Programado" ?></span><?php endif; ?>
                        <form method="<?= $curado ? "get" : "post" ?>" class="event-gallery-save">
                            <?php if (!$curado): ?>
                                <input type="hidden" name="csrf_token" value="<?= $escapar($csrfTokenFormulario) ?>">
                                <input type="hidden" name="id_evento" value="<?= $id ?>">
                                <input type="hidden" name="acao" value="<?= $salvo ? "remover" : "adicionar" ?>">
                            <?php endif; ?>
                            <button type="<?= $curado ? "button" : "submit" ?>" aria-label="Favoritar <?= $escapar($evento["titulo"]) ?>" aria-pressed="<?= $salvo ? "true" : "false" ?>"<?= $curado ? ' data-curated-save="' . $id . '"' : "" ?>>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4h12v16l-6-4-6 4z"/></svg>
                            </button>
                        </form>
                    </div>
                    <?php if ($data["iso"] !== ""): ?><time datetime="<?= $escapar($data["iso"]) ?>"><?= $escapar($dataCurta) ?></time><?php endif; ?>
                    <h2><button type="button" data-event-details
                        data-event-id="<?= $id ?>"
                        data-title="<?= $escapar($evento["titulo"]) ?>"
                        data-description="<?= $escapar($evento["descricao"] ?? "") ?>"
                        data-category="<?= $escapar($evento["categoria_visual"]) ?>"
                        data-date="<?= $escapar($dataCompleta) ?>"
                        data-time="<?= $escapar($evento["horario"] ?? $data["hora"]) ?>"
                        data-location="<?= $escapar($evento["local_evento"] ?? "") ?>"
                        data-modality="<?= $escapar($evento["modalidade_exibicao"]) ?>"
                        data-organizer="<?= $escapar($evento["organizador"] ?? "") ?>"
                        data-link="<?= $escapar($evento["link_seguro"]) ?>"
                        data-free-status="<?= $escapar($evento["entrada"] ?? $evento["gratuito_exibicao"]) ?>"
                        data-situation="<?= $curado ? ($evento["realizado"] ? "Realizado" : "Programado") : "" ?>"
                        data-curated="<?= $curado ? "true" : "false" ?>"
                        data-photo-credit="<?= $escapar($evento["credito_foto"] ?? "") ?>"
                        data-photo-source="<?= $escapar($evento["fonte_foto"] ?? "") ?>"
                    ><?= $escapar($evento["titulo"]) ?></button></h2>
                    <p><?= $escapar($evento["categoria_visual"]) ?><?= $evento["modalidade_exibicao"] !== "" ? " · " . $escapar($evento["modalidade_exibicao"]) : "" ?></p>
                </article>
            <?php endforeach; ?>
        </section>
        <p class="event-gallery-empty" data-no-results hidden role="status">Nenhum evento corresponde aos filtros.</p>
    </main>

    <dialog class="events-dialog" data-event-dialog aria-labelledby="events-dialog-title">
        <form method="dialog" class="events-dialog__close-form">
            <button type="submit" class="events-dialog__close" aria-label="Fechar detalhes">×</button>
        </form>
        <p class="events-eyebrow" data-dialog-category></p>
        <h2 id="events-dialog-title" data-dialog-title></h2>
        <h3 class="events-dialog__objective">Objetivo</h3>
        <p class="events-dialog__description" data-dialog-description></p>
        <p class="events-dialog__photo-note" data-dialog-photo-note hidden></p>
        <a class="events-dialog__photo-note" data-dialog-photo-source target="_blank" rel="noopener noreferrer" hidden></a>
        <dl class="events-dialog__details">
            <div data-dialog-situation-row hidden><dt>Situação</dt><dd data-dialog-situation></dd></div>
            <div><dt>Data</dt><dd data-dialog-date></dd></div>
            <div><dt>Horário</dt><dd data-dialog-time></dd></div>
            <div><dt>Modalidade</dt><dd data-dialog-modality></dd></div>
            <div><dt>Local</dt><dd data-dialog-location></dd></div>
            <div><dt>Organização</dt><dd data-dialog-organizer></dd></div>
            <div><dt>Entrada</dt><dd data-dialog-free-status></dd></div>
        </dl>
        <div class="events-dialog__actions">
            <a class="events-button" data-dialog-link target="_blank" rel="noopener noreferrer" hidden>Consultar fonte oficial ↗</a>
            <form method="POST" class="events-save-form">
                <input type="hidden" name="csrf_token" value="<?= $csrfTokenFormulario ?>">
                <input type="hidden" name="id_evento" value="" data-dialog-event-id>
                <button class="events-button events-button--secondary" type="submit">Salvar nos favoritos</button>
            </form>
        </div>
    </dialog>
</body>
</html>
