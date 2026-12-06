<?php

if (!defined('ABSPATH')) {
    exit;
}

// aparece no menu lateral do Tainacan, no grupo "Outros", que é onde o Tainacan recomenda pôr páginas de extensões
add_action('admin_menu', function () {
    $icone = '<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" width="1em" height="1em" viewBox="0 0 24 24">'
        . '<path d="M21.4 11.6l-9-9A2 2 0 0 0 11 2H4a2 2 0 0 0-2 2v7c0 .5.2 1 .6 1.4l9 9a2 2 0 0 0 2.8 0l7-7a2 2 0 0 0 0-2.8zM6.5 8A1.5 1.5 0 1 1 8 6.5 1.5 1.5 0 0 1 6.5 8z"/></svg>';
    $rotulo = '<span class="icon" aria-hidden="true">' . $icone . '</span><span class="menu-text">' . esc_html__('Thesaurus Indexer', 'thesaurus-indexer-for-tainacan') . '</span>';
    add_submenu_page('tainacan_other_links', __('Thesaurus Indexer', 'thesaurus-indexer-for-tainacan'), $rotulo, 'edit_posts', 'thindex', 'thindex_tela');
}, 20);

add_action('admin_post_thindex_aplicar', 'thindex_aplicar');
add_action('admin_post_thindex_usar_taxonomia', 'thindex_usar_taxonomia');

// todo link e formulário da página leva um nonce de navegação ("_thindex"); sem ele, ou com ele vencido,
// os parâmetros do endereço são ignorados e a página abre no estado inicial
const THINDEX_NAVEGAR = 'thindex_navegar';

function thindex_url($parametros = [])
{
    if ($parametros) {
        $parametros['_thindex'] = wp_create_nonce(THINDEX_NAVEGAR);
    }
    return add_query_arg($parametros, admin_url('admin.php?page=thindex'));
}

function thindex_navegacao_valida()
{
    static $valida = null;
    if ($valida === null) {
        $nonce = isset($_GET['_thindex']) ? sanitize_text_field(wp_unslash($_GET['_thindex'])) : '';
        $valida = $nonce !== '' && wp_verify_nonce($nonce, THINDEX_NAVEGAR);
    }
    return $valida;
}

// parâmetro numérico do endereço, lido só depois de conferir o nonce de navegação
function thindex_parametro($nome, $padrao = 0)
{
    if (!thindex_navegacao_valida() || !isset($_GET[$nome])) {
        return $padrao;
    }
    return absint($_GET[$nome]);
}

// parâmetro de texto do endereço, lido só depois de conferir o nonce de navegação
function thindex_parametro_texto($nome)
{
    if (!thindex_navegacao_valida() || !isset($_GET[$nome])) {
        return '';
    }
    return sanitize_text_field(wp_unslash($_GET[$nome]));
}

// a coleção só é aberta para quem pode vê-la; os itens, só para quem pode editá-los (ver thindex_lista_itens)
function thindex_pode_ver_colecao($colecao)
{
    return $colecao && get_post_type($colecao) === 'tainacan-collection' && current_user_can('read_post', $colecao);
}

