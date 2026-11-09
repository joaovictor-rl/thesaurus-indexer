<?php

if (!defined('ABSPATH')) {
    exit;
}

// aparece no menu lateral do Tainacan, no grupo "Outros", que é onde o Tainacan recomenda pôr páginas de extensões
add_action('admin_menu', function () {
    $icone = '<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" width="1em" height="1em" viewBox="0 0 24 24">'
        . '<path d="M21.4 11.6l-9-9A2 2 0 0 0 11 2H4a2 2 0 0 0-2 2v7c0 .5.2 1 .6 1.4l9 9a2 2 0 0 0 2.8 0l7-7a2 2 0 0 0 0-2.8zM6.5 8A1.5 1.5 0 1 1 8 6.5 1.5 1.5 0 0 1 6.5 8z"/></svg>';
    $rotulo = '<span class="icon" aria-hidden="true">' . $icone . '</span><span class="menu-text">' . esc_html__('Thesaurus Indexer', 'thesaurus-indexer-for-tainacan') . '</span>';
    add_submenu_page('tainacan_other_links', __('Thesaurus Indexer', 'thesaurus-indexer-for-tainacan'), $rotulo, 'edit_posts', 'itbci', 'itbci_tela');
}, 20);

add_action('admin_post_itbci_aplicar', 'itbci_aplicar');

