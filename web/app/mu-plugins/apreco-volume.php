<?php

/*
Plugin Name:  A.preço — URLs de código que mora no volume
Description:  Conserta a URL de assets de quem calcula o próprio endereço pelo caminho real do arquivo.
Version:      1.0.0
License:      Proprietary
*/

/**
 * 🔴 `web/app/plugins` é symlink para `/data/plugins` (§4.18 do playbook), e o
 * PHP resolve `__DIR__` pelo caminho REAL. O core lida com isso
 * (`wp_register_plugin_realpath`), mas quem monta a URL sozinho não.
 *
 * Medido em produção, no editor de posts: o CMB2 que o Rank Math vendoriza
 * pedia `/blog/wp/data/plugins/seo-by-rank-math/vendor/cmb2/.../cmb2.min.css`
 * — 404 no CSS e no JS dos campos do Rank Math. O caminho `/data/plugins/...`
 * não começa com `WP_PLUGIN_DIR`, e o fallback dele cola o caminho de disco no
 * `site_url()`.
 *
 * Recalcula a partir do caminho real, sem depender de como o CMB2 errou.
 */
add_filter('cmb2_meta_box_url', function (string $url): string {
    $real = wp_normalize_path((string) realpath(WP_PLUGIN_DIR));
    $dir = wp_normalize_path(cmb2_dir());

    if ($real === '' || !str_starts_with($dir, $real . '/')) {
        return $url;
    }

    return trailingslashit(plugins_url(substr($dir, strlen($real))));
});
