<?php

require_once __DIR__ . '/../../config/auth.php';

$headerAccount = require_login();

$currentPage = basename($_SERVER['PHP_SELF']);

?>


<!-- =====================================================
     DONO DA PLATAFORMA DENTRO DE UM ENCONTRO
====================================================== -->

<?php if ($headerAccount['is_owner']): ?>

    <div
        style="
            padding: 9px 18px;
            background: #123d26;
            color: #fff;
            font-size: 13px;
            text-align: center;
        "
    >

        Você está em
        <strong><?= htmlspecialchars($headerAccount['gathering_name']) ?></strong>
        como dono da plataforma.

        <a
            href="/painel/"
            style="color: #9be7b4; font-weight: 800; margin-left: 6px;"
        >
            ← Voltar ao meu painel
        </a>

    </div>

<?php elseif (
    $headerAccount['admin_level'] === 'church' &&
    $headerAccount['church_slug'] !== null
): ?>

    <!-- Admin da paróquia dentro de um encontro dela -->

    <div
        style="
            padding: 9px 18px;
            background: #123d26;
            color: #fff;
            font-size: 13px;
            text-align: center;
        "
    >

        Você está em
        <strong><?= htmlspecialchars($headerAccount['gathering_name']) ?></strong>
        como administrador da paróquia.

        <a
            href="/<?= htmlspecialchars($headerAccount['church_slug']) ?>/"
            style="color: #9be7b4; font-weight: 800; margin-left: 6px;"
        >
            ← Voltar ao painel da paróquia
        </a>

    </div>

<?php endif; ?>

<?php

// Logo e cor do encontro (ou da paróquia, ou do Carmelito's).
require_once __DIR__ . '/../../config/branding.php';

$headerBranding = branding_current();

?>

<header
    class="admin-header"
    <?= $headerBranding['color'] !== null
        ? 'style="border-top: 6px solid ' . htmlspecialchars($headerBranding['color']) . ';"'
        : ''
    ?>
>

    <!-- =====================================================
         MARCA
    ====================================================== -->

    <div class="brand">

        <a
            href="index.php"
            class="brand-link"
        >

            <div class="brand-icon">

                <?php if ($headerBranding['has_logo']): ?>

                    <img
                        src="<?= htmlspecialchars($headerBranding['logo_url']) ?>"
                        alt=""
                        style="width: 100%; height: 100%; object-fit: contain; border-radius: 10px; background: #fff;"
                    >

                <?php else: ?>

                    🛒

                <?php endif; ?>

            </div>

            <div>

                <strong>
                    Carmelito's
                </strong>

                <span>
                    <?= htmlspecialchars(
                        $headerAccount['gathering_name'] . ' · ' .
                        $headerAccount['market_name']
                    ) ?>
                </span>

            </div>

        </a>

    </div>


    <!-- =====================================================
         NAVEGAÇÃO
    ====================================================== -->

    <nav class="admin-nav">


        <a
            href="index.php"
            class="<?= in_array(
                $currentPage,
                [
                    'index.php',
                    'report.php'
                ],
                true
            )
                ? 'active'
                : '' ?>"
        >

            📊 Dashboard

        </a>


        <a
            href="purchase.php"
            class="<?= $currentPage === 'purchase.php'
                ? 'active'
                : '' ?>"
        >

            🛒 Nova compra

        </a>


        <a
            href="purchases.php"
            class="<?= $currentPage === 'purchases.php'
                ? 'active'
                : '' ?>"
        >

            📋 Compras

        </a>


        <a
            href="people.php"
            class="<?= in_array(
                $currentPage,
                [
                    'people.php',
                    'person.php',
                    'person-purchases.php'
                ],
                true
            )
                ? 'active'
                : '' ?>"
        >

            👥 Pessoas

        </a>


        <a
            href="products.php"
            class="<?= in_array(
                $currentPage,
                [
                    'products.php',
                    'product.php',
                    'product-buyers.php'
                ],
                true
            )
                ? 'active'
                : '' ?>"
        >

            📦 Produtos

        </a>


        <a
            href="stock.php"
            class="<?= in_array(
                $currentPage,
                [
                    'stock.php',
                    'stock-history.php'
                ],
                true
            )
                ? 'active'
                : '' ?>"
        >

            🗃️ Estoque

        </a>


        <a
            href="categories.php"
            class="<?= in_array(
                $currentPage,
                [
                    'categories.php',
                    'category.php'
                ],
                true
            )
                ? 'active'
                : '' ?>"
        >

            📂 Categorias

        </a>


        <a
            href="teams.php"
            class="<?= in_array(
                $currentPage,
                [
                    'teams.php',
                    'team.php'
                ],
                true
            )
                ? 'active'
                : '' ?>"
        >

            🏷️ Equipes

        </a>


        <a
            href="fees.php"
            class="<?= $currentPage === 'fees.php'
                ? 'active'
                : '' ?>"
        >

            💳 Juros

        </a>


        <a
            href="accounts.php"
            class="<?= in_array(
                $currentPage,
                [
                    'accounts.php',
                    'account.php'
                ],
                true
            )
                ? 'active'
                : '' ?>"
        >

            👤 Usuários

        </a>


        <a
            href="markets.php"
            class="<?= $currentPage === 'markets.php'
                ? 'active'
                : '' ?>"
        >

            🗓️ Mercados

        </a>


        <a
            href="branding.php"
            class="<?= $currentPage === 'branding.php'
                ? 'active'
                : '' ?>"
        >

            🎨 Aparência

        </a>


    </nav>


    <!-- =====================================================
         USUÁRIO
    ====================================================== -->

    <div class="admin-user">

        <span>

            Olá,

            <?= htmlspecialchars(
                $headerAccount['name']
            ) ?>

        </span>


        <a href="/conta/perfil.php">

            Perfil

        </a>


        <a href="logout.php">

            Sair

        </a>

    </div>