function thindex_tela()
{
    $colecao = thindex_parametro('colecao');
    if (!thindex_pode_ver_colecao($colecao)) {
        $colecao = 0;
    }
    $item = thindex_parametro('item');

    $importar = (bool) thindex_parametro('importar');

    echo '<div class="wrap"><h1>' . esc_html__('Thesaurus Indexer', 'thesaurus-indexer-for-tainacan') . '</h1>';
    printf(
        '<nav class="nav-tab-wrapper"><a href="%s" class="nav-tab%s">%s</a><a href="%s" class="nav-tab%s">%s</a></nav>',
        esc_url(thindex_url()),
        $importar ? '' : ' nav-tab-active',
        esc_html__('Suggest terms', 'thesaurus-indexer-for-tainacan'),
        esc_url(thindex_url(['importar' => 1])),
        $importar ? ' nav-tab-active' : '',
        esc_html__('Import a thesaurus', 'thesaurus-indexer-for-tainacan')
    );

    if ($importar) {
        thindex_tela_importar();
        echo '</div>';
        return;
    }

    echo '<p>' . esc_html__('Suggests terms from the taxonomies of each collection, based on the text fields of the item. Nothing is saved without your confirmation.', 'thesaurus-indexer-for-tainacan') . '</p>';

    $ligada = thindex_parametro_texto('ligada');
    if ($ligada !== '') {
        /* translators: %s: taxonomy name */
        echo '<div class="notice notice-success"><p>' . esc_html(sprintf(__('"%s" is now used in this collection.', 'thesaurus-indexer-for-tainacan'), $ligada)) . '</p></div>';
    }

    $aplicados = thindex_parametro('aplicados', null);
    if ($aplicados !== null) {
        /* translators: %d: number of terms applied */
        $mensagem = sprintf(_n('%d term applied to the item.', '%d terms applied to the item.', $aplicados, 'thesaurus-indexer-for-tainacan'), $aplicados);
        $voltar = '';
        $aplicado_em = thindex_parametro('aplicado_em');
        if ($aplicado_em && $colecao && current_user_can('edit_post', $aplicado_em)) {
            $voltar = sprintf(
                ' <a href="%s">%s</a>',
                esc_url(admin_url('admin.php?page=tainacan_admin#/collections/' . $colecao . '/items/' . $aplicado_em . '/edit')),
                esc_html__('Open the item', 'thesaurus-indexer-for-tainacan')
            );
        }
        echo '<div class="notice notice-success"><p>' . esc_html($mensagem) . $voltar . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $voltar já foi escapado acima
    }

    // sem conector de IA não há sugestões: avisa logo, com o caminho para configurar
    if (!thindex_conectores_disponiveis()) {
        printf(
            '<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
            esc_html__('To get suggestions, an AI provider must be set up in WordPress.', 'thesaurus-indexer-for-tainacan'),
            esc_url(admin_url('options-connectors.php')),
            esc_html__('Open Settings → Connectors', 'thesaurus-indexer-for-tainacan')
        );
    }

    thindex_escolher_colecao($colecao);

    if ($item && $colecao) {
        thindex_sugestoes($colecao, $item);
    } elseif ($colecao) {
        thindex_lista_itens($colecao);
    }

    echo '</div>';
}

function thindex_escolher_colecao($atual)
{
    $colecoes = get_posts(['post_type' => 'tainacan-collection', 'post_status' => 'any', 'numberposts' => -1]);
    $colecoes = array_values(array_filter($colecoes, function ($c) {
        return current_user_can('read_post', $c->ID);
    }));
    if (!$colecoes) {
        echo '<p>' . esc_html__('No Tainacan collection found. Is Tainacan active?', 'thesaurus-indexer-for-tainacan') . '</p>';
        return;
    }
    ?>
    <form method="get">
        <input type="hidden" name="page" value="thindex">
        <input type="hidden" name="_thindex" value="<?php echo esc_attr(wp_create_nonce(THINDEX_NAVEGAR)); ?>">
        <label for="thindex-colecao"><?php esc_html_e('Collection:', 'thesaurus-indexer-for-tainacan'); ?></label>
        <select id="thindex-colecao" name="colecao">
            <?php foreach ($colecoes as $c) : ?>
                <option value="<?php echo esc_attr($c->ID); ?>" <?php selected($atual, $c->ID); ?>><?php echo esc_html($c->post_title); ?></option>
            <?php endforeach; ?>
        </select>
        <?php submit_button(__('Show items', 'thesaurus-indexer-for-tainacan'), 'secondary', '', false); ?>
    </form>
    <?php
}

