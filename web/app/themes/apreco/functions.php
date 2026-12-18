<?php

/**
 * Tema A.preço — filho do Twenty Twenty-Five.
 *
 * Só três coisas acontecem aqui: as fontes do site são enfileiradas, os tokens
 * das partes do tema viram URL, e o parent theme é carregado pelo próprio core
 * (herança de tema filho — não precisa de enqueue manual, o estilo vem todo do
 * theme.json).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Raiz da landing do A.preço.
 *
 * 🔴 Nunca monte esse link com caminho relativo puro. Em produção o blog vive
 * em /blog do mesmo domínio, então `/` funcionaria — mas em desenvolvimento o
 * WordPress É a raiz, e todo link para a landing cairia num 404 do próprio
 * WordPress. `APRECO_APP_URL` deixa os dois ambientes testáveis com o mesmo
 * markup: vazio em produção, apontando para a landing local em dev.
 */
function apreco_url_do_app(): string
{
    $url = defined('APRECO_APP_URL') ? (string) APRECO_APP_URL : '';

    return rtrim($url, '/');
}

/**
 * A conta do leitor na barra: "Criar conta" sem login, nome + "Sair" com.
 *
 * Sem login vai para o CADASTRO, não para o login — quem já tem conta acha o
 * "Acessar" na própria tela de cadastro. Some enquanto o cadastro estiver
 * fechado (sem APRECO_RESEND_CHAVE o entrypoint não abre), para não oferecer
 * uma porta que dá em "cadastro desativado".
 *
 * ⚠️ Depende de a página NÃO ser cacheada por usuário: hoje nada cacheia o HTML
 * do blog (nem o Worker, nem a origem). Um cache de página na frente serviria a
 * barra de um leitor para o outro.
 */
function apreco_conta_na_barra(): string
{
    if (is_user_logged_in()) {
        return sprintf(
            '<span class="apreco-conta"><span class="apreco-conta-nome">%s</span><a class="apreco-conta-sair" href="%s">Sair</a></span>',
            esc_html(wp_get_current_user()->display_name),
            esc_url(wp_logout_url(home_url('/')))
        );
    }

    if (!get_option('users_can_register')) {
        return '';
    }

    return sprintf('<a class="apreco-conta-criar" href="%s">Criar conta</a>', esc_url(wp_registration_url()));
}

/**
 * Tokens nas partes do tema.
 *
 * As partes são HTML estático (`parts/*.html`), e HTML estático não chama PHP.
 * O token resolve isso sem transformar o tema num tema PHP inteiro: uma
 * substituição no bloco já renderizado, com a URL vindo de uma fonte só.
 *
 * `str_contains` antes do `strtr` porque este filtro roda em TODO bloco de
 * TODA página — e a esmagadora maioria não tem token nenhum.
 */
add_filter('render_block', function ($html) {
    if (!is_string($html) || !str_contains($html, '{{')) {
        return $html;
    }

    return strtr($html, [
        '{{CONTA}}' => str_contains($html, '{{CONTA}}') ? apreco_conta_na_barra() : '',
        '{{APP_URL}}' => apreco_url_do_app(),
        '{{BLOG_URL}}' => home_url('/'),
        '{{ANO}}' => wp_date('Y'),
    ]);
});

/**
 * Fontes — as mesmas da landing, para o blog não parecer outro site.
 *
 * Vêm do Google Fonts, como na landing. É uma dependência de terceiro no
 * caminho de render: se ela cair, o fallback do theme.json (system-ui e
 * ui-monospace) assume e a página continua legível.
 */
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style(
        'apreco-fontes',
        'https://fonts.googleapis.com/css2'
            . '?family=Baloo+2:wght@600;700;800'
            . '&family=Plus+Jakarta+Sans:wght@400;500;600;700;800'
            . '&display=swap',
        [],
        null
    );
});

/**
 * Favicon.
 *
 * O WordPress só emite `<link rel="icon">` quando existe um Site Icon no
 * banco. Sem ele o navegador cai no fallback `/favicon.ico` — que é a RAIZ do
 * domínio, ou seja a landing, que não tem esse arquivo. Resultado: 404 no
 * console de toda página do blog, medido no navegador.
 *
 * Reaproveita o `favicon.svg` da landing pela mesma URL declarada do resto do
 * tema, em vez de caminho relativo: em desenvolvimento a raiz é o próprio
 * WordPress e o arquivo não existe lá.
 */
$apreco_favicon = function (): void {
    // Site Icon definido no painel já emite os links dele — não duplicar.
    if (has_site_icon()) {
        return;
    }

    printf(
        '<link rel="icon" href="%s/favicon.svg" type="image/svg+xml">' . "\n",
        esc_url(apreco_url_do_app())
    );
};
add_action('wp_head', $apreco_favicon, 1);
// O wp-admin não dispara wp_head: sem isto, 404 de /favicon.ico em todo o painel (medido em produção).
add_action('admin_head', $apreco_favicon, 1);

add_filter('wp_resource_hints', function (array $urls, string $relation): array {
    if ($relation === 'preconnect') {
        $urls[] = 'https://fonts.googleapis.com';
        $urls[] = ['href' => 'https://fonts.gstatic.com', 'crossorigin' => ''];
    }

    return $urls;
}, 10, 2);

/**
 * Título da 404 em português.
 *
 * O Rank Math usa o próprio modelo de título da 404 ("Page Not Found"), que
 * não vem traduzido. Mesmo texto da 404 da landing (public/404.html).
 */
add_filter('rank_math/frontend/title', function (string $titulo): string {
    return is_404() ? 'Página não encontrada | A.preço' : $titulo;
});
