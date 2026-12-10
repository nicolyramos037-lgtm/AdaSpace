<?php require_once __DIR__ . "/componentes.php"; ?>
<header class="onboard-header">
    <a href="../inicio/inicio.php" aria-label="AdaSPACE"><img src="../../public/img/acesso/marca.webp" alt="AdaSPACE" width="147" height="64"></a>
    <div class="onboard-header-actions">
        <a href="../notificacoes/notificacoes.php" aria-label="Notificações"><?= iconeAcesso("bell") ?></a>
        <details>
            <summary aria-label="Menu da conta"><span class="onboard-avatar"><?= iconeAcesso("user") ?></span><span aria-hidden="true">⌄</span></summary>
            <a href="../../logout.php">Sair</a>
        </details>
    </div>
</header>
