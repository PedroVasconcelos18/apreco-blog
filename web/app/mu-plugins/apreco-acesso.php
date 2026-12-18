<?php

/*
Plugin Name:  A.preço — telas de acesso
Description:  Veste o wp-login.php com a identidade do A.preço: cadastro, login, senha.
Version:      1.0.0
License:      Proprietary
*/

/**
 * O `wp-login.php` NÃO passa pelo tema (§4.17 do playbook).
 *
 * Ele é um arquivo do core, com CSS próprio, e ignora o `theme.json` inteiro.
 * Sem isto o blog fica com a cara do A.preço e o cadastro continua cinza, com
 * o "W" do WordPress e botão azul — a primeira coisa que um leitor vê quando
 * decide comentar.
 *
 * São quatro telas no mesmo arquivo, e todas herdam daqui: login, cadastro,
 * "perdi a senha" e "definir senha". Vestir uma veste as quatro.
 *
 * Os valores são os do `public/style.css` da landing — copiados, não
 * aproximados. Aqui não dá para usar as variáveis do `theme.json`: elas são
 * emitidas junto com as global styles, que não carregam nesta página.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * O selo do A.preço — o mesmo desenho do `favicon.svg` da landing.
 *
 * Vai como data URI porque o `#login h1 a` do core é um `background-image`, e
 * um arquivo solto seria o único asset do projeto — o tema inteiro é sem build.
 */
