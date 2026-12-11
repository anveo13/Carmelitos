<?php

require_once __DIR__ . '/../config/auth.php';

require_once __DIR__ . '/../config/site.php';


/*
|--------------------------------------------------------------------------
| PÁGINA DE APRESENTAÇÃO
|--------------------------------------------------------------------------
|
| O que é o Carmelito's, de onde ele veio e o que ele faz.
| Aparece em carmelitos.com.br/ para quem não está logado
| (quem está logado é mandado para o lugar dele pelo
| index.php da raiz).
|
| Não tem cadastro aberto: os clientes entram por convite.
|
| As "telas" da página são desenhadas em HTML e CSS, com
| dados de exemplo: não são fotos nem dados de ninguém.
|
| Foto de um encontro de verdade: salve como
| assets/images/encontro.jpg e ela entra sozinha na parte
| da história, no lugar do desenho do caderninho.
|
*/

$contactLink =
    SITE_CONTACT_WHATSAPP !== ''
        ? 'https://wa.me/' . preg_replace('/\D+/', '', SITE_CONTACT_WHATSAPP) .
          '?text=' . rawurlencode('Olá! Quero conhecer o Carmelito\'s para usar no meu encontro.')
        : '';

$storyPhoto =
    is_file(__DIR__ . '/../assets/images/encontro.jpg')
        ? '/assets/images/encontro.jpg?v=' . filemtime(__DIR__ . '/../assets/images/encontro.jpg')
        : '';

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
        Carmelito's | O mercadinho do encontro, sem caderninho
    </title>

    <meta
        name="description"
        content="O Carmelito's nasceu dentro de um encontro de igreja para organizar o mercadinho: fiado por pessoa e equipe, estoque, pagamentos com juros e relatório no fim."
    >

    <meta
        property="og:title"
        content="Carmelito's | O mercadinho do encontro, sem caderninho"
    >

    <meta
        property="og:description"
        content="Nasceu dentro de um encontro. Fiado por pessoa e equipe, estoque, pagamentos e relatório."
    >

    <link
        rel="icon"
        type="image/png"
        href="/assets/images/logo.png"
    >

    <link
        rel="stylesheet"
        href="/site/landing.css?v=<?= filemtime(__DIR__ . '/landing.css') ?>"
    >

    <!-- A entrada suave ao rolar só vale com JavaScript ligado -->
    <script>document.documentElement.classList.add('js');</script>

</head>


<body>


<!-- =====================================================
     TOPO
====================================================== -->

<nav class="nav">

    <div class="wrap nav-inner">

        <a
            href="/"
            class="brand"
        >

            <img
                src="/assets/images/logo.png"
                alt=""
            >

            Carmelito's

        </a>

        <div class="nav-links">

            <a href="#historia">A história</a>

            <a href="#recursos">O que faz</a>

            <a href="#como-funciona">Como funciona</a>

            <a
                href="/admin/login.php"
                class="btn btn-primary btn-small"
            >
                Entrar
            </a>

        </div>

    </div>

</nav>



<!-- =====================================================
     ABERTURA
====================================================== -->

