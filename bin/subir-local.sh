#!/usr/bin/env bash
#
# Sobe o blog em container local, o mais parecido possível com o Railway.
#
#   bin/subir-local.sh          # builda e sobe em http://localhost:8080
#   bin/subir-local.sh --limpo  # apaga o volume antes: volta ao primeiro boot
#
# Por que container e não `php -S`: os bugs mais caros desta imagem não
# aparecem no servidor embutido do PHP. Os dois MPMs do Apache, o Composer
# desabilitando plugins como root, o volume que não está montado, o pacote de
# idioma baixado no build — nada disso existe fora do container. `php -S` testa
# o tema; o container testa o deploy.
#
# ⚠️ As salts aqui são de DESENVOLVIMENTO e estão no arquivo de propósito, para
# o comando ser copiável. Nada nesta lista pode aparecer no Railway.

set -euo pipefail

IMAGEM=apreco-blog:local
VOLUME=apreco-blog-dados
PORTA="${PORTA:-8080}"
# Com a landing rodando na frente (cf dev, BLOG_ORIGEM no .dev.vars), o blog é servido em /blog dela:
#   PORTA=8090 WP_HOME=http://localhost:5173/blog bin/subir-local.sh
# — o mesmo contrato de produção: o Worker tira o /blog e o application.php reconstrói.
HOME_PUBLICO="${WP_HOME:-http://localhost:${PORTA}}"
raiz=$(cd "$(dirname "$0")/.." && pwd)

if [ "${1:-}" = "--limpo" ]; then
    echo "removendo o volume $VOLUME — o banco vai junto"
    docker rm -f apreco-blog >/dev/null 2>&1 || true
    docker volume rm "$VOLUME" >/dev/null 2>&1 || true
fi

echo "buildando ${IMAGEM}..."
docker build -q -t "$IMAGEM" "$raiz" >/dev/null

docker rm -f apreco-blog >/dev/null 2>&1 || true

# O volume é nomeado, não bind mount: é o que faz o teste de persistência valer
# alguma coisa. Derrubar o container e subir de novo tem que preservar o banco,
# igual a um redeploy no Railway.
docker volume create "$VOLUME" >/dev/null

echo "subindo…"
docker run -d --name apreco-blog \
    -p "${PORTA}:${PORTA}" \
    -v "${VOLUME}:/data" \
    -e PORT="$PORTA" \
    -e DB_ENGINE=sqlite \
    -e DB_DIR=/data/database/ \
    -e WP_ENV=development \
    -e WP_HOME="$HOME_PUBLICO" \
    -e WP_SITEURL="$HOME_PUBLICO/wp" \
    -e APRECO_LOCALE=pt_BR \
    -e APRECO_TIMEZONE=America/Sao_Paulo \
    -e APRECO_PROVISIONAR=1 \
    -e APRECO_RESEND_CHAVE=re_falsa_so_para_ligar_as_contas_no_local \
    -e APRECO_EMAIL_REMETENTE=nao-responda@example.com \
    -e APRECO_TITULO='A.preço (local)' \
    -e APRECO_ADMIN_USER=pedro \
    -e APRECO_ADMIN_SENHA=local-so-para-desenvolvimento \
    -e APRECO_ADMIN_EMAIL=dev@example.com \
    -e AUTH_KEY=dev-auth-key \
    -e SECURE_AUTH_KEY=dev-secure-auth-key \
    -e LOGGED_IN_KEY=dev-logged-in-key \
    -e NONCE_KEY=dev-nonce-key \
    -e AUTH_SALT=dev-auth-salt \
    -e SECURE_AUTH_SALT=dev-secure-auth-salt \
    -e LOGGED_IN_SALT=dev-logged-in-salt \
    -e NONCE_SALT=dev-nonce-salt \
    "$IMAGEM" >/dev/null

printf 'esperando responder'
for _ in $(seq 1 60); do
    if [ "$(curl -sI --max-time 3 -o /dev/null -w '%{http_code}' "http://localhost:${PORTA}/" || true)" = "200" ]; then
        echo
        echo
        echo "  http://localhost:${PORTA}/            o blog"
        echo "  http://localhost:${PORTA}/wp/wp-admin  painel (pedro / local-so-para-desenvolvimento)"
        echo
        echo "  bin/verificar-blog.sh http://localhost:${PORTA} pt-BR noindex"
        echo "  docker logs -f apreco-blog"
        echo
        exit 0
    fi
    printf '.'
    sleep 2
done

echo
echo "não respondeu. Log:"
docker logs --tail 30 apreco-blog
exit 1
