<?php

require_once __DIR__ . '/../config/auth.php';

require_once __DIR__ . '/../config/security.php';

require_once __DIR__ . '/../config/payments.php';

// A tela de venda só abre para quem está logado.
require_login();

$sellerNavActive = 'sell';

require_once __DIR__ . '/../config/branding.php';

$branding = branding_current();

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Carmelito's Minimercado</title>

    <link
        rel="icon"
        type="image/png"
        href="assets/images/logo.png"
    >

    <link
        rel="stylesheet"
        href="assets/css/app.css?v=<?= filemtime(__DIR__ . '/../assets/css/app.css') ?>"
    >

</head>

<body>

    <?php require __DIR__ . '/includes/nav.php'; ?>

    <header class="hero">

        <div class="hero-logo">

            <img
                src="<?= htmlspecialchars($branding['has_logo'] ? $branding['logo_url'] : 'assets/images/logo.png') ?>"
                alt="<?= htmlspecialchars($branding['name']) ?>"
                <?= $branding['has_logo'] ? 'style="object-fit: contain;"' : '' ?>
            >

        </div>

    </header>


    <main class="app">


        <!-- EQUIPE + PESSOA -->

        <section class="selection-grid">

            <div class="selection-card">

                <div class="selection-title">

                    <span class="selection-icon">
                        👥
                    </span>

                    <strong>
                        EQUIPE
                    </strong>

                </div>


                <select id="team">

                    <option value="">

                        Selecione a equipe

                    </option>

                </select>

            </div>


            <div
                class="selection-card"
                id="person-section"
                hidden
            >

                <div class="selection-title">

                    <span class="selection-icon">
                        👤
                    </span>

                    <strong>
                        PESSOA
                    </strong>

                </div>


                <select id="person">

                    <option value="">

                        Selecione a pessoa

                    </option>

                </select>

            </div>

        </section>


        <!-- PRODUTOS -->

        <section
            class="products-section"
            id="products-section"
            hidden
        >

            <div class="search-box">

                <span class="search-icon">
                    ⌕
                </span>


                <input
                    type="search"
                    id="product-search"
                    placeholder="Buscar produto..."
                >

            </div>


            <div class="products-card">

                <div class="products-heading">

                    <span>
                        ♻
                    </span>

                    <h2>
                        PRODUTOS
                    </h2>

                </div>


                <div id="products-container"></div>

            </div>

        </section>


        <!-- CARRINHO -->

        <section
            class="cart-section"
            id="cart-section"
            hidden
        >

            <div class="cart-content">

                <div class="cart-heading">

                    <span class="cart-icon">
                        🛒
                    </span>

                    <h2>
                        CARRINHO
                    </h2>

                </div>


                <div id="cart-items"></div>

            </div>


            <div class="cart-summary">

                <span class="total-label">
                    TOTAL
                </span>


                <strong id="cart-total">

                    R$ 0,00

                </strong>


                <textarea
                    id="purchase-notes"
                    class="purchase-notes"
                    rows="2"
                    maxlength="255"
                    placeholder="Observação (opcional)"
                    aria-label="Observação da compra"
                ></textarea>


                <button
                    type="button"
                    id="submit-purchase"
                    class="submit-button"
                >

                    <span>
                        ✓
                    </span>

                    LANÇAR COMPRA

                </button>


                <!-- Compra paga na hora: pede a forma de pagamento -->

                <button
                    type="button"
                    id="submit-purchase-paid"
                    class="submit-paid-button"
                >

                    💳 Lançar já paga

                </button>

            </div>

        </section>

    </main>


    <!-- =====================================================
         CSRF
    ====================================================== -->

    <script>

        const csrfToken =
            <?= json_encode(
                csrf_token()
            ) ?>;

    </script>


    <?php require __DIR__ . '/../admin/includes/payment-modal.php'; ?>


    <!-- ?v= muda a cada alteração do arquivo: evita versão antiga em cache -->
    <script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>

</body>

</html>