<header class="hero">

    <div class="wrap hero-grid">

        <div class="hero-copy">

            <span class="eyebrow">
                <i></i>
                Nasceu dentro de um encontro
            </span>

            <h1>
                O mercadinho do encontro, <em>sem caderninho</em>.
            </h1>

            <p class="hero-lead">
                Quem pegou, quanto deve, o que vendeu e o que sobrou.
                Tudo no celular de quem está servindo, e a conta fechada
                antes do último abraço de domingo.
            </p>

            <div class="hero-actions">

                <?php if ($contactLink !== ''): ?>

                    <a
                        href="<?= htmlspecialchars($contactLink) ?>"
                        class="btn btn-primary"
                        target="_blank"
                        rel="noopener"
                    >
                        Quero no meu encontro →
                    </a>

                    <a
                        href="/admin/login.php"
                        class="btn btn-ghost"
                    >
                        Já tenho acesso
                    </a>

                <?php else: ?>

                    <a
                        href="/admin/login.php"
                        class="btn btn-primary"
                    >
                        Entrar →
                    </a>

                    <a
                        href="#historia"
                        class="btn btn-ghost"
                    >
                        Conhecer a história
                    </a>

                <?php endif; ?>

            </div>

            <ul class="hero-notes">
                <li>Funciona no celular</li>
                <li>Nada para instalar</li>
                <li>Acesso por convite</li>
            </ul>

        </div>


        <!-- A tela de venda, desenhada com dados de exemplo -->

        <div
            class="stage"
            aria-hidden="true"
        >

            <div>

                <div class="phone">

                    <div class="screen">

                        <div class="screen-top">

                            <img
                                src="/assets/images/logo.png"
                                alt=""
                            >

                        </div>

                        <div class="screen-body">

                            <div class="field">
                                <div>
                                    <small>EQUIPE</small>
                                    Equipe Azul
                                </div>
                                <span>⌄</span>
                            </div>

                            <div class="field">
                                <div>
                                    <small>PESSOA</small>
                                    Maria Clara
                                </div>
                                <span>⌄</span>
                            </div>

                            <div class="products">

                                <div class="product picked">
                                    <b>Refrigerante</b>
                                    <span>R$ 5,00</span>
                                    <small>24 em estoque</small>
                                </div>

                                <div class="product picked">
                                    <b>Coxinha</b>
                                    <span>R$ 7,00</span>
                                    <small class="low">3 em estoque</small>
                                </div>

                                <div class="product">
                                    <b>Chocolate</b>
                                    <span>R$ 4,50</span>
                                    <small>18 em estoque</small>
                                </div>

                                <div class="product">
                                    <b>Água</b>
                                    <span>R$ 3,00</span>
                                    <small>40 em estoque</small>
                                </div>

                            </div>

                            <div class="cart">

                                <div class="cart-row">
                                    <span>TOTAL</span>
                                    <strong>R$ 17,00</strong>
                                </div>

                                <div class="cart-button">
                                    ✓ LANÇAR COMPRA
                                </div>

                            </div>

                        </div>

                    </div>

                </div>

                <p class="stage-caption">
                    Tela de exemplo, com dados fictícios.
                </p>

            </div>


            <div class="float float-a">
                <small>Recebido hoje</small>
                <strong>R$ 1.284,50</strong>
                <span class="up">▲ 42 compras</span>
            </div>

            <div class="float float-b">
                <small>A receber</small>
                <strong>R$ 318,00</strong>
                <span class="up" style="color: #A8690D;">9 pessoas</span>
            </div>

            <div class="float float-c">
                <span class="dot">⚠️</span>
                <div>
                    <small>Acabando</small>
                    <b>Coxinha · restam 3</b>
                </div>
            </div>

        </div>

    </div>

</header>



<!-- =====================================================
     FAIXA DE ENCONTROS
====================================================== -->

<div class="strip">

    <div class="wrap strip-inner">

        <span>Feito para</span>
        Segue-me <b>✦</b>
        Acampamentos <b>✦</b>
        Retiros <b>✦</b>
        ECC <b>✦</b>
        EJC <b>✦</b>
        Encontros de casais

    </div>

</div>



<!-- =====================================================
     A HISTÓRIA
====================================================== -->

<section
    class="story"
    id="historia"
