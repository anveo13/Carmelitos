<?php

require_once __DIR__ . '/../config/auth.php';

require_once __DIR__ . '/../config/site.php';


/*
|--------------------------------------------------------------------------
| PÁGINA DE APRESENTAÇÃO
|--------------------------------------------------------------------------
|
| O que é o Carmelito's, para quem serve e o que ele faz.
| Aparece em carmelitos.com.br/ para quem não está logado
| (quem está logado é mandado para o lugar dele pelo
| index.php da raiz).
|
| Não tem cadastro aberto: os clientes entram por convite.
|
*/

$contactLink =
    SITE_CONTACT_WHATSAPP !== ''
        ? 'https://wa.me/' . preg_replace('/\D+/', '', SITE_CONTACT_WHATSAPP) .
          '?text=' . rawurlencode('Olá! Quero conhecer o Carmelito\'s para usar no meu encontro.')
        : '';

$features = [

    ['🧾', 'Fiado por pessoa e por equipe', 'Cada compra fica no nome de quem pegou. No fim, você sabe quem deve, quanto, e de qual equipe.'],

    ['📦', 'Estoque que se cuida sozinho', 'Cada venda dá baixa. O sistema avisa o que está acabando e guarda o histórico de reposições.'],

    ['💳', 'Pagamento com juros e gorjeta', 'Dinheiro, Pix, crédito, débito ou link. Os juros da maquininha são calculados na hora.'],

    ['📊', 'Relatório pronto no fim', 'Total vendido, recebido e a receber, lucro por produto, vendas por dia e por vendedor. Dá para imprimir.'],

    ['📱', 'Feito para o celular', 'Os vendedores lançam as compras do próprio celular, cada um com o seu acesso.'],

    ['🎨', 'Com a cara do seu encontro', 'Endereço próprio, logo e cor do encontro. Cada edição começa do zero, com os produtos da anterior.']

];

$steps = [

    ['Você recebe um convite', 'A gente cria o espaço do seu encontro e manda um link pelo WhatsApp. Não precisa instalar nada.'],

    ['Cadastra produtos e pessoas', 'Preço, custo e estoque de cada produto, e as pessoas do encontro separadas por equipe.'],

    ['Convida os vendedores', 'Cada um entra com o próprio WhatsApp e só consegue vender e receber.'],

    ['Vende, recebe e fecha', 'No fim do encontro você encerra o mercado, cobra o que ficou pendente e tira o relatório.']

];

?>

<!DOCTYPE html>

<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Carmelito's | O mercadinho do seu encontro, organizado
    </title>

    <meta
        name="description"
        content="Sistema para o mercadinho de encontros de igreja: fiado por pessoa e equipe, estoque, pagamentos com juros e relatório no fim."
    >

    <link
        rel="icon"
        type="image/png"
        href="/assets/images/logo.png"
    >

    <link
        rel="stylesheet"
        href="/site/site.css?v=<?= filemtime(__DIR__ . '/site.css') ?>"
    >

</head>


<body>


<!-- =====================================================
     CHAMADA
====================================================== -->

<header class="site-hero">

    <div class="site-width">

        <div class="site-top">

            <a
                href="/"
                class="site-brand"
            >

                <img
                    src="/assets/images/logo.png"
                    alt=""
                >

                Carmelito's

            </a>

            <a
                href="/admin/login.php"
                class="site-button"
            >
                Entrar
            </a>

        </div>

        <div class="site-hero-content">

            <h1>
                O mercadinho do seu encontro, organizado do primeiro ao último dia
            </h1>

            <p>
                Quem pegou, quanto deve, o que vendeu e o que sobrou.
                Sem caderninho, sem planilha e sem conta que não fecha no domingo.
            </p>

            <div class="site-hero-actions">

                <?php if ($contactLink !== ''): ?>

                    <a
                        href="<?= htmlspecialchars($contactLink) ?>"
                        class="site-button"
                        target="_blank"
                        rel="noopener"
                    >
                        Quero usar no meu encontro
                    </a>

                <?php endif; ?>

                <a
                    href="/admin/login.php"
                    class="site-button ghost"
                >
                    Já tenho acesso
                </a>

            </div>

        </div>

    </div>

</header>



<!-- =====================================================
     O QUE ELE FAZ
====================================================== -->

<section class="site-section">

    <div class="site-width">

        <h2>
            Tudo o que o mercadinho precisa
        </h2>

        <p>
            Feito para os três ou quatro dias de um encontro de igreja:
            Segue-me, acampamento, retiro, ECC e outros.
        </p>

        <div class="site-grid">

            <?php foreach ($features as [$icon, $title, $text]): ?>

                <div class="site-card">

                    <div class="site-card-icon">
                        <?= $icon ?>
                    </div>

                    <h3>
                        <?= htmlspecialchars($title) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($text) ?>
                    </p>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>



<!-- =====================================================
     COMO FUNCIONA
====================================================== -->

<section class="site-section tinted">

    <div class="site-width">

        <h2>
            Como funciona
        </h2>

        <p>
            Do convite ao relatório, em quatro passos.
        </p>

        <div class="site-grid site-steps">

            <?php foreach ($steps as [$title, $text]): ?>

                <div class="site-card">

                    <h3>
                        <?= htmlspecialchars($title) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($text) ?>
                    </p>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>



<!-- =====================================================
     PARA QUEM É
====================================================== -->

<section class="site-section">

    <div class="site-width">

        <h2>
            Para a paróquia ou para um encontro só
        </h2>

        <p>
            Cada um tem o seu espaço e não enxerga os dados dos outros.
        </p>

        <div class="site-grid">

            <div class="site-card">

                <h3>
                    Paróquia
                </h3>

                <p>
                    Um painel com todos os encontros da paróquia. Cada encontro
                    com os seus administradores, e a paróquia acompanhando tudo.
                </p>

            </div>

            <div class="site-card">

                <h3>
                    Encontro independente
                </h3>

                <p>
                    Para o encontro que reúne gente de várias paróquias ou que
                    quer contratar por conta própria, uma edição de cada vez.
                </p>

            </div>

        </div>

    </div>

</section>



<!-- =====================================================
     CHAMADA FINAL
====================================================== -->

<section class="site-section tinted site-cta">

    <div class="site-width">

        <h2>
            Vamos organizar o próximo?
        </h2>

        <p>
            <?= $contactLink !== ''
                ? 'Chame no WhatsApp e a gente monta o espaço do seu encontro.'
                : 'O acesso é por convite. Se você já recebeu o seu, é só entrar.'
            ?>
        </p>

        <div class="site-hero-actions">

            <?php if ($contactLink !== ''): ?>

                <a
                    href="<?= htmlspecialchars($contactLink) ?>"
                    class="site-button green"
                    target="_blank"
                    rel="noopener"
                >
                    Falar no WhatsApp
                </a>

            <?php endif; ?>

            <a
                href="/admin/login.php"
                class="site-button green"
            >
                Entrar
            </a>

        </div>

    </div>

</section>



<!-- =====================================================
     RODAPÉ
====================================================== -->

<footer class="site-footer">

    <div class="site-width">

        Carmelito's
        ·
        <a href="/termos">Termos de uso e privacidade</a>

    </div>

</footer>


</body>

</html>
