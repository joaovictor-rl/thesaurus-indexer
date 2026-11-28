<?php

if (!defined('ABSPATH')) {
    exit;
}

// botão "Sugerir termos com IA" dentro da tela de edição do item no Tainacan.
// Ele só abre as sugestões daquele item em outra aba: não mexe no formulário aberto,
// para não haver conflito entre o que o plugin aplica e o que o formulário guarda
add_action('tainacan-register-admin-hooks', function () {
    if (function_exists('tainacan_register_admin_hook')) {
        tainacan_register_admin_hook('item', 'thindex_botao_na_ficha', 'begin-left');
    }
});

function thindex_botao_na_ficha()
{
    $base = add_query_arg('_wpnonce', wp_create_nonce('thindex_ficha'), thindex_url());
    ob_start();
    ?>
    <div class="field" id="thindex-ficha" data-base="<?php echo esc_url($base); ?>">
        <a class="button is-secondary" id="thindex-ficha-link" href="<?php echo esc_url(thindex_url()); ?>" target="_blank" rel="noopener">
            <?php esc_html_e('Suggest terms with AI', 'thesaurus-indexer-for-tainacan'); ?>
        </a>
        <p class="help"><?php esc_html_e('Opens the suggestions for this item in a new tab. Save the item first, so the AI reads the latest text.', 'thesaurus-indexer-for-tainacan'); ?></p>
    </div>
    <?php
    return ob_get_clean();
}

// o formulário do Tainacan é uma aplicação em JavaScript: o número da coleção e do item só existe
// no endereço da página (#/collections/12/items/34/edit), então um script curto completa o link
add_action('admin_enqueue_scripts', function () {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- só identifica a tela do Tainacan
    if (sanitize_key($_GET['page'] ?? '') !== 'tainacan_admin') {
        return;
    }
    wp_register_script('thindex-ficha', false, [], '0.4.0', true);
    wp_enqueue_script('thindex-ficha');
    wp_add_inline_script('thindex-ficha', <<<'JS'
(function () {
    function atualizar() {
        var caixa = document.getElementById('thindex-ficha');
        var link = document.getElementById('thindex-ficha-link');
        var partes = window.location.hash.match(/collections\/(\d+)\/items\/(\d+)\/edit/);
        if (!caixa || !link) {
            return;
        }
        if (!partes) {
            caixa.style.display = 'none';
            return;
        }
        caixa.style.display = '';
        var url = new URL(caixa.getAttribute('data-base'), window.location.href);
        url.searchParams.set('colecao', partes[1]);
        url.searchParams.set('item', partes[2]);
        link.href = url.toString();
    }
    window.addEventListener('hashchange', atualizar);
    // o formulário é montado depois do carregamento da página; observa até a caixa aparecer
    new MutationObserver(atualizar).observe(document.body, { childList: true, subtree: true });
    atualizar();
})();
JS
    );
});