>

    <div class="wrap story-grid">

        <div class="reveal">

            <span class="kicker">
                A história
            </span>

            <h2>
                Nasceu dentro de um <em>encontro</em>, não numa sala de reunião.
            </h2>

            <p>
                Quem já serviu no mercadinho de um encontro conhece a cena:
                fila na porta, alguém pedindo para anotar, o caderninho passando
                de mão em mão e, no domingo, uma conta que ninguém consegue fechar.
            </p>

            <p>
                O Carmelito's começou para resolver exatamente isso, no mercadinho
                de um encontro de verdade. Foi para a fila, ouviu quem estava
                vendendo e foi sendo ajustado com as sugestões deles.
            </p>

            <p>
                Agora ele está pronto para organizar o mercadinho de outros
                encontros, com o mesmo jeito simples de quando nasceu.
            </p>

            <blockquote>
                Quem serve precisa de menos planilha e mais tempo para o que importa.
            </blockquote>

        </div>


        <div
            class="reveal"
            aria-hidden="true"
        >

            <?php if ($storyPhoto !== ''): ?>

                <img
                    src="<?= htmlspecialchars($storyPhoto) ?>"
                    alt=""
                    class="story-photo"
                    loading="lazy"
                >

            <?php else: ?>

                <!-- Antes: o caderninho -->

                <div class="notebook">

                    <h3>Fiado · sábado</h3>

                    Maria (azul) — 2 refri, 1 coxinha<br>

                    <s>João — R$ 12</s> pagou? <span class="scribble">conferir</span><br>

                    Ana — 1 chocolate + ???<br>

                    <span class="scribble">quem pegou as 3 águas??</span><br>

                    Pedro — depois ele acerta

                </div>

            <?php endif; ?>

            <!-- Depois: a lista de quem deve -->

            <div class="story-after">

                <small>Quem deve · agora</small>

                <div class="debt">
                    <div>
                        Maria Clara
                        <br><span>Equipe Azul · 2 compras</span>
                    </div>
                    <b>R$ 17,00</b>
                </div>

                <div class="debt">
                    <div>
                        João Pedro
                        <br><span>Equipe Verde</span>
                    </div>
                    <span class="tag">Pago · Pix</span>
                </div>

                <div class="debt">
                    <div>
                        Ana Luíza
                        <br><span>Equipe Azul · 1 compra</span>
                    </div>
                    <b>R$ 4,50</b>
                </div>

            </div>

        </div>

    </div>

</section>



<!-- =====================================================
     O QUE ELE FAZ
====================================================== -->

<section
    class="section"
    id="recursos"
