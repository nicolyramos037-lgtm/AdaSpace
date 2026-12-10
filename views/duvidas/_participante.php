<?php

function escaparIdentificacaoDuvida($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function iniciaisIdentificacaoDuvida($nome)
{
    $iniciais = "";
    $partes = preg_split('/\s+/', trim((string) $nome));

    foreach (array_slice($partes, 0, 2) as $parte) {
        if ($parte !== "") {
            $iniciais .= mb_strtoupper(
                mb_substr($parte, 0, 1, "UTF-8"),
                "UTF-8"
            );
        }
    }

    return $iniciais;
}

function urlPerfilIdentificacaoDuvida(array $participante)
{
    $idUsuario = filter_var(
        $participante["id_usuario"] ?? null,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if (
        $idUsuario === false ||
        ($participante["status_usuario"] ?? "") !== "ATIVO"
    ) {
        return "";
    }

    $idProfissional = filter_var(
        $participante["id_profissional"] ?? null,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if (
        ($participante["tipo"] ?? "") === "PROFISSIONAL" &&
        $idProfissional !== false &&
        ($participante["status_profissional"] ?? "") === "ATIVO"
    ) {
        return "/ProjetoConectaTI/ConectaTI/views/profissionais/perfil.php?id="
            . $idProfissional;
    }

    return "/ProjetoConectaTI/ConectaTI/views/perfil/publico.php?id="
        . $idUsuario;
}

function renderIdentificacaoDuvida(
    array $participante,
    $rotulo,
    $selo = ""
)
{
    $nome = trim((string) ($participante["nome"] ?? ""));
    if ($nome === "") {
        $nome = "Participante";
    }

    $url = urlPerfilIdentificacaoDuvida($participante);
    $foto = (string) ($participante["foto_perfil"] ?? "");

    if (
        !preg_match(
            '#\A/ProjetoConectaTI/ConectaTI/public/uploads/perfil/[a-f0-9]{40}\.(?:jpg|png|webp)\z#',
            $foto
        ) ||
        !is_file(
            __DIR__
            . "/../../public/uploads/perfil/"
            . basename($foto)
        )
    ) {
        $foto = "";
    }

    $nomeSeguro = escaparIdentificacaoDuvida($nome);
    $rotuloSeguro = escaparIdentificacaoDuvida($rotulo);
    $urlSeguro = escaparIdentificacaoDuvida($url);

    ob_start();
    ?>
    <div class="participant-identification">
        <?php if ($url !== ""): ?>
            <a
                class="participant-avatar"
                href="<?= $urlSeguro ?>"
                aria-label="Ver perfil público de <?= $nomeSeguro ?>"
            >
        <?php else: ?>
            <span
                class="participant-avatar"
                aria-label="Participante sem perfil público disponível"
            >
        <?php endif; ?>
            <?php if ($foto !== ""): ?>
                <img
                    src="<?= escaparIdentificacaoDuvida($foto) ?>"
                    alt="Foto de perfil de <?= $nomeSeguro ?>"
                    width="46"
                    height="46"
                >
            <?php else: ?>
                <span aria-hidden="true">
                    <?= escaparIdentificacaoDuvida(
                        iniciaisIdentificacaoDuvida($nome)
                    ) ?>
                </span>
            <?php endif; ?>
        <?php if ($url !== ""): ?>
            </a>
        <?php else: ?>
            </span>
        <?php endif; ?>

        <div class="participant-identification__details">
            <span class="participant-identification__label">
                <?= $rotuloSeguro ?>
            </span>
            <?php if ($url !== ""): ?>
                <a
                    class="participant-identification__name"
                    href="<?= $urlSeguro ?>"
                >
                    <?= $nomeSeguro ?>
                </a>
            <?php else: ?>
                <span class="participant-identification__name">
                    <?= $nomeSeguro ?>
                </span>
            <?php endif; ?>
            <?php if ($selo !== ""): ?>
                <span class="answer-mentor-badge">
                    <?= escaparIdentificacaoDuvida($selo) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
