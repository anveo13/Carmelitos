<?php

/*
|--------------------------------------------------------------------------
| ADMINISTRADORES (da paróquia ou do encontro)
|--------------------------------------------------------------------------
|
| Antes de incluir, a página define:
|
|   $adminsList   resultado de panel_admins()
|   $adminsTitle  título do bloco
|   $adminsHelp   explicação do que esse administrador pode
|
| O formulário é tratado por panel_handle_admins().
|
*/

?>

<section class="panel-form">

    <h2>
        <?= htmlspecialchars($adminsTitle) ?>
    </h2>

    <p>
        <?= htmlspecialchars($adminsHelp) ?>
    </p>


        <!-- Convite por link -->

        <?php require __DIR__ . '/../../conta/includes/invite-box.php'; ?>

        <form
            method="POST"
            style="margin-bottom: 14px;"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="invite_admin"
            >

            <button
                type="submit"
                class="panel-button primary"
            >
                🔗 Convidar por link
            </button>

            <small
                class="panel-card-meta"
                style="display: block; margin-top: 6px;"
            >
                Gera um link para mandar pelo WhatsApp. A própria pessoa cria a
                senha, ou entra com a conta que já tem. Vale 7 dias, uma vez só.
            </small>

        </form>


    <?php if (count($adminsList) === 0): ?>

        <div class="panel-list-row">
            <span class="panel-card-meta">
                Ninguém ainda. Adicione o primeiro abaixo.
            </span>
        </div>

    <?php endif; ?>

    <?php foreach ($adminsList as $admin): ?>

        <div class="panel-list-row">

            <div>

                <strong>
                    <?= htmlspecialchars($admin['name']) ?>
                </strong>

                <small>
                    <?= $admin['whatsapp']
                        ? '📱 ' . htmlspecialchars(auth_format_whatsapp($admin['whatsapp']))
                        : 'usuário "' . htmlspecialchars((string) $admin['username']) . '"'
                    ?>
                </small>

            </div>

            <form
                method="POST"
                data-confirm="Tirar o acesso de <?= htmlspecialchars($admin['name']) ?>? A conta e as vendas dela continuam existindo."
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(csrf_token()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="remove_admin"
                >

                <input
                    type="hidden"
                    name="membership_id"
                    value="<?= (int) $admin['membership_id'] ?>"
                >

                <button
                    type="submit"
                    class="panel-button danger"
                >
                    Remover
                </button>

            </form>

        </div>

    <?php endforeach; ?>


    <form
        method="POST"
        autocomplete="off"
        style="margin-top: 18px;"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrf_token()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="add_admin"
        >

        <div class="panel-fields">

            <div class="panel-field">

                <label for="adminWhatsapp">
                    WhatsApp (com DDD)
                </label>

                <input
                    type="tel"
                    id="adminWhatsapp"
                    name="admin_whatsapp"
                    placeholder="(61) 99999-8888"
                    maxlength="20"
                    required
                >

                <small>
                    Se a pessoa já tem conta na plataforma, só ganha o acesso
                    e continua com a senha dela.
                </small>

            </div>

            <div class="panel-field">

                <label for="adminName">
                    Nome
                </label>

                <input
                    type="text"
                    id="adminName"
                    name="admin_name"
                    maxlength="100"
                >

                <small>
                    Só para conta nova.
                </small>

            </div>

            <div class="panel-field">

                <label for="adminPassword">
                    Senha
                </label>

                <input
                    type="text"
                    id="adminPassword"
                    name="admin_password"
                    autocomplete="new-password"
                >

                <small>
                    Só para conta nova, 6 caracteres ou mais. Anote para passar à pessoa.
                </small>

            </div>

        </div>

        <button
            type="submit"
            class="panel-button primary"
        >
            Adicionar administrador
        </button>

        <small
            class="panel-card-meta"
            style="display: block; margin-top: 6px;"
        >
            Ou crie o acesso você mesmo, definindo a senha.
        </small>

    </form>

</section>


<script>

// Confirmação antes de remover.
document
    .querySelectorAll('form[data-confirm]')
    .forEach(form => {

        form.addEventListener(
            'submit',
            event => {

                if (!confirm(form.dataset.confirm)) {

                    event.preventDefault();

                }

            }
        );

    });

</script>