>

    <div class="wrap">

        <div class="section-head reveal">

            <span class="kicker">
                O que ele faz
            </span>

            <h2>
                Tudo o que o mercadinho precisa, e nada além.
            </h2>

            <p>
                Pensado para os três ou quatro dias de um encontro,
                para quem nunca usou um sistema de vendas.
            </p>

        </div>


        <div class="bento">

            <!-- Fiado -->

            <article class="cell cell-3 cell-wide reveal">

                <h3>Fiado por pessoa e por equipe</h3>

                <p>
                    Cada compra fica no nome de quem pegou. Na hora de cobrar,
                    você sabe quem deve, quanto, e de qual equipe.
                </p>

                <div class="mini">

                    <div class="debt">
                        <div>Equipe Azul <span>· 14 pessoas</span></div>
                        <b>R$ 212,00</b>
                    </div>

                    <div class="debt">
                        <div>Equipe Verde <span>· 11 pessoas</span></div>
                        <b>R$ 87,50</b>
                    </div>

                    <div class="debt">
                        <div>Equipe Amarela <span>· 12 pessoas</span></div>
                        <span class="tag">Tudo pago</span>
                    </div>

                </div>

            </article>


            <!-- Pagamento -->

            <article class="cell cell-3 cell-wide dark reveal">

                <h3>Pagamento com juros e gorjeta</h3>

                <p>
                    Dinheiro, Pix, crédito, débito ou link. Os juros da maquininha
                    entram sozinhos, e o que vier a mais vira gorjeta.
                </p>

                <div class="chips">
                    <span class="chip">Dinheiro</span>
                    <span class="chip">Pix</span>
                    <span class="chip on">Crédito <small>+4%</small></span>
                    <span class="chip">Débito <small>+2%</small></span>
                </div>

                <div class="total-line">
                    <span>Total a cobrar</span>
                    <strong>R$ 52,00</strong>
                </div>

            </article>


            <!-- Estoque -->

            <article class="cell cell-2 reveal">

                <h3>Estoque que avisa</h3>

                <p>
                    Cada venda dá baixa. O que está acabando aparece em vermelho.
                </p>

                <div class="mini">

                    <div class="stock-row">
                        Refrigerante
                        <div class="bar"><i style="width: 78%;"></i></div>
                        24
                    </div>

                    <div class="stock-row">
                        Chocolate
                        <div class="bar"><i style="width: 55%;"></i></div>
                        18
                    </div>

                    <div class="stock-row">
                        Coxinha
                        <div class="bar"><i class="low" style="width: 12%;"></i></div>
                        <span class="low">3</span>
                    </div>

                </div>

            </article>


            <!-- Relatório -->

            <article class="cell cell-4 cell-wide warm reveal">

                <h3>O relatório pronto no domingo</h3>

                <p>
                    Vendido, recebido, a receber, lucro por produto, vendas por dia
                    e por vendedor. É só imprimir ou salvar em PDF.
                </p>

                <div class="figures">

                    <div>
                        <small>Vendido</small>
                        <b>R$ 6.420</b>
                    </div>

                    <div>
                        <small>Recebido</small>
                        <b>R$ 6.102</b>
                    </div>

                    <div>
                        <small>Lucro</small>
                        <b>R$ 2.380</b>
                    </div>

                </div>

                <div class="chart">
                    <div style="height: 38%;"></div>
                    <div style="height: 72%;"></div>
                    <div style="height: 100%;"></div>
                    <div style="height: 54%;"></div>
                </div>

                <div class="chart-labels">
                    <span>Qui</span>
                    <span>Sex</span>
                    <span>Sáb</span>
                    <span>Dom</span>
                </div>

            </article>


            <!-- Vendedores -->

            <article class="cell cell-3 cell-wide reveal">

                <h3>Cada vendedor com o seu acesso</h3>

                <p>
                    Você manda um link pelo WhatsApp e a pessoa já entra.
                    Ela vende e recebe; preços, estoque e relatório ficam com você.
                    E toda venda mostra quem lançou.
                </p>

                <div class="people">
                    <span>M</span>
                    <span>J</span>
                    <span>A</span>
                    <em>vendido por Maria, às 15:42</em>
                </div>

            </article>


            <!-- Identidade -->

            <article class="cell cell-3 cell-wide reveal">

                <h3>Com o endereço e a cara do encontro</h3>

                <p>
                    Endereço próprio, logo e cor. E cada edição começa do zero,
                    já com os produtos da anterior.
                </p>

                <div class="url">
                    carmelitos.com.br/<b>sua-paroquia</b>/<b>seu-encontro</b>
                </div>

                <div class="swatches">
                    <i style="background: #E69C2F;"></i>
                    <i style="background: #02511F;"></i>
                    <i style="background: #1F4E8C;"></i>
                    <i style="background: #8C1F3F;"></i>
                    <i style="background: #5B2E8C;"></i>
                </div>

            </article>

        </div>

    </div>

</section>



<!-- =====================================================
     COMO FUNCIONA
====================================================== -->

<section
    class="section"
    id="como-funciona"
    style="padding-top: 0;"
>

    <div class="wrap">

        <div class="section-head reveal">

            <span class="kicker">
                Como funciona
            </span>

            <h2>
                Do convite ao relatório, em quatro passos.
            </h2>

        </div>

        <div class="steps">

            <div class="step reveal">
                <h3>Você recebe um convite</h3>
                <p>
                    A gente cria o espaço do seu encontro e manda um link
                    pelo WhatsApp.
                </p>
            </div>

            <div class="step reveal">
                <h3>Cadastra o mercadinho</h3>
                <p>
                    Produtos com preço, custo e estoque, e as pessoas do
                    encontro por equipe.
                </p>
            </div>

            <div class="step reveal">
                <h3>Chama quem vai vender</h3>
                <p>
                    Cada vendedor entra pelo próprio celular e só consegue
                    vender e receber.
                </p>
            </div>

            <div class="step reveal">
                <h3>Vende, recebe e fecha</h3>
                <p>
                    No fim você encerra o mercado, cobra o que ficou
                    pendente e tira o relatório.
                </p>
            </div>

        </div>

    </div>

