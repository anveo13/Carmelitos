#!/usr/bin/env bash
# Publica o Carmelito's na VPS da 2N (substitui o "Deploy HEAD Commit" do cPanel da Turbo Cloud).
# Uso (no Git Bash, dentro desta pasta):
#   ./deploy.sh                                    publica o último commit
#   ./deploy.sh database/migrations/ARQUIVO.sql    roda esse SQL no banco ANTES de publicar
# Publica só o que está commitado. O config/database.php do servidor (senha do banco) não é tocado.
set -euo pipefail

SERVIDOR=root@187.77.225.166
CHAVE=~/.ssh/2n-vps
PASTA=/opt/2n/carmelitos

if [ -n "$(git status --porcelain -- admin api assets config conta painel paroquia site vendedor index.php)" ]; then
    echo "Há mudanças sem commit em admin/api/assets/config/conta/painel/paroquia/site/vendedor/index.php. Faça o commit antes."
    exit 1
fi

# 1) Backup do banco e, se pedido, o SQL novo (antes do código, para não dar erro 500 por coluna que falta)
ssh -i $CHAVE $SERVIDOR "cd /opt/2n/infra && docker compose exec -T mariadb sh -c 'mariadb-dump -uroot -p\"\$MARIADB_ROOT_PASSWORD\" carmelitos' | gzip > /opt/2n/backups/carmelitos-antes-deploy-\$(date +%F-%H%M).sql.gz"
if [ $# -ge 1 ]; then
    echo "Rodando $1 no banco..."
    ssh -i $CHAVE $SERVIDOR "cd /opt/2n/infra && docker compose exec -T mariadb sh -c 'mariadb -uroot -p\"\$MARIADB_ROOT_PASSWORD\" carmelitos'" < "$1"
fi

# 2) Código do último commit
git archive --format=tar HEAD admin api assets config conta painel paroquia site vendedor index.php \
    | ssh -i $CHAVE $SERVIDOR "tar xf - -C $PASTA && chown -R root:82 $PASTA && chmod -R g+rX $PASTA"

echo "Publicado: $(git log -1 --format='%h %s')"
curl -s -o /dev/null -w "Site respondeu: %{http_code}\n" https://carmelitos.com.br/
