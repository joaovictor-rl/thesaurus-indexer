<?php

if (!defined('ABSPATH')) {
    exit;
}

// no Tainacan, cada coleção guarda os itens num post type próprio (tnc_col_ID_item)
// e cada taxonomia vira uma taxonomia do WordPress (tnc_tax_ID)
function itbci_tipo_dos_itens($colecao_id)
{
    return 'tnc_col_' . $colecao_id . '_item';
}

const ITBCI_TAXONOMIA = 'Assuntos (TBCI)';

function itbci_salvar($entidade, $repositorio)
{
    if (!$entidade->validate()) {
        wp_die(esc_html(sprintf(
            /* translators: %s: validation errors returned by Tainacan */
            __('Tainacan rejected the change: %s', 'thesaurus-indexer-for-tainacan'),
            wp_json_encode($entidade->get_errors())
        )));
    }
    return $repositorio->insert($entidade);
}

// todas as coleções usam a mesma taxonomia "Assuntos (TBCI)", criada na primeira vez que alguém aplica termos;
// o nome não é traduzido porque é por ele que a taxonomia é encontrada depois
function itbci_taxonomia()
{
    $repositorio = \Tainacan\Repositories\Taxonomies::get_instance();
    $existentes = get_posts(['post_type' => 'tainacan-taxonomy', 'post_status' => 'any', 'title' => ITBCI_TAXONOMIA, 'numberposts' => 1]);
    if ($existentes) {
        return $repositorio->fetch($existentes[0]->ID);
    }

    $taxonomia = new \Tainacan\Entities\Taxonomy();
    $taxonomia->set_name(ITBCI_TAXONOMIA);
    $taxonomia->set_description('Descritores do Tesauro Brasileiro de Ciência da Informação, aplicados pelo Thesaurus Indexer.');
    $taxonomia->set_status('publish');
    $taxonomia->set_allow_insert('yes');
    return itbci_salvar($taxonomia, $repositorio);
}

// sem um metadado do tipo Taxonomia na coleção, os termos ficam gravados mas não aparecem na ficha do item
function itbci_garantir_metadado($colecao_id, $taxonomia)
{
    $repositorio = \Tainacan\Repositories\Metadata::get_instance();
    $colecao = \Tainacan\Repositories\Collections::get_instance()->fetch($colecao_id);
    foreach ($repositorio->fetch_by_collection($colecao) as $m) {
        if ((int) ($m->get_metadata_type_options()['taxonomy_id'] ?? 0) === $taxonomia->get_id()) {
            return;
        }
    }

    $metadado = new \Tainacan\Entities\Metadatum();
    $metadado->set_name(ITBCI_TAXONOMIA);
    $metadado->set_metadata_type('Tainacan\Metadata_Types\Taxonomy');
    $metadado->set_metadata_type_options(['taxonomy_id' => $taxonomia->get_id(), 'allow_new_terms' => 'yes']);
    $metadado->set_multiple('yes');
    $metadado->set_collection($colecao);
    $metadado->set_status('publish');
    itbci_salvar($metadado, $repositorio);
}
