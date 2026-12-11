<?php

require_once __DIR__ . '/../config/site.php';


/*
|--------------------------------------------------------------------------
| TERMOS DE USO E PRIVACIDADE
|--------------------------------------------------------------------------
|
| Texto em linguagem simples. Os dados de quem responde pela
| plataforma vêm do config/site.php.
|
| ATENÇÃO: é um rascunho escrito para descrever o que o
| sistema faz de verdade. Antes de vender para clientes de
| fora, vale passar por alguém da área jurídica.
|
*/

$owner =
    SITE_OWNER_NAME !== ''
        ? SITE_OWNER_NAME
        : 'o responsável pelo Carmelito\'s';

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
        Termos de uso e privacidade | Carmelito's
    </title>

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


<main class="site-terms">


    <p>
        <a href="/">← Carmelito's</a>
    </p>

    <h1>
        Termos de uso e privacidade
    </h1>

    <p class="site-terms-meta">
        Última atualização: <?= htmlspecialchars(SITE_TERMS_UPDATED) ?>
    </p>


    <div class="site-terms-summary">

        <p>
            <strong>Em resumo:</strong>
            o Carmelito's é um sistema para organizar o mercadinho de encontros de igreja.
            Os dados de cada encontro são do encontro, e nenhum encontro vê os dados de outro.
            Não vendemos nem repassamos dados a ninguém, e você pode pedir a correção
            ou a exclusão dos seus a qualquer momento.
        </p>

    </div>



    <h2>
        1. Quem somos
    </h2>

    <p>
        O Carmelito's é mantido por <?= htmlspecialchars($owner) ?>,
        chamado aqui de "plataforma". Os "clientes" são as paróquias e os encontros
        que usam o sistema. Os "usuários" são as pessoas que entram nele:
        administradores e vendedores.
    </p>



    <h2>
        2. Como se entra
    </h2>

    <ul>

        <li>
            Não existe cadastro aberto. O acesso é por convite, enviado pela plataforma
            ou pelo administrador de uma paróquia ou encontro.
        </li>

        <li>
            Cada pessoa tem uma conta, com o número de WhatsApp e uma senha.
            A conta é pessoal: não empreste a sua senha.
        </li>

        <li>
            O administrador do encontro escolhe quem entra e com qual papel,
            e pode tirar o acesso a qualquer momento.
        </li>

    </ul>



    <h2>
        3. O que cada um pode fazer
    </h2>

    <ul>

        <li>
            <strong>Vendedor:</strong> lança compras, recebe pagamentos e vê quem está devendo.
        </li>

        <li>
            <strong>Administrador do encontro:</strong> cuida de produtos, preços, estoque,
            pessoas, equipes, vendedores e relatórios, e encerra o mercado no fim.
        </li>

        <li>
            <strong>Administrador da paróquia:</strong> acompanha todos os encontros da paróquia.
        </li>

    </ul>

    <p>
        Toda venda, pagamento e alteração de estoque fica registrada com o nome de quem fez.
    </p>



    <h2>
        4. Responsabilidades
    </h2>

    <ul>

        <li>
            O cliente responde pelas informações que cadastra: produtos, preços,
            pessoas, valores e pagamentos.
        </li>

        <li>
            O Carmelito's organiza e registra as vendas, mas <strong>não recebe nem movimenta
            dinheiro</strong>. Os pagamentos são feitos diretamente ao encontro, e o sistema
            só anota a forma de pagamento informada.
        </li>

        <li>
            A plataforma cuida do funcionamento do sistema e da guarda dos dados, e trabalha
            para mantê-lo no ar, mas não promete funcionamento sem interrupções.
            Recomendamos tirar o relatório ao fim de cada encontro.
        </li>

        <li>
            Não use o sistema para nada ilegal nem tente acessar dados de outros encontros.
        </li>

    </ul>



    <h2>
        5. Planos e pagamento
    </h2>

    <p>
        O valor e a forma de pagamento são combinados diretamente entre a plataforma e
        cada cliente. Quando um plano vence ou um mercado é encerrado, os dados continuam
        disponíveis para consulta.
    </p>



    <h2>
        6. Quais dados guardamos
    </h2>

    <ul>

        <li>
            <strong>De quem entra no sistema:</strong> nome, número de WhatsApp e senha.
            A senha é guardada embaralhada: nem a plataforma consegue lê-la.
        </li>

        <li>
            <strong>Dos participantes do encontro:</strong> nome, equipe, o que compraram,
            quanto devem e o que já pagaram. Quem cadastra essas informações é o
            administrador do encontro.
        </li>

        <li>
            <strong>Do encontro:</strong> produtos, preços, custos, estoque, vendas,
            pagamentos, logo e cor.
        </li>

    </ul>

    <p>
        Não pedimos documentos, endereço nem dados de cartão. O sistema usa um único
        "cookie", só para manter você logado; não há anúncios nem rastreamento.
    </p>



    <h2>
        7. Para que usamos e quem vê
    </h2>

    <ul>

        <li>
            Os dados servem só para o funcionamento do mercadinho: registrar vendas,
            controlar o estoque, cobrar o que ficou pendente e gerar relatórios.
        </li>

        <li>
            Os dados de um encontro são vistos pelos administradores e vendedores daquele
            encontro, pelos administradores da paróquia dele e pela plataforma, quando
            precisa dar suporte.
        </li>

        <li>
            <strong>Nenhum encontro vê os dados de outro.</strong>
        </li>

        <li>
            Não vendemos, não alugamos e não repassamos dados a terceiros.
            Só entregamos dados se uma ordem judicial obrigar.
        </li>

    </ul>

    <p>
        Para a Lei Geral de Proteção de Dados (LGPD), quem decide sobre os dados dos
        participantes é o encontro ou a paróquia que os cadastrou; a plataforma guarda
        e processa esses dados a pedido deles.
    </p>



    <h2>
        8. Por quanto tempo e com que cuidado
    </h2>

    <ul>

        <li>
            Os dados de um mercado ficam guardados depois que ele é encerrado, para o
            encontro poder consultar e cobrar pendências. O cliente pode pedir a
            exclusão quando quiser.
        </li>

        <li>
            O acesso é protegido por senha, cada conta só alcança os encontros a que
            pertence, e é feita cópia de segurança dos dados todos os dias.
        </li>

        <li>
            Se acontecer algum incidente que exponha dados, os clientes afetados
            serão avisados.
        </li>

    </ul>



    <h2>
        9. Seus direitos
    </h2>

    <p>
        Você pode pedir para ver, corrigir ou excluir os seus dados.
    </p>

    <ul>

        <li>
            Se você tem conta, o nome, o WhatsApp e a senha são alterados por você mesmo,
            em "Perfil".
        </li>

        <li>
            Se você é participante de um encontro, fale com a organização dele,
            que é quem cadastrou os seus dados.
        </li>

        <li>

            Para qualquer outro pedido, fale com a plataforma<?php if (SITE_CONTACT_EMAIL !== ''): ?>
                pelo e-mail
                <a href="mailto:<?= htmlspecialchars(SITE_CONTACT_EMAIL) ?>"><?= htmlspecialchars(SITE_CONTACT_EMAIL) ?></a><?php elseif (SITE_CONTACT_WHATSAPP !== ''): ?>
                pelo
                <a href="https://wa.me/<?= htmlspecialchars(preg_replace('/\D+/', '', SITE_CONTACT_WHATSAPP)) ?>">WhatsApp</a><?php else: ?>,
                pelo mesmo contato de quem te enviou o convite<?php endif; ?>.

        </li>

    </ul>



    <h2>
        10. Mudanças nestes termos
    </h2>

    <p>
        Se estes termos mudarem, a data no topo da página é atualizada. Mudanças
        importantes são avisadas aos administradores dos encontros.
        Continuar usando o sistema depois disso significa concordar com a nova versão.
    </p>


</main>


<footer class="site-footer">

    <div class="site-width">

        Carmelito's
        ·
        <a href="/">Início</a>
        ·
        <a href="/admin/login.php">Entrar</a>

    </div>

</footer>


</body>

</html>
