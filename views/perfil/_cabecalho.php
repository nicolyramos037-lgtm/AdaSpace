<?php
if (!isset($editavel, $perfilDados, $escapar)) {
    http_response_code(404);
    return;
}
?>
        <section class="profile-hero" aria-labelledby="profile-name">
            <?php if ($capaPerfil !== ""): ?>
                <div class="profile-cover">
                    <img class="profile-cover__image" src="<?= $escapar($capaPerfil) ?>" alt="">
                </div>
            <?php endif; ?>

            <div class="profile-identity">
                <div class="profile-avatar" aria-label="Foto de perfil">
                    <?php if ($fotoPerfil !== ""): ?>
                        <img
                            src="<?= $escapar($fotoPerfil) ?>"
                            alt="Foto de <?= $escapar($perfilDados["nome"]) ?>"
                        >
                    <?php else: ?>
                        <span aria-hidden="true">
                            <?= $escapar($iniciaisPerfil) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="profile-identity__copy">
                    <h1 id="profile-name"><?= $escapar($perfilDados["nome"]) ?></h1>
                    <?php if ($perfilDados["titulo_profissional"] !== ""): ?>
                        <p class="profile-headline"><?= $escapar($perfilDados["titulo_profissional"]) ?></p>
                    <?php endif; ?>
                    <?php if ($perfilDados["descricao_curta"] !== ""): ?>
                        <p class="profile-community__tagline"><?= $escapar($perfilDados["descricao_curta"]) ?></p>
                    <?php endif; ?>
                    <?php if (!$editavel): ?>
                        <p class="profile-account-type"><?= $escapar($perfilDados["tipo"]) ?></p>
                    <?php endif; ?>
                    <?php if ($perfilDados["localizacao"] !== "" ||
                        ($formacaoBreve && trim($perfilDados["formacao"]) !== "") ||
                        $ehMentora || !empty($perfilDados["data_cadastro"])): ?>
                    <ul class="profile-community__meta">
                        <?php if ($perfilDados["localizacao"] !== ""): ?>
                            <li><?= $escapar($perfilDados["localizacao"]) ?></li>
                        <?php endif; ?>
                        <?php if ($formacaoBreve && trim($perfilDados["formacao"]) !== ""): ?>
                            <li><?= $escapar($perfilDados["formacao"]) ?></li>
                        <?php endif; ?>
                        <?php if ($ehMentora): ?>
                            <li>Mentora</li>
                        <?php endif; ?>
                        <?php if (!empty($perfilDados["data_cadastro"])): ?>
                            <li>Desde <?= $escapar(substr($perfilDados["data_cadastro"], 0, 4)) ?></li>
                        <?php endif; ?>
                    </ul>
                    <?php endif; ?>
                    <?php
                    $socialAlvo = (int) $perfilDados["id_usuario"];
                    require __DIR__ . "/_conexao.php";
                    ?>
                </div>
                <?php if ($editavel): ?>
                    <button class="profile-button profile-button--primary" type="button" data-open-profile-editor aria-haspopup="dialog">
                        Editar perfil
                    </button>
                <?php endif; ?>
            </div>
        </section>