// parâmetros de navegação da página: só são lidos e viram números; a ação que grava dados (aplicar) usa nonce
function itbci_parametro($nome, $padrao = 0)
{
    return isset($_GET[$nome]) ? absint($_GET[$nome]) : $padrao; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

function itbci_url($parametros = [])
{
    return add_query_arg($parametros, admin_url('admin.php?page=itbci'));
}

function itbci_tela()
{
    $colecao = itbci_parametro('colecao');
    $item = itbci_parametro('item');

    echo '<div class="wrap"><h1>' . esc_html__('Thesaurus Indexer', 'thesaurus-indexer-for-tainacan') . '</h1>';
    echo '<p>' . esc_html__('Suggests descriptors from the Brazilian Thesaurus of Information Science (TBCI) based on the title and description of each item.', 'thesaurus-indexer-for-tainacan') . '</p>';

    $aplicados = itbci_parametro('aplicados', null);
    if ($aplicados !== null) {
        /* translators: %d: number of terms applied */
        $mensagem = sprintf(_n('%d term applied to the item.', '%d terms applied to the item.', $aplicados, 'thesaurus-indexer-for-tainacan'), $aplicados);
        echo '<div class="notice notice-success"><p>' . esc_html($mensagem) . '</p></div>';
    }

    itbci_escolher_colecao($colecao);

    if ($item && $colecao) {
        itbci_sugestoes($colecao, $item);
    } elseif ($colecao) {
        itbci_lista_itens($colecao);
    }

    echo '</div>';
}

function itbci_escolher_colecao($atual)
{
    $colecoes = get_posts(['post_type' => 'tainacan-collection', 'post_status' => 'any', 'numberposts' => -1]);
    if (!$colecoes) {
        echo '<p>' . esc_html__('No Tainacan collection found. Is Tainacan active?', 'thesaurus-indexer-for-tainacan') . '</p>';
        return;
    }
    ?>
    <form method="get">
        <input type="hidden" name="page" value="itbci">
        <label for="itbci-colecao"><?php esc_html_e('Collection:', 'thesaurus-indexer-for-tainacan'); ?></label>
        <select id="itbci-colecao" name="colecao">
            <?php foreach ($colecoes as $c) : ?>
                <option value="<?php echo esc_attr($c->ID); ?>" <?php selected($atual, $c->ID); ?>><?php echo esc_html($c->post_title); ?></option>
            <?php endforeach; ?>
        </select>
        <?php submit_button(__('Show items', 'thesaurus-indexer-for-tainacan'), 'secondary', '', false); ?>
    </form>
    <?php
}

function itbci_lista_itens($colecao)
{
    $pagina = max(1, itbci_parametro('pg', 1));
    $consulta = new WP_Query([
        'post_type' => itbci_tipo_dos_itens($colecao),
        'post_status' => ['publish', 'private', 'draft'],
        'posts_per_page' => 20,
        'paged' => $pagina,
        'orderby' => 'title',
        'order' => 'ASC',
    ]);

    if (!$consulta->have_posts()) {
        echo '<p>' . esc_html__('This collection has no items.', 'thesaurus-indexer-for-tainacan') . '</p>';
        return;
    }

    printf(
        '<table class="widefat striped" style="margin-top:1em"><thead><tr><th>%s</th><th>%s</th><th></th></tr></thead><tbody>',
        esc_html__('Item', 'thesaurus-indexer-for-tainacan'),
        esc_html__('Current terms', 'thesaurus-indexer-for-tainacan')
    );
    foreach ($consulta->posts as $p) {
        $termos = wp_get_object_terms($p->ID, get_object_taxonomies($p->post_type), ['fields' => 'names']);
        $link = wp_nonce_url(itbci_url(['colecao' => $colecao, 'item' => $p->ID]), 'itbci_sugerir_' . $p->ID);
        printf(
            '<tr><td>%s</td><td>%s</td><td><a class="button" href="%s">%s</a></td></tr>',
            esc_html($p->post_title ?: __('(no title)', 'thesaurus-indexer-for-tainacan')),
            esc_html(is_wp_error($termos) ? '' : implode('; ', $termos)),
            esc_url($link),
            esc_html__('Suggest terms', 'thesaurus-indexer-for-tainacan')
        );
    }
    echo '</tbody></table>';

    echo '<p>' . wp_kses_post(paginate_links(['base' => add_query_arg('pg', '%#%'), 'format' => '', 'current' => $pagina, 'total' => $consulta->max_num_pages])) . '</p>';
}

function itbci_sugestoes($colecao, $item_id)
{
    check_admin_referer('itbci_sugerir_' . $item_id);
    $item = get_post($item_id);
    if (!$item || $item->post_type !== itbci_tipo_dos_itens($colecao)) {
        echo '<p>' . esc_html__('Item not found in this collection.', 'thesaurus-indexer-for-tainacan') . '</p>';
        return;
    }

    $titulo = $item->post_title;
    $resumo = wp_strip_all_tags($item->post_content);
    echo '<h2>' . esc_html($titulo) . '</h2>';
    echo '<p><em>' . esc_html($resumo ?: __('This item has no description; the suggestion will use only the title.', 'thesaurus-indexer-for-tainacan')) . '</em></p>';

    $resultado = itbci_indexar($titulo, $resumo);
    if (is_wp_error($resultado)) {
        echo '<div class="notice notice-error"><p>' . esc_html($resultado->get_error_message()) . '</p></div>';
        return;
    }

    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="itbci_aplicar">
        <input type="hidden" name="colecao" value="<?php echo esc_attr($colecao); ?>">
        <input type="hidden" name="item" value="<?php echo esc_attr($item_id); ?>">
        <?php wp_nonce_field('itbci_aplicar_' . $item_id); ?>

        <h3><?php esc_html_e('Suggested TBCI descriptors', 'thesaurus-indexer-for-tainacan'); ?></h3>
        <?php if (!$resultado['descritores']) : ?>
            <p><?php esc_html_e('No concept was found in the thesaurus.', 'thesaurus-indexer-for-tainacan'); ?></p>
        <?php endif; ?>
        <?php foreach ($resultado['descritores'] as $d) : ?>
            <label style="display:block"><input type="checkbox" name="termos[]" value="<?php echo esc_attr($d); ?>" checked> <?php echo esc_html($d); ?></label>
        <?php endforeach; ?>

        <?php if ($resultado['sem_par']) : ?>
            <h3><?php esc_html_e('Concepts not found in the thesaurus', 'thesaurus-indexer-for-tainacan'); ?></h3>
            <p><?php echo esc_html(implode('; ', $resultado['sem_par'])); ?></p>
        <?php endif; ?>

        <?php if ($resultado['descritores']) : ?>
            <p><?php
            /* translators: %s: name of the metadatum that receives the terms */
            printf(esc_html__('The checked terms go to the collection metadatum %s, which is created if it does not exist yet.', 'thesaurus-indexer-for-tainacan'), '<strong>' . esc_html(ITBCI_TAXONOMIA) . '</strong>');
            ?></p>
            <?php submit_button(__('Apply checked terms', 'thesaurus-indexer-for-tainacan')); ?>
        <?php endif; ?>
    </form>
    <p><a href="<?php echo esc_url(itbci_url(['colecao' => $colecao])); ?>">&larr; <?php esc_html_e('Back to items', 'thesaurus-indexer-for-tainacan'); ?></a></p>
    <?php
}

function itbci_aplicar()
{
    $item = absint($_POST['item'] ?? 0);
    $colecao = absint($_POST['colecao'] ?? 0);
    check_admin_referer('itbci_aplicar_' . $item);
    if (!current_user_can('edit_post', $item)) {
        wp_die(esc_html__('You are not allowed to edit this item.', 'thesaurus-indexer-for-tainacan'));
    }

    $taxonomia = itbci_taxonomia();
    itbci_garantir_metadado($colecao, $taxonomia);

    // só aceita descritores que existem no tesauro
    $validos = array_unique(array_values(itbci_mapa()));
    $termos = array_values(array_intersect(array_map('sanitize_text_field', wp_unslash((array) ($_POST['termos'] ?? []))), $validos));

    // true = acrescenta aos termos que o item já tem, sem apagar nenhum
    $resultado = wp_set_object_terms($item, $termos, $taxonomia->get_db_identifier(), true);
    if (is_wp_error($resultado)) {
        wp_die(esc_html($resultado->get_error_message()));
    }

    wp_safe_redirect(itbci_url(['colecao' => $colecao, 'aplicados' => count($termos)]));
    exit;
}
