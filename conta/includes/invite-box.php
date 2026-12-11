<?php

/*
|--------------------------------------------------------------------------
| LINK RECÉM-CRIADO (convite ou redefinição de senha)
|--------------------------------------------------------------------------
|
| Mostra uma vez só o link guardado por invite_flash(), com
| os botões de copiar e de mandar pelo WhatsApp.
|
*/

$inviteBox = $_SESSION['flash_invite'] ?? null;

unset($_SESSION['flash_invite']);

?>

<?php if ($inviteBox !== null): ?>

    <div
        class="invite-box"
        style="
            margin-bottom: 20px;
            padding: 16px;
            border: 2px solid #02511F;
            border-radius: 14px;
            background: #f1f8f3;
            font-size: 14px;
            color: #183b28;
        "
    >

        <strong style="display: block; margin-bottom: 4px; font-size: 15px;">
            🔗 <?= htmlspecialchars($inviteBox['title']) ?>
        </strong>

        <span style="display: block; margin-bottom: 10px; color: #5d6b63; font-size: 13px;">
            Copie agora: por segurança, este link não aparece de novo.
            Ele só funciona uma vez.
        </span>

        <input
            type="text"
            id="inviteBoxUrl"
            value="<?= htmlspecialchars($inviteBox['url']) ?>"
            readonly
            onclick="this.select()"
            style="
                width: 100%;
                height: 44px;
                box-sizing: border-box;
                padding: 0 12px;
                border: 1px solid #c9d8ce;
                border-radius: 9px;
                background: #fff;
                font-size: 13px;
            "
        >

        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px;">

            <a
                href="https://wa.me/?text=<?= rawurlencode($inviteBox['message']) ?>"
                target="_blank"
                rel="noopener"
                style="
                    display: inline-flex;
                    align-items: center;
                    min-height: 40px;
                    padding: 0 14px;
                    border-radius: 9px;
                    background: #25D366;
                    color: #fff;
                    font-size: 13px;
                    font-weight: 800;
                    text-decoration: none;
                "
            >
                Mandar pelo WhatsApp
            </a>

            <button
                type="button"
                id="inviteBoxCopy"
                style="
                    min-height: 40px;
                    padding: 0 14px;
                    border: 0;
                    border-radius: 9px;
                    background: #02511F;
                    color: #fff;
                    font-size: 13px;
                    font-weight: 800;
                    cursor: pointer;
                "
            >
                Copiar link
            </button>

        </div>

    </div>

    <script>

    document
        .getElementById('inviteBoxCopy')
        .addEventListener(
            'click',
            async event => {

                const input =
                    document.getElementById('inviteBoxUrl');

                try {

                    await navigator.clipboard.writeText(input.value);

                } catch (error) {

                    // Navegador sem permissão: seleciona para copiar à mão.
                    input.select();

                    document.execCommand('copy');

                }

                event.target.textContent = 'Copiado ✓';

            }
        );

    </script>

<?php endif; ?>
