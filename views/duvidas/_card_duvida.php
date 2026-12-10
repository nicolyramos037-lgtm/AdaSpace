<?php
if (!isset($duvida, $escapar)) {
    header("Location: duvidas.php");
    exit;
}

$totalRespostas = count($duvida["respostas"] ?? []);
$idDuvida = (int) $duvida["id_duvida"];
$alvoDuvida = "duvida-" . $idDuvida;
$podeEditarDuvida = (int) $duvida["id_usuario"] === $id_usuario && $perfil !== null;
$dataCriacao = strtotime($duvida["data_criacao"]);
$status = match ($duvida["status"]) {
    "ENCERRADA" => "Encerrada",
    "RESPONDIDA" => "Respondida",
    default => $totalRespostas > 0 ? "Em discussão" : "Sem resposta"
};
?>
<article class="question-card community-question" id="<?= $alvoDuvida ?>">
    <header class="question-feed-meta">
        <?= renderIdentificacaoDuvida([
            "id_usuario" => $duvida["id_usuario"],
            "nome" => $duvida["nome_autora"],
            "tipo" => $duvida["tipo_autora"],
            "status_usuario" => $duvida["status_autora"],
            "foto_perfil" => $duvida["foto_autora"],
            "id_profissional" => $duvida["id_profissional_autora"],
            "status_profissional" => $duvida["status_profissional_autora"]
        ], "Dúvida") ?>
        <div class="community-post-meta">
            <span class="status-badge<?= $totalRespostas > 0 ? " question-status-answered" : "" ?>"><?= $status ?></span>
            <?php if ($podeEditarDuvida): ?>
                <a class="community-edit-link" href="<?= $escapar($linkEditar($alvoDuvida)) ?>" aria-label="Editar dúvida: <?= $escapar($duvida["titulo"]) ?>">
                    <?= $iconeComunidade("editar") ?>
                </a>
            <?php endif; ?>
        </div>
    </header>
    <?php if ($podeEditarDuvida && $edicaoSolicitada === $alvoDuvida): ?>
        <?php $edicaoPost = [$alvoDuvida, $idDuvida, $duvida["titulo"], $duvida["pergunta"], true]; ?>
        <?php require __DIR__ . "/_editor_postagem.php"; ?>
    <?php endif; ?>
    <h3><?= $escapar($duvida["titulo"]) ?></h3>
    <div class="question-feed-details">
        <span class="question-feed-topic"><?= $escapar($duvida["area"]) ?></span>
        <?php if ($dataCriacao !== false): ?>
            <time datetime="<?= date("c", $dataCriacao) ?>"><?= date("d/m/Y", $dataCriacao) ?></time>
        <?php endif; ?>
    </div>
    <p class="question-feed-excerpt"><?= nl2br($escapar($duvida["pergunta"])) ?></p>
    <?php if ($totalRespostas > 0): ?>
        <details class="community-respondents">
            <summary>Quem respondeu</summary>
            <div class="question-response-authors">
                <?php foreach ($duvida["respostas"] as $resposta): ?>
                    <?= renderIdentificacaoDuvida($resposta, "") ?>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endif; ?>
    <footer class="question-feed-actions">
        <span><?= $totalRespostas ?> <?= $totalRespostas === 1 ? "resposta" : "respostas" ?></span>
        <a href="visualizar.php?id=<?= (int) $duvida["id_duvida"] ?>">Abrir conversa <span aria-hidden="true">↗</span></a>
    </footer>
</article>
