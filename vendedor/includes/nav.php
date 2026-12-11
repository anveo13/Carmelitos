<?php

/*
|--------------------------------------------------------------------------
| MENU DO VENDEDOR
|--------------------------------------------------------------------------
|
| Usado na tela de venda (raiz) e nas telas de vendedor/.
|
| Antes de incluir, a página define qual item está ativo:
|
|   $sellerNavActive = 'sell' | 'sales' | 'debts' | 'total';
|
*/

require_once __DIR__ . '/../../config/auth.php';

$sellerNavAccount = require_login();

$sellerNavActive = $sellerNavActive ?? '';

// Cor do encontro (ou da paróquia): pinta a venda e este menu.
require_once __DIR__ . '/../../config/branding.php';

$sellerNavBranding = branding_current();

$sellerNavItems = [

    'sell' => [
        'label' => '🛒 Vender',
        'url' => auth_url('')
    ],

    'sales' => [
        'label' => '🧾 Minhas vendas',
        'url' => auth_url('vendedor/vendas.php')
    ],

    'debts' => [
        'label' => '💰 Quem deve',
        'url' => auth_url('vendedor/devedores.php')
    ],

    'total' => [
        'label' => '📊 Total',
        'url' => auth_url('vendedor/total.php')
    ]

];

?>

<style>

    .seller-nav {

        position: sticky;

        top: 0;

        z-index: 100;

        display: flex;

        align-items: center;

        gap: 12px;

        padding:
            8px 14px;

        background: #fff;

        border-bottom:
            1px solid #e6e0d6;

        box-shadow:
            0 2px 10px
            rgba(74, 64, 51, 0.08);

        font-family:
            Arial,
            Helvetica,
            sans-serif;
    }


    .seller-nav-links {

        flex: 1;

        display: flex;

        gap: 6px;

        overflow-x: auto;

        scrollbar-width: none;
    }


    .seller-nav-links::-webkit-scrollbar {

        display: none;
    }


    .seller-nav-links a {

        flex-shrink: 0;

        padding:
            10px 13px;

        border-radius: 10px;

        color: #4A4033;

        font-size: 14px;

        font-weight: 700;

        text-decoration: none;

        white-space: nowrap;
    }


    .seller-nav-links a.active {

        background: var(--primary, #E69C2F);

        color: #fff;
    }


    .seller-nav-links a.seller-nav-admin {

        background: #E7F6EA;

        color: #02511F;
    }


    .seller-nav-user {

        flex-shrink: 0;

        display: flex;

        align-items: center;

        gap: 10px;

        color: #7a6f60;

        font-size: 13px;
    }


    .seller-nav-user a {

        color: #b34b00;

        font-weight: 800;

        text-decoration: none;
    }


    @media (max-width: 600px) {

        .seller-nav-name {

            display: none;
        }

    }

</style>


<?= branding_css($sellerNavBranding['color']) ?>


<nav class="seller-nav">

    <div class="seller-nav-links">

        <?php foreach ($sellerNavItems as $key => $item): ?>

            <a
                href="<?= htmlspecialchars($item['url']) ?>"
                class="<?= $sellerNavActive === $key
                    ? 'active'
                    : ''
                ?>"
            >
                <?= $item['label'] ?>
            </a>

        <?php endforeach; ?>

        <?php if ($sellerNavAccount['role'] === 'admin'): ?>

            <a
                href="<?= htmlspecialchars(auth_url('admin/index.php')) ?>"
                class="seller-nav-admin"
            >
                ⚙️ Painel do admin
            </a>

        <?php endif; ?>

    </div>


    <div class="seller-nav-user">

        <span class="seller-nav-name">
            <?= htmlspecialchars(
                $sellerNavAccount['name']
            ) ?>
        </span>

        <a
            href="/conta/perfil.php"
            style="color: #4A4033;"
        >
            Perfil
        </a>

        <a href="<?= htmlspecialchars(auth_url('admin/logout.php')) ?>">
            Sair
        </a>

    </div>

</nav>


<?php if ($sellerNavAccount['market_status'] !== 'open'): ?>

    <!-- Só o admin chega aqui: vendedor não entra em mercado encerrado. -->

    <div
        style="
            padding: 11px 16px;
            background: #FFF3DF;
            border-bottom: 1px solid #f0d9ad;
            color: #6b4a10;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
        "
    >
        🔒 O mercado
        "<?= htmlspecialchars($sellerNavAccount['market_name']) ?>"
        está encerrado: não aceita novas vendas, só o recebimento de pendências.
    </div>

<?php endif; ?>


<?php if (plan_current()['state'] === 'expired'): ?>

    <div
        style="
            padding: 11px 16px;
            background: #fff0ed;
            border-bottom: 1px solid #f3c9bd;
            color: #a63f22;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
        "
    >
        ⏰ O plano da paróquia venceu: não dá para lançar novas vendas,
        só receber o que ficou pendente. Avise o administrador.
    </div>

<?php endif; ?>


<script>

// No celular, deixa o item ativo visível no menu.
document
    .querySelector('.seller-nav-links a.active')
    ?.scrollIntoView({
        block: 'nearest',
        inline: 'center'
    });

</script>
