<?php

/*
|--------------------------------------------------------------------------
| CABEÇALHO DO PAINEL DA PARÓQUIA
|--------------------------------------------------------------------------
|
| Precisa de $account e $church, vindos do
| require_church_admin() da página.
|
*/

?>

<?php if ($account['is_owner']): ?>

    <div
        style="
            padding: 9px 18px;
            background: #123d26;
            color: #fff;
            font-size: 13px;
            text-align: center;
        "
    >

        Você está no painel de
        <strong><?= htmlspecialchars($church['name']) ?></strong>
        como dono da plataforma.

        <a
            href="/painel/"
            style="color: #9be7b4; font-weight: 800; margin-left: 6px;"
        >
            ← Voltar ao meu painel
        </a>

    </div>

<?php endif; ?>


<header class="panel-header">

    <a
        href="./"
        class="panel-brand"
    >
        🛒 <strong>Carmelito's</strong>
        <span>
            <?= htmlspecialchars($church['name']) ?>
        </span>
    </a>

    <div class="panel-user">

        <span>
            Olá, <?= htmlspecialchars($account['name']) ?>
        </span>

        <a href="/conta/perfil.php">
            Perfil
        </a>

        <a href="<?= htmlspecialchars(auth_url('admin/logout.php')) ?>">
            Sair
        </a>

    </div>

</header>
