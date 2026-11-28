<?php

if (!defined('ABSPATH')) {
    exit;
}

// no Tainacan, cada coleção guarda os itens num post type próprio (tnc_col_ID_item)
// e cada taxonomia vira uma taxonomia do WordPress (tnc_tax_ID)
function thindex_tipo_dos_itens($colecao_id)
{
    return 'tnc_col_' . $colecao_id . '_item';
}

// acima disso a lista não vai para a IA: ficaria longa demais para uma só pergunta
const THINDEX_MAXIMO_DE_TERMOS = 1500;

// as taxonomias que a coleção usa nos seus metadados, com os termos de cada uma:
// [['id' => 12, 'nome' => 'Material', 'termos' => ['madeira', 'palhinha', ...]], ...]
function thindex_taxonomias_da_colecao($colecao_id)
{
    $colecao = \Tainacan\Repositories\Collections::get_instance()->fetch($colecao_id);
    if (!$colecao) {
        return [];
    }

    $taxonomias = [];
    foreach (\Tainacan\Repositories\Metadata::get_instance()->fetch_by_collection($colecao) as $metadado) {
        if ($metadado->get_metadata_type() !== 'Tainacan\Metadata_Types\Taxonomy') {
            continue;
        }
        $id = (int) ($metadado->get_metadata_type_options()['taxonomy_id'] ?? 0);
        if (!$id || isset($taxonomias[$id])) {
            continue;
        }
        $termos = get_terms(['taxonomy' => 'tnc_tax_' . $id, 'hide_empty' => false, 'fields' => 'names']);
        if (is_wp_error($termos) || !$termos) {
            continue;
        }
        $entidade = \Tainacan\Repositories\Taxonomies::get_instance()->fetch($id);
        $opcoes = $metadado->get_metadata_type_options();
        $unico = $metadado->get_multiple() !== 'yes';
        $taxonomias[$id] = [
            'id' => $id,
            // os "conceitos sem par" só viram termos novos quando a taxonomia e o campo da coleção permitem
            // ("Create new term" ligado nos dois) e o campo aceita vários termos
            'aceita_novos' => $entidade && $entidade->get_allow_insert() === 'yes'
                && ($opcoes['allow_new_terms'] ?? 'no') === 'yes' && !$unico,
            // campo de valor único: o museólogo escolhe um termo só, que substitui o atual
            'unico' => $unico,
            // o nome da taxonomia ("Material") diz mais que o do campo, que às vezes fica só "Taxonomy"
            'nome' => get_the_title($id) ?: $metadado->get_name(),
            'termos' => array_values($termos),
        ];
    }
    return array_values($taxonomias);
}

// limites para não gastar muitos tokens: cada campo é cortado, e a ficha toda também
const THINDEX_MAXIMO_POR_CAMPO = 1000;
const THINDEX_MAXIMO_DA_FICHA = 4000;

// tipos de campo que têm texto útil para indexar; datas, números, taxonomias (já são termos)
// e relações com outros itens ficam de fora
const THINDEX_TIPOS_DE_TEXTO = [
    'Tainacan\\Metadata_Types\\Core_Title',
    'Tainacan\\Metadata_Types\\Core_Description',
    'Tainacan\\Metadata_Types\\Text',
    'Tainacan\\Metadata_Types\\Textarea',
    'Tainacan\\Metadata_Types\\Selectbox',
];

// todos os campos de texto preenchidos da ficha, no formato "Campo: valor", um por linha
function thindex_ficha_do_item($item_id)
{
    $item = new \Tainacan\Entities\Item($item_id);
    $linhas = [];
    $total = 0;
    foreach (\Tainacan\Repositories\Item_Metadata::get_instance()->fetch($item, 'OBJECT') as $valor) {
        $metadado = $valor->get_metadatum();
        if (!in_array($metadado->get_metadata_type(), THINDEX_TIPOS_DE_TEXTO, true)) {
            continue;
        }
        $texto = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($valor->get_value_as_string())));
        if ($texto === '') {
            continue;
        }
        $texto = mb_substr($texto, 0, THINDEX_MAXIMO_POR_CAMPO);
        $linha = $metadado->get_name() . ': ' . $texto;
        if ($total + mb_strlen($linha) > THINDEX_MAXIMO_DA_FICHA) {
            break;
        }
        $linhas[] = $linha;
        $total += mb_strlen($linha);
    }
    return $linhas;
}

function thindex_total_de_termos($taxonomias)
{
    return array_sum(array_map(function ($t) {
        return count($t['termos']);
    }, $taxonomias));
}

function thindex_salvar($entidade, $repositorio)
{
    if (!$entidade->validate()) {
        return new WP_Error('thindex', sprintf(
            /* translators: %s: validation errors returned by Tainacan */
            __('Tainacan rejected the change: %s', 'thesaurus-indexer-for-tainacan'),
            wp_json_encode($entidade->get_errors())
        ));
    }
    return $repositorio->insert($entidade);
}

// ids das taxonomias que já têm um campo na coleção, mesmo as que ainda estão sem termos
function thindex_ids_ligados($colecao_id)
{
    $colecao = \Tainacan\Repositories\Collections::get_instance()->fetch($colecao_id);
    if (!$colecao) {
        return [];
    }
    $ids = [];
    foreach (\Tainacan\Repositories\Metadata::get_instance()->fetch_by_collection($colecao) as $metadado) {
        if ($metadado->get_metadata_type() === 'Tainacan\Metadata_Types\Taxonomy') {
            $ids[] = (int) ($metadado->get_metadata_type_options()['taxonomy_id'] ?? 0);
        }
    }
    return $ids;
}

// sem um metadado do tipo Taxonomia na coleção, a taxonomia não aparece na ficha dos itens
function thindex_ligar_a_colecao($colecao_id, $taxonomia)
{
    $colecao = \Tainacan\Repositories\Collections::get_instance()->fetch($colecao_id);
    if (!$colecao || in_array((int) $taxonomia->get_id(), thindex_ids_ligados($colecao_id), true)) {
        return; // coleção inexistente, ou a taxonomia já tem um campo nela
    }
    $metadado = new \Tainacan\Entities\Metadatum();
    $metadado->set_name($taxonomia->get_name());
    $metadado->set_metadata_type('Tainacan\Metadata_Types\Taxonomy');
    $metadado->set_metadata_type_options(['taxonomy_id' => $taxonomia->get_id(), 'allow_new_terms' => 'no']);
    $metadado->set_multiple('yes');
    $metadado->set_collection($colecao);
    $metadado->set_status('publish');
    return thindex_salvar($metadado, \Tainacan\Repositories\Metadata::get_instance());
}

// taxonomias do site que ainda não são usadas nesta coleção, para oferecer o botão "Usar nesta coleção"
function thindex_taxonomias_fora_da_colecao($colecao_id)
{
    $usadas = thindex_ids_ligados($colecao_id);
    $todas = get_posts(['post_type' => 'tainacan-taxonomy', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']);
    return array_values(array_filter($todas, function ($t) use ($usadas) {
        return !in_array($t->ID, $usadas, true);
    }));
}