</section>



<!-- =====================================================
     PARA QUEM É
====================================================== -->

<section
    class="section"
    style="padding-top: 0;"
>

    <div class="wrap">

        <div class="section-head reveal">

            <span class="kicker">
                Para quem é
            </span>

            <h2>
                Para a paróquia inteira, ou para um encontro só.
            </h2>

            <p>
                Cada um no seu espaço. Nenhum encontro enxerga os dados de outro.
            </p>

        </div>

        <div class="plans">

            <div class="plan featured reveal">

                <div class="plan-icon">⛪</div>

                <h3>Paróquia</h3>

                <p>
                    Um painel com todos os encontros da paróquia, ano após ano.
                </p>

                <ul>
                    <li>Quantos encontros quiser</li>
                    <li>Cada encontro com os seus administradores</li>
                    <li>A paróquia acompanha tudo de um lugar só</li>
                </ul>

            </div>

            <div class="plan reveal">

                <div class="plan-icon">⛺</div>

                <h3>Encontro independente</h3>

                <p>
                    Para o encontro que reúne gente de várias paróquias.
                </p>

                <ul>
                    <li>Uma edição de cada vez</li>
                    <li>O histórico das edições anteriores fica guardado</li>
                    <li>Pode entrar numa paróquia depois</li>
                </ul>

            </div>

        </div>

    </div>

</section>



<!-- =====================================================
     CHAMADA FINAL
====================================================== -->

<section class="cta">

    <div class="wrap">

        <div class="cta-box reveal">

            <h2>
                O próximo encontro pode fechar a conta no domingo.
            </h2>

            <p>
                <?= $contactLink !== ''
                    ? 'Chame no WhatsApp e a gente monta o espaço do seu encontro.'
                    : 'O acesso é por convite. Se você já recebeu o seu, é só entrar.'
                ?>
            </p>

            <div class="cta-actions">

                <?php if ($contactLink !== ''): ?>

                    <a
                        href="<?= htmlspecialchars($contactLink) ?>"
                        class="btn btn-light"
                        target="_blank"
                        rel="noopener"
                    >
                        Falar no WhatsApp
                    </a>

                <?php endif; ?>

                <a
                    href="/admin/login.php"
                    class="btn <?= $contactLink !== '' ? 'btn-outline-light' : 'btn-light' ?>"
                >
                    Entrar
                </a>

            </div>

        </div>

    </div>

</section>



<!-- =====================================================
     RODAPÉ
====================================================== -->

<footer class="footer">

    <div class="wrap footer-inner">

        <span>
            Carmelito's · nascido dentro de um encontro
        </span>

        <span>
            <a href="/termos">Termos de uso e privacidade</a>
            <a href="/admin/login.php">Entrar</a>
        </span>

    </div>

</footer>


<script>

/*
|--------------------------------------------------------------------------
| ENTRADA SUAVE AO ROLAR
|--------------------------------------------------------------------------
*/

const revealItems =
    document.querySelectorAll('.reveal');

if ('IntersectionObserver' in window) {

    const revealObserver =
        new IntersectionObserver(
            entries => {

                entries.forEach(entry => {

                    if (entry.isIntersecting) {

                        entry.target.classList.add('is-visible');

                        revealObserver.unobserve(entry.target);

                    }

                });

            },
            {
                threshold: 0.12
            }
        );

    revealItems.forEach(item => revealObserver.observe(item));

} else {

    revealItems.forEach(item => item.classList.add('is-visible'));

}

</script>


</body>

</html>