</header>


<!-- =====================================================
     AVISO: MERCADO ENCERRADO OU ANTERIOR
====================================================== -->

<?php if (
    $headerAccount['market_status'] !== 'open' ||
    !$headerAccount['is_current_market']
): ?>

    <div
        class="market-notice"
        style="
            padding: 11px 18px;
            background: #FFF3DF;
            border-bottom: 1px solid #f0d9ad;
            color: #6b4a10;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
        "
    >

        <?php if ($headerAccount['market_status'] === 'open'): ?>

            👁️ Você está vendo o mercado
            "<?= htmlspecialchars($headerAccount['market_name']) ?>".

        <?php else: ?>

            🔒 O mercado
            "<?= htmlspecialchars($headerAccount['market_name']) ?>"
            está <?= $headerAccount['market_status'] === 'archived' ? 'arquivado' : 'encerrado' ?>:
            só consulta e recebimento de pendências.

        <?php endif; ?>

        <a
            href="markets.php"
            style="color: #02511F; margin-left: 6px;"
        >
            Ver os mercados
        </a>


        <?php if (!$headerAccount['is_current_market']): ?>

            <?php require_once __DIR__ . '/../../config/security.php'; ?>

            <form
                method="POST"
                action="markets.php"
                style="display: inline; margin-left: 6px;"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(csrf_token()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="current"
                >

                <button
                    type="submit"
                    style="
                        padding: 5px 10px;
                        border: 0;
                        border-radius: 7px;
                        background: #02511F;
                        color: #fff;
                        font-size: 12px;
                        font-weight: 800;
                        cursor: pointer;
                    "
                >
                    Voltar ao mercado atual
                </button>

            </form>

        <?php endif; ?>

    </div>

<?php endif; ?>




<!-- =====================================================
     AVISO: PLANO DA PARÓQUIA VENCENDO OU VENCIDO
====================================================== -->

<?php $headerPlanNotice = plan_notice(plan_current()); ?>

<?php if ($headerPlanNotice !== ''): ?>

    <div
        class="plan-notice"
        style="
            padding: 11px 18px;
            background: <?= plan_current()['state'] === 'warning' ? '#FFF3DF' : '#fff0ed' ?>;
            border-bottom: 1px solid <?= plan_current()['state'] === 'warning' ? '#f0d9ad' : '#f3c9bd' ?>;
            color: <?= plan_current()['state'] === 'warning' ? '#6b4a10' : '#a63f22' ?>;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
        "
    >
        ⏰ <?= htmlspecialchars($headerPlanNotice) ?>
    </div>

<?php endif; ?>


<!-- =====================================================
     CENTRALIZAR ITEM ATIVO NO MENU MOBILE
====================================================== -->

<script>

document.addEventListener(
    'DOMContentLoaded',
    () => {

        const nav =
            document.querySelector(
                '.admin-nav'
            );


        const activeItem =
            nav?.querySelector(
                'a.active'
            );


        if (
            !nav ||
            !activeItem
        ) {

            return;

        }


        /*
        |--------------------------------------------------
        | Somente no celular
        |--------------------------------------------------
        */

        if (
            window.innerWidth <= 768
        ) {

            activeItem.scrollIntoView({

                behavior: 'auto',

                block: 'nearest',

                inline: 'center'

            });

        }

    }
);

</script>