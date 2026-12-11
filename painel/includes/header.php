<?php

/*
|--------------------------------------------------------------------------
| CABEÇALHO DO PAINEL GERAL
|--------------------------------------------------------------------------
*/

$panelAccount = require_owner();

?>

<header class="panel-header">

    <a
        href="index.php"
        class="panel-brand"
    >
        🛒 <strong>Carmelito's</strong>
        <span>Painel da plataforma</span>
    </a>

    <div class="panel-user">

        <span>
            Olá, <?= htmlspecialchars($panelAccount['name']) ?>
        </span>

        <a href="accounts.php">
            Contas
        </a>

        <a href="/conta/perfil.php">
            Perfil
        </a>

        <a href="<?= htmlspecialchars(auth_url('admin/logout.php')) ?>">
            Sair
        </a>

    </div>

</header>
