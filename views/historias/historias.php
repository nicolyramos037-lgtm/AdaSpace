<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["id_usuario"])) {
    header("Location: /ProjetoConectaTI/ConectaTI/views/login/login.php");
    exit;
}

$stories = require __DIR__ . "/../../config/historias.php";
$public = "/ProjetoConectaTI/ConectaTI/public";
$assetVersion = static fn (string $file): int => (int) filemtime(__DIR__ . "/../../public/" . $file);
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, "UTF-8");

?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Histórias inspiradoras | AdaSpace</title>
    <link rel="stylesheet" href="<?= $public ?>/css/style.css?v=<?= $assetVersion('css/style.css') ?>">
    <link rel="stylesheet" href="<?= $public ?>/css/historias.css?v=<?= $assetVersion('css/historias.css') ?>">
    <link rel="stylesheet" href="<?= $public ?>/css/cartoes-viraveis.css?v=<?= $assetVersion('css/cartoes-viraveis.css') ?>">
    <script src="<?= $public ?>/js/cartoes-viraveis.js?v=<?= $assetVersion('js/cartoes-viraveis.js') ?>" defer></script>
    <script src="<?= $public ?>/js/historias.js?v=<?= $assetVersion('js/historias.js') ?>" defer></script>
</head>
<body data-module="historias" data-page="historias">
    <?php require __DIR__ . "/../menu/menu.php"; ?>
    <main class="page-container historias-page" id="adaspace-content" tabindex="-1">
        <div class="stories-sheet">
            <header class="stories-intro">
                <div class="stories-stickers" aria-hidden="true">
                    <span class="sticker-pixels sticker-pixels--left"><i></i><i></i><i></i><i></i><i></i></span>
                    <img class="story-sticker sticker-cursor" src="<?= $public ?>/img/historias/adesivo-cursor.png" alt="">
                    <span class="sticker-pixels sticker-pixels--right"><i></i><i></i><i></i><i></i><i></i></span>
                    <img class="story-sticker sticker-computer" src="<?= $public ?>/img/historias/adesivo-computador.png" alt="">
                </div>
                <div class="stories-code">
                    <span class="stories-code-line" aria-hidden="true"><span class="code-function">console</span><span class="code-operator">.</span><span class="code-method">log</span><span class="code-operator">(</span></span>
                    <h1 id="stories-title" aria-label="Mulheres Inspiradoras">
                        <span class="code-operator" aria-hidden="true">"</span><span data-type-title aria-hidden="true">Mulheres Inspiradoras</span><span class="code-operator" aria-hidden="true">"</span>
                    </h1>
                    <span class="stories-code-line code-operator" aria-hidden="true">);</span>
                </div>
                <p>O futuro também se escreve com o seu código.</p>
            </header>

            <section class="stories-collection" aria-labelledby="stories-title">
                <div class="stories-filters" role="group" aria-label="Filtrar histórias por área" hidden>
                    <button type="button" data-story-filter="todas" aria-pressed="true">Todas</button>
                    <button type="button" data-story-filter="computacao" aria-pressed="false">Computação</button>
                    <button type="button" data-story-filter="ciencia" aria-pressed="false">Ciência</button>
                    <button type="button" data-story-filter="engenharia" aria-pressed="false">Engenharia e invenção</button>
                </div>
                <p class="stories-status" role="status"></p>
                <div class="stories-grid">
                    <?php foreach ($stories as [$id, $category, $name, $country, $area, $image, $alt, $first, $second, $source, $url]): ?>
                        <article class="story-card story-card--<?= $id ?>" data-story-category="<?= $category ?>" aria-labelledby="story-<?= $id ?>-name">
                            <div class="story-turn">
                                <div class="story-face story-front">
                                    <button class="story-image" type="button" data-story-open disabled
                                        aria-expanded="false" aria-controls="story-<?= $id ?>-bio"
                                        aria-label="Conhecer a história de <?= $escape($name) ?>">
                                        <img src="<?= $public ?>/img/<?= $escape($image) ?>" alt="<?= $escape($alt) ?>" loading="lazy">
                                    </button>
                                    <h3 id="story-<?= $id ?>-name"><?= $escape($name) ?></h3>
                                    <p class="story-field"><?= $escape($area) ?> · <?= $escape($country) ?></p>
                                </div>
                                <div class="story-face story-back" id="story-<?= $id ?>-bio">
                                    <p class="story-field"><?= $escape($area) ?></p>
                                    <h3 tabindex="-1"><?= $escape($name) ?></h3>
                                    <p><?= $escape($first) ?></p>
                                    <p><?= $escape($second) ?></p>
                                    <a class="story-source" href="<?= $escape($url) ?>"><?= $escape($source) ?> <span aria-hidden="true">↗</span></a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <footer class="stories-credits">
                <details>
                    <summary>Créditos das imagens</summary>
                    <ul>
                        <li>Enedina Alves Marques · <a href="https://commons.wikimedia.org/wiki/File:Enedina.png">Xandi, CC0</a>.</li>
                        <li>Jaqueline Goes de Jesus · <a href="https://commons.wikimedia.org/wiki/File:Jaqueline_Goes_-_Pr%C3%AAmio_Mulheres_na_Ci%C3%AAncia.jpg">Raisa Mesquita / Câmara dos Deputados</a>, <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>. Imagem recortada e com ajuste de cor.</li>
                        <li>Katherine Johnson · <a href="https://commons.wikimedia.org/wiki/File:Katherine_Johnson_1983.jpg">NASA, domínio público</a>. Imagem recortada e com ajuste de cor.</li>
                        <li>Nina da Hora · <a href="https://commons.wikimedia.org/wiki/File:Nina_da_Hora.png">Sara Carvalho Gonçalves</a>, <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>. Retrato ilustrado com ajuste de cor, sob a mesma licença.</li>
                        <li>Margaret Hamilton · <a href="https://commons.wikimedia.org/wiki/File:Margaret_Hamilton_-_restoration.jpg">Draper Laboratory, restauração de Adam Cuerden</a>. Imagem recortada e com ajuste de cor.</li>
                        <li>Hedy Lamarr · <a href="https://commons.wikimedia.org/wiki/File:Hedy_lamarr_-_1940.jpg">MGM / Clarence Bull, domínio público</a>. Imagem recortada e com ajuste de cor.</li>
                        <li>Bertha Lutz · <a href="https://commons.wikimedia.org/wiki/File:Bertha_Lutz_em_1925.png">fotografia de autoria desconhecida, restauração de Adam Cuerden</a>.</li>
                        <li>Nise da Silveira · <a href="https://commons.wikimedia.org/wiki/File:Nise_da_Silveira_(cropped).jpg">fotografia de autoria desconhecida, domínio público no Brasil</a>.</li>
                        <li>Aquarelas e ilustrações de computação · acervo visual do AdaSpace.</li>
                    </ul>
                </details>
            </footer>
        </div>
    </main>
</body>
</html>
