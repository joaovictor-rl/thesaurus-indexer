<?php

if (!defined('ABSPATH')) {
    exit;
}

// aparece no menu lateral do Tainacan, no grupo "Outros", que é onde o Tainacan recomenda pôr páginas de extensões
add_action('admin_menu', function () {
    $icone = '<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" width="1em" height="1em" viewBox="0 0 24 24">'
        . '<path d="M21.4 11.6l-9-9A2 2 0 0 0 11 2H4a2 2 0 0 0-2 2v7c0 .5.2 1 .6 1.4l9 9a2 2 0 0 0 2.8 0l7-7a2 2 0 0 0 0-2.8zM6.5 8A1.5 1.5 0 1 1 8 6.5 1.5 1.5 0 0 1 6.5 8z"/></svg>';
    $rotulo = '<span class="icon" aria-hidden="true">' . $icone . '</span><span class="menu-text">Indexador TBCI</span>';
    add_submenu_page('tainacan_other_links', 'Indexador TBCI', $rotulo, 'edit_posts', 'itbci', 'itbci_tela');
}, 20);

add_action('admin_post_itbci_aplicar', 'itbci_aplicar');

function itbci_url($parametros = [])
{
    return add_query_arg($parametros, admin_url('admin.php?page=itbci'));
}

function itbci_tela()
{
    $colecao = absint($_GET['colecao'] ?? 0);
    $item = absint($_GET['item'] ?? 0);

    echo '<div class="wrap"><h1>Indexador TBCI</h1>';
    echo '<p>Sugere descritores do Tesauro Brasileiro de Ciência da Informação a partir do título e da descrição de cada item.</p>';

    if (isset($_GET['aplicados'])) {
        echo '<div class="notice notice-success"><p>' . absint($_GET['aplicados']) . ' termo(s) aplicado(s) ao item.</p></div>';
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
        echo '<p>Nenhuma coleção do Tainacan encontrada. O Tainacan está ativo?</p>';
        return;
    }
    ?>
    <form method="get">
        <input type="hidden" name="page" value="itbci">
        <label for="itbci-colecao">Coleção:</label>
        <select id="itbci-colecao" name="colecao">
            <?php foreach ($colecoes as $c) : ?>
                <option value="<?php echo esc_attr($c->ID); ?>" <?php selected($atual, $c->ID); ?>><?php echo esc_html($c->post_title); ?></option>
            <?php endforeach; ?>
        </select>
        <?php submit_button('Ver itens', 'secondary', '', false); ?>
    </form>
    <?php
}

function itbci_lista_itens($colecao)
{
    $pagina = max(1, absint($_GET['pg'] ?? 1));
    $consulta = new WP_Query([
        'post_type' => itbci_tipo_dos_itens($colecao),
        'post_status' => ['publish', 'private', 'draft'],
        'posts_per_page' => 20,
        'paged' => $pagina,
        'orderby' => 'title',
        'order' => 'ASC',
    ]);

    if (!$consulta->have_posts()) {
        echo '<p>Esta coleção não tem itens.</p>';
        return;
    }

    echo '<table class="widefat striped" style="margin-top:1em"><thead><tr><th>Item</th><th>Termos atuais</th><th></th></tr></thead><tbody>';
    foreach ($consulta->posts as $p) {
        $termos = wp_get_object_terms($p->ID, get_object_taxonomies($p->post_type), ['fields' => 'names']);
        $link = wp_nonce_url(itbci_url(['colecao' => $colecao, 'item' => $p->ID]), 'itbci_sugerir_' . $p->ID);
        printf(
            '<tr><td>%s</td><td>%s</td><td><a class="button" href="%s">Sugerir termos</a></td></tr>',
            esc_html($p->post_title ?: '(sem título)'),
            esc_html(is_wp_error($termos) ? '' : implode('; ', $termos)),
            esc_url($link)
        );
    }
    echo '</tbody></table>';

    echo '<p>' . paginate_links(['base' => add_query_arg('pg', '%#%'), 'format' => '', 'current' => $pagina, 'total' => $consulta->max_num_pages]) . '</p>';
}

function itbci_sugestoes($colecao, $item_id)
{
    check_admin_referer('itbci_sugerir_' . $item_id);
    $item = get_post($item_id);
    if (!$item || $item->post_type !== itbci_tipo_dos_itens($colecao)) {
        echo '<p>Item não encontrado nesta coleção.</p>';
        return;
    }

    $titulo = $item->post_title;
    $resumo = wp_strip_all_tags($item->post_content);
    echo '<h2>' . esc_html($titulo) . '</h2>';
    echo '<p><em>' . esc_html($resumo ?: 'Este item não tem descrição; a sugestão usará só o título.') . '</em></p>';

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

        <h3>Descritores do TBCI sugeridos</h3>
        <?php if (!$resultado['descritores']) : ?>
            <p>Nenhum conceito encontrado no tesauro.</p>
        <?php endif; ?>
        <?php foreach ($resultado['descritores'] as $d) : ?>
            <label style="display:block"><input type="checkbox" name="termos[]" value="<?php echo esc_attr($d); ?>" checked> <?php echo esc_html($d); ?></label>
        <?php endforeach; ?>

        <?php if ($resultado['sem_par']) : ?>
            <h3>Conceitos sem par no tesauro</h3>
            <p><?php echo esc_html(implode('; ', $resultado['sem_par'])); ?></p>
        <?php endif; ?>

        <?php if ($resultado['descritores']) : ?>
            <p>Os termos marcados vão para o metadado <strong><?php echo esc_html(ITBCI_TAXONOMIA); ?></strong> da coleção. Se ainda não existir, ele é criado.</p>
            <?php submit_button('Aplicar termos marcados'); ?>
        <?php endif; ?>
    </form>
    <p><a href="<?php echo esc_url(itbci_url(['colecao' => $colecao])); ?>">← Voltar para os itens</a></p>
    <?php
}

function itbci_aplicar()
{
    $item = absint($_POST['item'] ?? 0);
    $colecao = absint($_POST['colecao'] ?? 0);
    check_admin_referer('itbci_aplicar_' . $item);
    if (!current_user_can('edit_post', $item)) {
        wp_die('Você não tem permissão para editar este item.');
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