function apreco_acesso_simbolo(): string
{
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 38 38">'
        . '<rect width="38" height="38" rx="11" fill="#6C2BEB"/>'
        . '<text x="19" y="29" text-anchor="middle" font-family="Trebuchet MS,sans-serif" font-weight="800" font-size="25" fill="#fff">A</text>'
        . '<circle cx="29.5" cy="29.5" r="3.5" fill="#FF6B4A"/></svg>';

    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

/**
 * As mesmas fontes do resto do site. Sem isto a tela cai em system-ui e
 * destoa de tudo — e é a única página em que o leitor digita a senha, ou seja,
 * a que menos pode parecer de outro site.
 */
add_action('login_enqueue_scripts', function (): void {
    wp_enqueue_style(
        'apreco-acesso-fontes',
        'https://fonts.googleapis.com/css2'
            . '?family=Baloo+2:wght@700;800'
            . '&family=Plus+Jakarta+Sans:wght@500;600;700'
            . '&display=swap',
        [],
        null
    );

    $simbolo = apreco_acesso_simbolo();

    $css = <<<'CSS'
body.login {
    background: #FBF8FC;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    font-weight: 500;
    color: #1C1427;
}
#login { width: 340px; padding: 7% 0 4%; }

/* O selo, no lugar do "W" do WordPress. */
#login h1 a {
    background-size: 52px 52px;
    width: 52px;
    height: 52px;
    margin: 0 auto 14px;
}

/* A marca, em texto — o mesmo wordmark do cabeçalho do blog. */
.apreco-acesso-marca {
    text-align: center;
    font-family: 'Baloo 2', system-ui, sans-serif;
    font-weight: 800;
    font-size: 27px;
    line-height: 1;
    letter-spacing: -0.3px;
    color: #1C1427;
    margin-bottom: 6px;
}
.apreco-acesso-marca span { color: #FF6B4A; }
.apreco-acesso-linha {
    text-align: center;
    font-size: 14px;
    color: #6B6178;
    margin: 0 0 22px;
}

/* O formulário como cartão, igual aos da landing. */
.login form {
    background: #FFFFFF;
    border: 1px solid #ECE5F3;
    border-radius: 20px;
    box-shadow: 0 1px 2px rgba(28,20,39,.05), 0 14px 40px -22px rgba(76,26,174,.45);
    padding: 26px 24px;
    margin-top: 0;
}
.login label, .login form .forgetmenot label {
    color: #6B6178;
    font-size: 13px;
    font-weight: 600;
}
.login form .input,
.login input[type="text"],
.login input[type="password"],
.login input[type="email"] {
    background: #F3ECFC;
    border: 1.5px solid transparent;
    border-radius: 12px;
    color: #1C1427;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    font-size: 15px;
    padding: 10px 12px;
    box-shadow: none;
}
.login form .input:focus,
.login input[type="text"]:focus,
.login input[type="password"]:focus,
.login input[type="email"]:focus {
    border-color: #6C2BEB;
    outline: 3px solid #EFE4FD;
    outline-offset: 0;
    box-shadow: none;
}
.login .button.wp-hide-pw { color: #6B6178; }
.login .button.wp-hide-pw:hover { color: #1C1427; }

/* O botão primário da landing: coral, texto branco. */
.login .button-primary {
    background: #E2472A;
    border: none;
    border-radius: 14px;
    color: #FFFFFF;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    font-weight: 700;
    font-size: 15px;
    padding: 10px 22px;
    height: auto;
    text-shadow: none;
    box-shadow: none;
}
.login .button-primary:hover, .login .button-primary:focus { background: #C93A1E; color: #FFFFFF; }

/* Avisos e erros. */
.login .message, .login .notice, .login #login_error {
    background: #FFFFFF;
    border: 1px solid #ECE5F3;
    border-left: 3px solid #6C2BEB;
    border-radius: 12px;
    color: #1C1427;
    box-shadow: none;
}
.login #login_error { border-left-color: #D93A3F; }

/* Links de rodapé. */
.login #nav, .login #backtoblog { padding: 14px 0 0; text-align: center; }
.login #nav a, .login #backtoblog a { color: #5B21C4; font-size: 13px; font-weight: 600; }
.login #nav a:hover, .login #backtoblog a:hover { color: #1C1427; }
.login .privacy-policy-page-link a { color: #6B6178; }

/* Medidor de força da senha, na paleta. */
.login #pass-strength-result {
    background: #FFFFFF;
    border: 1px solid #ECE5F3;
    border-radius: 12px;
    color: #1C1427;
}
.login #pass-strength-result.short  { border-color: #D93A3F; }
.login #pass-strength-result.bad    { border-color: #E8A317; }
.login #pass-strength-result.good   { border-color: #6C2BEB; }
.login #pass-strength-result.strong { border-color: #1B8F5E; }

.login input[type="checkbox"] { accent-color: #6C2BEB; }
.login input[type="checkbox"]:focus { border-color: #6C2BEB; box-shadow: 0 0 0 3px #EFE4FD; }

/* O seletor de idioma sai: o site é pt_BR, e a escolha aqui só confunde. */
.login .language-switcher { display: none; }
CSS;

    wp_add_inline_style('apreco-acesso-fontes', $css);
    wp_add_inline_style(
        'apreco-acesso-fontes',
        sprintf('#login h1 a { background-image: url("%s"); }', $simbolo)
    );
});

/**
 * Favicon nas telas de acesso.
 *
 * 🔴 O `wp-login.php` NÃO dispara `wp_head` — ele tem o `login_head`. Então o
 * ícone que o tema declara não vale aqui, e o navegador cai no `/favicon.ico`
 * da raiz do domínio, que é a landing e não tem esse arquivo: 404 no console
 * de toda tela de acesso.
 */
add_action('login_head', function (): void {
    $app = defined('APRECO_APP_URL') ? rtrim((string) APRECO_APP_URL, '/') : '';

    printf('<link rel="icon" href="%s/favicon.svg" type="image/svg+xml">' . "\n", esc_url($app));
});

/**
 * O logo aponta para a landing, não para o wordpress.org — link para fora do
 * site, na página em que o leitor está prestes a digitar uma senha.
 */
add_filter('login_headerurl', function () {
    return defined('APRECO_APP_URL') && APRECO_APP_URL !== '' ? APRECO_APP_URL : home_url('/');
});

add_filter('login_headertext', fn () => 'A.preço');

/**
 * Marca e uma linha que diz onde a pessoa está.
 *
 * Cada ação tem a sua: quem chega em "definir senha" vindo do e-mail não está
 * fazendo a mesma coisa que quem clicou em "cadastre-se".
 */
add_filter('login_message', function (string $mensagem): string {
    $acao = $_GET['action'] ?? 'login';

    $linhas = [
        'register' => 'Crie sua conta para comentar e curtir.',
        'lostpassword' => 'Informe seu e-mail para receber o link de acesso.',
        'rp' => 'Escolha uma senha para entrar.',
        'resetpass' => 'Escolha uma senha para entrar.',
        'login' => 'Entre para comentar e curtir.',
    ];

    $linha = $linhas[$acao] ?? $linhas['login'];

    // O core mostra "Cadastre-se nesse site" acima do formulário — a mesma
    // frase da linha acima, em caixa de aviso. Sai só ele.
    //
    // ⚠️ No WordPress 7.0 isto é `<div class="notice notice-info message
    // register">`, não o `<p class="message register">` das versões antigas.
    // Casar as duas formas, pela classe e não pela posição.
    $mensagem = preg_replace(
        '#<(p|div)[^>]*class="[^"]*\bmessage register\b[^"]*"[^>]*>.*?</\1>\s*#s',
        '',
        $mensagem
    );

    return '<div class="apreco-acesso-marca">A<span>.</span>preço</div>'
        . '<p class="apreco-acesso-linha">' . esc_html($linha) . '</p>'
        . $mensagem;
});

/**
 * Título da aba sem "‹ … — WordPress" pendurado.
 */
add_filter('login_title', fn ($titulo) => 'Acesso — A.preço');

/**
 * No post: "Entrar" e "Criar conta", no lugar do "Você precisa fazer o login"
 * do core — que só oferece o login, a quem ainda não tem conta.
 *
 * Só aparece com `comment_registration` ligado, ou seja, quando o entrypoint
 * já abriu o cadastro (existe APRECO_RESEND_CHAVE). O login volta para o post
 * pelo `redirect_to`. O cadastro NÃO leva `redirect_to`: no core ele pula a
 * tela "confira seu e-mail", e o leitor cairia no post sem saber que precisa
 * abrir o e-mail para definir a senha.
 *
 * A frase inteira é trocada, não recortada: o texto do core é traduzido e muda
 * entre versões, e um `str_replace` quebraria calado numa atualização.
 */
add_filter('comment_form_defaults', function (array $padroes): array {
    $post = (string) get_permalink();

    $padroes['must_log_in'] = sprintf(
        '<div class="must-log-in apreco-entrar"><p>Entre para comentar e curtir. É grátis e só pede um e-mail.</p>'
            . '<p class="apreco-entrar-acoes"><a class="apreco-entrar-criar" href="%s">Criar conta</a>'
            . '<a class="apreco-entrar-login" href="%s">Entrar</a></p></div>',
        esc_url(wp_registration_url()),
        esc_url(wp_login_url($post))
    );

    return $padroes;
});

/**
 * ─────────────────────────────────────────────────────────────────────────────
 * O leitor nunca vê o wp-admin.
 *
 * 🔴 O padrão do WordPress joga QUALQUER usuário autenticado no painel. Sem
 * `redirect_to`, um assinante recém-cadastrado cai em `wp-admin/profile.php` —
 * uma tela de administração do WordPress, em cima de um blog que ele só queria
 * comentar. Foi o que aconteceu no primeiro cadastro de verdade.
 *
 * São QUATRO portas, e fechar só a primeira não resolve: o redirecionamento do
 * login, a URL digitada à mão, a barra preta no topo do site, e a tela de
 * perfil. Abaixo, uma por uma.
 *
 * A linha de corte é `edit_posts`: assinante não tem, autor e acima têm. Não
 * uso `is_admin()` como papel nem lista de nomes — capacidade é o que o
 * WordPress usa para decidir tudo o mais.
 * ─────────────────────────────────────────────────────────────────────────────
 */

function apreco_acesso_e_leitor(): bool
{
    return is_user_logged_in() && !current_user_can('edit_posts');
}

/**
 * 1. Depois do login, vai para o blog — não para o painel.
 *
 * Um `redirect_to` pedido explicitamente continua valendo: é o que faz o
 * "Curtir" deslogado levar ao login e VOLTAR para o post. Só é descartado
 * quando aponta para dentro do wp-admin, que é o caso que estamos consertando.
 */
add_filter('login_redirect', function ($destino, $pedido, $usuario) {
    if (!$usuario instanceof WP_User || user_can($usuario, 'edit_posts')) {
        return $destino;
    }

    if (is_string($pedido) && $pedido !== '' && !str_contains($pedido, '/wp-admin')) {
        return $pedido;
    }

    return home_url('/');
}, 10, 3);

/**
 * 2. A URL digitada à mão.
 *
 * Sem isto, o item 1 é decoração: basta escrever /wp-admin para entrar.
 *
 * ⚠️ `admin-ajax.php` fica de fora. Ele mora dentro de wp-admin mas é o
 * endpoint que o FRONTEND usa — barrá-lo quebraria funcionalidade de leitor
 * sem que nada indicasse o motivo.
 */
add_action('admin_init', function (): void {
    if (!apreco_acesso_e_leitor() || wp_doing_ajax()) {
        return;
    }

    wp_safe_redirect(home_url('/'));
    exit;
});

/**
 * 3. A barra preta do WordPress no topo do site.
 *
 * Para quem não administra nada, ela só entrega que o site é WordPress e
 * oferece atalhos para telas que o item 2 acabou de fechar.
 */
add_filter('show_admin_bar', function ($mostrar) {
    return apreco_acesso_e_leitor() ? false : $mostrar;
});

/**
 * 4. O perfil, que é o destino mais provável de um link antigo.
 *
 * ⚠️ Consequência assumida: o leitor não troca a própria senha logado, porque
 * essa tela é a de perfil. O caminho passa a ser "Perdeu a senha?", que manda
 * o link por e-mail e funciona. É a troca que o pedido implica — não mostrar
 * tela de administração a quem não administra.
 */
add_filter('edit_profile_url', function ($url) {
    return apreco_acesso_e_leitor() ? home_url('/') : $url;
});

/**
 * 5. "Conectado como X. Edite seu perfil. Sair?" — sai o meio.
 *
 * O core monta essa linha no formulário de comentário com um link para o
 * perfil. Depois do item 4 esse link é um BECO: leva ao `profile.php`, que
 * devolve o leitor para o blog. Oferecer um caminho que não vai a lugar nenhum
 * é pior do que não oferecer.
 *
 * Substituo a linha inteira em vez de recortar pedaço dela: o texto do core é
 * traduzido e muda entre versões, então qualquer tentativa de remover por
 * `str_replace` ou regex quebraria calada numa atualização — foi exatamente o
 * que aconteceu com o aviso do cadastro. Montando o markup aqui, o que aparece
 * é o que está escrito neste arquivo.
 *
 * "Sair" fica: deslogar é coisa legítima de leitor.
 */
add_filter('comment_form_logged_in', function ($padrao, $comentarista, $identidade) {
    if (current_user_can('edit_posts')) {
        return $padrao;
    }

    return sprintf(
        '<p class="logged-in-as">Conectado como <strong>%s</strong>. <a href="%s">Sair</a></p>',
        esc_html($identidade),
        esc_url(wp_logout_url(get_permalink()))
    );
}, 10, 3);