function thindex_lista_itens($colecao)
{
    thindex_quadro_taxonomias($colecao);

    $pagina = max(1, thindex_parametro('pg', 1));
    // 'perm' => 'editable' deixa de fora os rascunhos e itens privados que o usuário não pode editar;
    // cada item ainda é conferido com edit_post antes de aparecer
    $consulta = new WP_Query([
        'post_type' => thindex_tipo_dos_itens($colecao),
        'post_status' => ['publish', 'private', 'draft', 'pending', 'future'],
        'perm' => 'editable',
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
        if (!current_user_can('edit_post', $p->ID)) {
            continue;
        }
        $termos = wp_get_object_terms($p->ID, get_object_taxonomies($p->post_type), ['fields' => 'names']);
        $link = wp_nonce_url(thindex_url(['colecao' => $colecao, 'item' => $p->ID]), 'thindex_sugerir_' . $p->ID);
        printf(
            '<tr><td>%s</td><td>%s</td><td><a class="button" href="%s">%s</a></td></tr>',
            esc_html($p->post_title ?: __('(no title)', 'thesaurus-indexer-for-tainacan')),
            esc_html(is_wp_error($termos) ? '' : implode('; ', $termos)),
            esc_url($link),
            esc_html__('Suggest terms', 'thesaurus-indexer-for-tainacan')
        );
    }
    echo '</tbody></table>';

    $base = str_replace('999999999', '%#%', thindex_url(['colecao' => $colecao, 'pg' => 999999999]));
    // com uma página só, paginate_links() não devolve nada
    $paginas = paginate_links(['base' => $base, 'format' => '', 'current' => $pagina, 'total' => $consulta->max_num_pages]);
    if ($paginas) {
        echo '<p>' . wp_kses_post($paginas) . '</p>';
    }
}

function thindex_sugestoes($colecao, $item_id)
{
    // o link vem da lista de itens (nonce do item) ou do botão na ficha do item (nonce geral da ficha)
    $nonce = sanitize_text_field(wp_unslash($_GET['_wpnonce'] ?? ''));
    if (!wp_verify_nonce($nonce, 'thindex_sugerir_' . $item_id) && !wp_verify_nonce($nonce, 'thindex_ficha')) {
        wp_die(esc_html__('The link has expired. Go back and try again.', 'thesaurus-indexer-for-tainacan'));
    }
    if (!current_user_can('edit_post', $item_id)) {
        wp_die(esc_html__('You are not allowed to edit this item.', 'thesaurus-indexer-for-tainacan'));
    }
    $item = get_post($item_id);
    if (!$item || $item->post_type !== thindex_tipo_dos_itens($colecao)) {
        echo '<p>' . esc_html__('Item not found in this collection.', 'thesaurus-indexer-for-tainacan') . '</p>';
        return;
    }

    // a IA lê todos os campos de texto da ficha, não só título e descrição
    $ficha = thindex_ficha_do_item($item_id);
    echo '<h2>' . esc_html($item->post_title) . '</h2>';
    if (!$ficha) {
        echo '<p>' . esc_html__('This item has no text to analyse.', 'thesaurus-indexer-for-tainacan') . '</p>';
        return;
    }
    echo '<details><summary>' . esc_html__('Text sent to the AI', 'thesaurus-indexer-for-tainacan') . '</summary><p><em>' . nl2br(esc_html(implode("\n", $ficha))) . '</em></p></details>';

    // sem taxonomia na coleção não há de onde tirar termos: explica o que fazer, sem chamar a IA
    $taxonomias = thindex_taxonomias_da_colecao($colecao);
    if (!$taxonomias) {
        thindex_quadro_taxonomias($colecao);
        return;
    }
    if (thindex_total_de_termos($taxonomias) > THINDEX_MAXIMO_DE_TERMOS) {
        /* translators: %d: maximum number of terms */
        echo '<div class="notice notice-error"><p>' . esc_html(sprintf(__('The taxonomies of this collection have more than %d terms, which is too much to send to the AI at once.', 'thesaurus-indexer-for-tainacan'), THINDEX_MAXIMO_DE_TERMOS)) . '</p></div>';
        return;
    }

    // a IA leva alguns segundos: a página aparece primeiro com um aviso e então se recarrega pedindo as sugestões,
    // para o usuário não achar que travou
    if (!thindex_parametro('carregar')) {
        $url = thindex_url(['colecao' => $colecao, 'item' => $item_id, '_wpnonce' => $nonce, 'carregar' => 1]);
        echo '<p><span class="spinner is-active" style="float:none;margin:0 .5em 0 0"></span>' . esc_html__('Asking the AI for suggestions. This takes a few seconds…', 'thesaurus-indexer-for-tainacan') . '</p>';
        echo '<noscript><p><a class="button button-primary" href="' . esc_url($url) . '">' . esc_html__('Show the suggestions', 'thesaurus-indexer-for-tainacan') . '</a></p></noscript>';
        wp_print_inline_script_tag('window.location.replace(' . wp_json_encode(esc_url_raw($url)) . ');');
        return;
    }

    $resultado = thindex_indexar($ficha, $taxonomias);
    if (is_wp_error($resultado)) {
        thindex_mostrar_erro($resultado);
        return;
    }

    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="thindex_aplicar">
        <input type="hidden" name="colecao" value="<?php echo esc_attr($colecao); ?>">
        <input type="hidden" name="item" value="<?php echo esc_attr($item_id); ?>">
        <?php wp_nonce_field('thindex_aplicar_' . $item_id); ?>

        <h3><?php esc_html_e('Suggested terms', 'thesaurus-indexer-for-tainacan'); ?></h3>
        <?php if (!$resultado['sugestoes']) : ?>
            <p><?php esc_html_e('No term of the collection taxonomies fits this item.', 'thesaurus-indexer-for-tainacan'); ?></p>
        <?php endif; ?>
        <?php
        $por_id = array_column($taxonomias, null, 'id');
        foreach ($resultado['sugestoes'] as $grupo) :
            $unico = !empty($por_id[$grupo['id']]['unico']);
            $nome_do_campo = 'termos[' . $grupo['id'] . '][]';
            ?>
            <p style="margin-bottom:0"><strong><?php echo esc_html($grupo['nome']); ?></strong>
                <?php if ($unico) : ?>
                    <span class="description"> — <?php esc_html_e('this field takes only one term', 'thesaurus-indexer-for-tainacan'); ?></span>
                <?php endif; ?>
            </p>
            <?php
            if ($unico) {
                // o campo aceita um termo só: se o item já tem um, ele fica marcado ("manter o atual");
                // se não tem, vem marcada a primeira sugestão com trecho confirmado
                $atual = wp_get_object_terms($item_id, 'tnc_tax_' . $grupo['id'], ['fields' => 'names']);
                $atual = is_wp_error($atual) ? [] : $atual;
                $marcado = '';
                if (!$atual) {
                    foreach ($grupo['termos'] as $s) {
                        if ($s['confirmado']) {
                            $marcado = $s['termo'];
                            break;
                        }
                    }
                }
                if (in_array($atual[0] ?? null, array_column($grupo['termos'], 'termo'), true)) {
                    // o termo atual já está entre as sugestões: aparece só uma vez, como "manter"
                    $grupo['termos'] = array_values(array_filter($grupo['termos'], function ($s) use ($atual) {
                        return $s['termo'] !== $atual[0];
                    }));
                }
                ?>
                <label style="display:block;margin:0 0 .3em 1em">
                    <input type="radio" name="<?php echo esc_attr($nome_do_campo); ?>" value="" <?php checked($marcado, ''); ?>>
                    <?php
                    echo esc_html($atual
                        /* translators: %s: term the item already has */
                        ? sprintf(__('Keep the current term: %s', 'thesaurus-indexer-for-tainacan'), $atual[0])
                        : __('None', 'thesaurus-indexer-for-tainacan'));
                    ?>
                </label>
                <?php
            }
            foreach ($grupo['termos'] as $s) :
                ?>
                <label style="display:block;margin:0 0 .3em 1em">
                    <?php if ($unico) : ?>
                        <input type="radio" name="<?php echo esc_attr($nome_do_campo); ?>" value="<?php echo esc_attr($s['termo']); ?>" <?php checked($marcado, $s['termo']); ?>>
                    <?php else : ?>
                        <input type="checkbox" name="<?php echo esc_attr($nome_do_campo); ?>" value="<?php echo esc_attr($s['termo']); ?>" <?php checked($s['confirmado']); ?>>
                    <?php endif; ?>
                    <?php echo esc_html($s['termo']); ?>
                    <?php if ($s['trecho'] !== '') : ?>
                        <span class="description">— “<?php echo esc_html(wp_trim_words($s['trecho'], 25)); ?>”</span>
                    <?php endif; ?>
                    <?php if (!$s['confirmado']) : ?>
                        <br><span style="color:#b32d2e;margin-left:1.6em"><?php esc_html_e('The AI did not point to a passage of the record that supports this term. Check before applying.', 'thesaurus-indexer-for-tainacan'); ?></span>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <?php if ($resultado['sem_par']) : ?>
            <h3><?php esc_html_e('Concepts not found in the taxonomies', 'thesaurus-indexer-for-tainacan'); ?></h3>
            <?php $abertas = array_values(array_filter($taxonomias, function ($t) { return $t['aceita_novos']; })); ?>
            <?php if ($abertas) : ?>
                <p class="description"><?php esc_html_e('If a concept is useful for the collection, choose the taxonomy where it should be created: it becomes a new term and is applied to the item.', 'thesaurus-indexer-for-tainacan'); ?></p>
                <table class="widefat striped" style="max-width:40em">
                    <tbody>
                    <?php foreach ($resultado['sem_par'] as $i => $conceito) : ?>
                        <tr>
                            <td style="vertical-align:middle">
                                <label for="thindex-novo-<?php echo esc_attr($i); ?>"><?php echo esc_html($conceito); ?></label>
                                <input type="hidden" name="novos[<?php echo esc_attr($i); ?>][termo]" value="<?php echo esc_attr($conceito); ?>">
                            </td>
                            <td style="width:16em">
                                <?php // começa em "Não criar": o termo novo só é criado quando a pessoa escolhe a taxonomia ?>
                                <select id="thindex-novo-<?php echo esc_attr($i); ?>" name="novos[<?php echo esc_attr($i); ?>][taxonomia]" style="width:100%">
                                    <option value=""><?php esc_html_e('Do not create', 'thesaurus-indexer-for-tainacan'); ?></option>
                                    <?php foreach ($abertas as $t) : ?>
                                        <option value="<?php echo esc_attr($t['id']); ?>"><?php echo esc_html($t['nome']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p><?php echo esc_html(implode('; ', $resultado['sem_par'])); ?></p>
                <p class="description"><?php esc_html_e('They may be worth adding to a taxonomy, if they are useful for the collection.', 'thesaurus-indexer-for-tainacan'); ?></p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($resultado['sugestoes'] || $resultado['sem_par']) : ?>
            <?php submit_button(__('Apply checked terms', 'thesaurus-indexer-for-tainacan')); ?>
        <?php endif; ?>
    </form>
    <p><a href="<?php echo esc_url(thindex_url(['colecao' => $colecao])); ?>">&larr; <?php esc_html_e('Back to items', 'thesaurus-indexer-for-tainacan'); ?></a></p>
    <?php
}

function thindex_aplicar()
{
    $item = absint($_POST['item'] ?? 0);
    $colecao = absint($_POST['colecao'] ?? 0);
    check_admin_referer('thindex_aplicar_' . $item);
    if (!current_user_can('edit_post', $item)) {
        wp_die(esc_html__('You are not allowed to edit this item.', 'thesaurus-indexer-for-tainacan'));
    }
    // os termos só podem ir para um item da própria coleção
    if (get_post_type($item) !== thindex_tipo_dos_itens($colecao)) {
        wp_die(esc_html__('Item not found in this collection.', 'thesaurus-indexer-for-tainacan'));
    }

    $enviados = (array) wp_unslash($_POST['termos'] ?? []); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cada valor é conferido na lista abaixo
    $total = 0;
    foreach (thindex_taxonomias_da_colecao($colecao) as $t) {
        // só aceita termos que existem na taxonomia, e só taxonomias da própria coleção
        $marcados = array_map('sanitize_text_field', (array) ($enviados[$t['id']] ?? []));
        $termos = array_values(array_intersect($marcados, $t['termos']));
        if (!$termos) {
            continue;
        }
        if ($t['unico']) {
            // campo de valor único: fica só o termo escolhido, no lugar do atual
            $termos = [$termos[0]];
        }
        // nos campos de vários valores, true acrescenta aos termos que o item já tem, sem apagar nenhum
        $resultado = wp_set_object_terms($item, $termos, 'tnc_tax_' . $t['id'], !$t['unico']);
        if (is_wp_error($resultado)) {
            wp_die(esc_html($resultado->get_error_message()));
        }
        $total += count($termos);
    }

    // conceitos sem par para os quais o museólogo escolheu uma taxonomia: viram termos novos, só em taxonomias da coleção que aceitam termos novos
    $abertas = [];
    foreach (thindex_taxonomias_da_colecao($colecao) as $t) {
        if ($t['aceita_novos']) {
            $abertas[$t['id']] = $t;
        }
    }
    $novos = (array) wp_unslash($_POST['novos'] ?? []); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cada campo é limpo abaixo
    foreach ($novos as $novo) {
        if (!is_array($novo)) {
            continue;
        }
        // "Não criar" manda a taxonomia vazia, que vira 0 e é ignorada
        $taxonomia = absint($novo['taxonomia'] ?? 0);
        $nome = sanitize_text_field($novo['termo'] ?? '');
        if ($nome === '' || !isset($abertas[$taxonomia])) {
            continue;
        }
        $resultado = wp_set_object_terms($item, [$nome], 'tnc_tax_' . $taxonomia, true);
        if (is_wp_error($resultado)) {
            wp_die(esc_html($resultado->get_error_message()));
        }
        $total++;
    }

    wp_safe_redirect(thindex_url(['colecao' => $colecao, 'aplicados' => $total, 'aplicado_em' => $item]));
    exit;
}

// mostra quais vocabulários a coleção usa e oferece, com um clique, os outros que existem no site
function thindex_quadro_taxonomias($colecao)
{
    $usadas = thindex_taxonomias_da_colecao($colecao);
    $outras = thindex_taxonomias_fora_da_colecao($colecao);

    echo '<div class="card" style="max-width:none">';
    echo '<h3 style="margin-top:.5em">' . esc_html__('Vocabularies of this collection', 'thesaurus-indexer-for-tainacan') . '</h3>';

    if ($usadas) {
        $nomes = array_map(function ($t) {
            /* translators: 1: taxonomy name, 2: number of terms */
            return sprintf(_n('%1$s (%2$d term)', '%1$s (%2$d terms)', count($t['termos']), 'thesaurus-indexer-for-tainacan'), $t['nome'], count($t['termos']));
        }, $usadas);
        echo '<p>' . esc_html__('The suggestions come from:', 'thesaurus-indexer-for-tainacan') . ' <strong>' . esc_html(implode(', ', $nomes)) . '</strong></p>';
    } else {
        echo '<p><strong>' . esc_html__('This collection does not use any vocabulary yet, so there is nothing to suggest.', 'thesaurus-indexer-for-tainacan') . '</strong></p>';
    }

    if ($outras && current_user_can('edit_post', $colecao)) {
        echo '<p>' . esc_html__('Other vocabularies on this site that can be used here:', 'thesaurus-indexer-for-tainacan') . '</p>';
        foreach ($outras as $t) {
            ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin:0 .5em .5em 0">
                <input type="hidden" name="action" value="thindex_usar_taxonomia">
                <input type="hidden" name="colecao" value="<?php echo esc_attr($colecao); ?>">
                <input type="hidden" name="taxonomia" value="<?php echo esc_attr($t->ID); ?>">
                <?php wp_nonce_field('thindex_usar_taxonomia_' . $colecao); ?>
                <button type="submit" class="button"><?php
                /* translators: %s: taxonomy name */
                echo esc_html(sprintf(__('Use "%s"', 'thesaurus-indexer-for-tainacan'), $t->post_title));
                ?></button>
            </form>
            <?php
        }
    }

    printf(
        '<p>%s <a href="%s">%s</a></p>',
        esc_html__('No suitable vocabulary? Create one in Tainacan → Taxonomies or', 'thesaurus-indexer-for-tainacan'),
        esc_url(thindex_url(['importar' => 1])),
        esc_html__('import a thesaurus', 'thesaurus-indexer-for-tainacan')
    );
    echo '</div>';
}

// "Usar nesta coleção": cria o campo do tipo Taxonomia na coleção, sem o museólogo precisar mexer nos metadados
function thindex_usar_taxonomia()
{
    $colecao = absint($_POST['colecao'] ?? 0);
    $taxonomia_id = absint($_POST['taxonomia'] ?? 0);
    check_admin_referer('thindex_usar_taxonomia_' . $colecao);
    if (!current_user_can('edit_post', $colecao)) {
        wp_die(esc_html__('You are not allowed to change this collection.', 'thesaurus-indexer-for-tainacan'));
    }

    $taxonomia = \Tainacan\Repositories\Taxonomies::get_instance()->fetch($taxonomia_id);
    if (!$taxonomia || get_post_type($taxonomia_id) !== 'tainacan-taxonomy') {
        wp_die(esc_html__('Taxonomy not found.', 'thesaurus-indexer-for-tainacan'));
    }
    $resultado = thindex_ligar_a_colecao($colecao, $taxonomia);
    if (is_wp_error($resultado)) {
        wp_die(esc_html($resultado->get_error_message()));
    }

    wp_safe_redirect(thindex_url(['colecao' => $colecao, 'ligada' => $taxonomia->get_name()]));
    exit;
}
