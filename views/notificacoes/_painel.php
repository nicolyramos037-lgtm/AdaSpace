<?php
if (!isset($painel, $notificacoes, $csrfTokenNotificacoes) || !$painel) {
    http_response_code(404);
    return;
}

$escaparNotificacao = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
$acaoNotificacoes = "/ProjetoConectaTI/ConectaTI/views/notificacoes/notificacoes.php";
?>
<div data-panel-content="notifications" data-notifications-count="<?= (int) $totalNaoLidas ?>">
    <?php if ($mensagemDestino !== ""): ?>
        <p role="alert"><?= $escaparNotificacao($mensagemDestino) ?></p>
    <?php endif; ?>
    <?php if ($notificacoes === []): ?>
        <p>Você ainda não tem notificações.</p>
    <?php else: ?>
        <?php if ((int) $totalNaoLidas > 0): ?>
            <form method="post" action="<?= $acaoNotificacoes ?>" class="notifications-panel__toolbar">
                <input type="hidden" name="csrf_token" value="<?= $escaparNotificacao($csrfTokenNotificacoes) ?>">
                <button type="submit" name="acao" value="ler_todas">Marcar todas como lidas</button>
            </form>
        <?php endif; ?>
        <ul class="notifications-panel__list">
            <?php foreach ($notificacoes as $notificacao): ?>
                <?php
                $naoLida = (int) $notificacao["lida"] === 0;
                $temDestino = $notificacao["tipo"] === "DUVIDA" && (int) ($notificacao["id_duvida_destino"] ?? 0) > 0;
                ?>
                <li class="notifications-panel__item" data-unread="<?= $naoLida ? "true" : "false" ?>">
                    <?php if ($temDestino): ?>
                        <form method="post" action="<?= $acaoNotificacoes ?>">
                            <input type="hidden" name="csrf_token" value="<?= $escaparNotificacao($csrfTokenNotificacoes) ?>">
                            <input type="hidden" name="id" value="<?= (int) $notificacao["id_notificacao"] ?>">
                            <button class="notifications-panel__open" type="submit" name="acao" value="abrir">
                                <strong><?= $escaparNotificacao($notificacao["titulo"]) ?></strong>
                                <span><?= $escaparNotificacao($notificacao["mensagem"]) ?></span>
                            </button>
                        </form>
                    <?php else: ?>
                        <details>
                            <summary><?= $escaparNotificacao($notificacao["titulo"]) ?></summary>
                            <p><?= $escaparNotificacao($notificacao["mensagem"]) ?></p>
                            <?php if ($naoLida): ?>
                                <form method="post" action="<?= $acaoNotificacoes ?>" class="notifications-panel__toolbar">
                                    <input type="hidden" name="csrf_token" value="<?= $escaparNotificacao($csrfTokenNotificacoes) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $notificacao["id_notificacao"] ?>">
                                    <button type="submit" name="acao" value="ler">Marcar como lida</button>
                                </form>
                            <?php endif; ?>
                        </details>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
