<?php

if (!defined('ABSPATH')) {
    exit;
}

// importa um tesauro publicado em SKOS (RDF/XML, Turtle ou N-Triples) como uma taxonomia do Tainacan:
// cada conceito vira um termo, o "termo geral" (broader) vira o termo pai e os sinônimos (altLabel)
// ficam na descrição do termo. A leitura do formato é feita pela biblioteca EasyRdf, que vai junto em vendor/

const THINDEX_MAXIMO_DE_CONCEITOS = 10000;
const THINDEX_TAMANHO_MAXIMO = 10 * MB_IN_BYTES;
const THINDEX_SKOS = 'http://www.w3.org/2004/02/skos/core#';

const THINDEX_FORMATOS = [
    'rdf' => 'rdfxml',
    'xml' => 'rdfxml',
    'owl' => 'rdfxml',
    'ttl' => 'turtle',
    'nt' => 'ntriples',
];

add_action('admin_post_thindex_importar', 'thindex_importar');

// carrega a EasyRdf só quando alguém importa; se outro plugin já trouxe a biblioteca, usa a dele
function thindex_carregar_easyrdf()
{
    if (class_exists('EasyRdf\Graph')) {
        return;
    }
    spl_autoload_register(function ($classe) {
        if (strpos($classe, 'EasyRdf\\') !== 0) {
            return;
        }
        $arquivo = THINDEX_DIR . '/vendor/easyrdf/lib/' . str_replace('\\', '/', substr($classe, 8)) . '.php';
        if (file_exists($arquivo)) {
            require_once $arquivo;
        }
    });
}

// idioma do site, em duas letras ("pt", "en", "es"...): é ele que decide qual rótulo do tesauro usar
function thindex_idioma_do_site()
{
    return strtolower(substr(get_locale(), 0, 2));
}

function thindex_mesmo_idioma($idioma)
{
    return $idioma !== '' && strpos(strtolower($idioma), thindex_idioma_do_site()) === 0;
}

// escolhe o rótulo no idioma do site; se o conceito não tiver, usa um sem idioma e, por último, qualquer um.
// Devolve também se o rótulo escolhido está no idioma do site, para avisar quantos ficaram em outro
function thindex_rotulo($recurso, $propriedade)
{
    $por_idioma = ['site' => null, '' => null, 'outro' => null];
    foreach ($recurso->allLiterals($propriedade) as $literal) {
        $idioma = (string) $literal->getLang();
        $chave = thindex_mesmo_idioma($idioma) ? 'site' : ($idioma === '' ? '' : 'outro');
        $por_idioma[$chave] = $por_idioma[$chave] ?? trim($literal->getValue());
    }
    foreach (['site', '', 'outro'] as $chave) {
        if ($por_idioma[$chave]) {
            return [$por_idioma[$chave], $chave !== 'outro'];
        }
    }
    return [null, false];
}

// lê o arquivo e devolve os conceitos: [uri => ['nome' => ..., 'sinonimos' => [...], 'pai' => uri|null]]
function thindex_ler_skos($caminho, $formato)
{
    thindex_carregar_easyrdf();
    $grafo = new \EasyRdf\Graph();
    $grafo->parseFile($caminho, $formato);

    $conceitos = [];
    $no_idioma = 0;
    foreach ($grafo->allOfType('skos:Concept') as $conceito) {
        [$nome, $no_idioma_do_site] = thindex_rotulo($conceito, 'skos:prefLabel');
        if (!$nome) {
            continue;
        }
        if (count($conceitos) >= THINDEX_MAXIMO_DE_CONCEITOS) {
            return new WP_Error('thindex', sprintf(
                /* translators: %d: maximum number of concepts */
                __('The thesaurus has more than %d concepts, which is too large to import here.', 'thesaurus-indexer-for-tainacan'),
                THINDEX_MAXIMO_DE_CONCEITOS
            ));
        }
        $no_idioma += $no_idioma_do_site ? 1 : 0;

        $sinonimos = [];
        foreach ($conceito->allLiterals('skos:altLabel') as $literal) {
            $idioma = (string) $literal->getLang();
            if ($idioma === '' || thindex_mesmo_idioma($idioma)) {
                $sinonimos[] = trim($literal->getValue());
            }
        }

        // o Tainacan só aceita um termo pai; quando o tesauro tem mais de um termo geral, fica o primeiro
        $pai = $conceito->getResource('skos:broader');
        $conceitos[$conceito->getUri()] = [
            'nome' => $nome,
            'sinonimos' => array_values(array_unique(array_filter($sinonimos))),
            'pai' => $pai ? $pai->getUri() : null,
        ];
    }

    // alguns tesauros só dizem "narrower" (termo específico) no termo pai; aqui isso vira o pai do filho
    foreach ($grafo->allOfType('skos:Concept') as $conceito) {
        foreach ($conceito->allResources('skos:narrower') as $filho) {
            $uri = $filho->getUri();
            if (isset($conceitos[$uri]) && !$conceitos[$uri]['pai'] && isset($conceitos[$conceito->getUri()])) {
                $conceitos[$uri]['pai'] = $conceito->getUri();
            }
        }
    }

    // nome sugerido para a taxonomia: o título do esquema de conceitos, quando o arquivo tiver
    $titulo = '';
    foreach ($grafo->allOfType('skos:ConceptScheme') as $esquema) {
        [$titulo] = thindex_rotulo($esquema, 'skos:prefLabel');
        if (!$titulo) {
            [$titulo] = thindex_rotulo($esquema, 'dcterms:title');
        }
        break;
    }

    return ['conceitos' => $conceitos, 'no_idioma' => $no_idioma, 'titulo' => (string) $titulo];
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

function thindex_criar_taxonomia($nome)
{
    $taxonomia = new \Tainacan\Entities\Taxonomy();
    $taxonomia->set_name($nome);
    $taxonomia->set_description(__('Imported by the Thesaurus Indexer.', 'thesaurus-indexer-for-tainacan'));
    $taxonomia->set_status('publish');
    $taxonomia->set_allow_insert('yes');
    return thindex_salvar($taxonomia, \Tainacan\Repositories\Taxonomies::get_instance());
}

// sem um metadado do tipo Taxonomia na coleção, a taxonomia não aparece na ficha dos itens
function thindex_ligar_a_colecao($colecao_id, $taxonomia)
{
    $colecao = \Tainacan\Repositories\Collections::get_instance()->fetch($colecao_id);
    if (!$colecao) {
        return;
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

// cria os termos em duas passadas: primeiro todos, depois liga cada um ao seu pai,
// porque no arquivo o filho pode aparecer antes do pai
function thindex_criar_termos($taxonomia, $conceitos)
{
    $nome_wp = $taxonomia->get_db_identifier();
    $ids = [];
    foreach ($conceitos as $uri => $c) {
        $descricao = $c['sinonimos']
            /* translators: %s: list of synonyms */
            ? sprintf(__('Also called: %s', 'thesaurus-indexer-for-tainacan'), implode('; ', $c['sinonimos']))
            : '';
        $termo = wp_insert_term($c['nome'], $nome_wp, ['description' => $descricao]);
        if (is_wp_error($termo) && $termo->get_error_code() === 'term_exists') {
            $ids[$uri] = (int) $termo->get_error_data();
        } elseif (!is_wp_error($termo)) {
            $ids[$uri] = (int) $termo['term_id'];
        }
    }
    foreach ($conceitos as $uri => $c) {
        if ($c['pai'] && isset($ids[$uri], $ids[$c['pai']])) {
            wp_update_term($ids[$uri], $nome_wp, ['parent' => $ids[$c['pai']]]);
        }
    }
    return count($ids);
}

function thindex_importar()
{
    check_admin_referer('thindex_importar');
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Only administrators can import a thesaurus.', 'thesaurus-indexer-for-tainacan'));
    }

    $voltar = function ($parametros) {
        wp_safe_redirect(thindex_url(['importar' => 1] + $parametros));
        exit;
    };

    $arquivo = $_FILES['thindex_arquivo'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- conferido abaixo
    if (!$arquivo || !empty($arquivo['error']) || !is_uploaded_file($arquivo['tmp_name'])) {
        $voltar(['erro' => 'envio']);
    }
    if ($arquivo['size'] > THINDEX_TAMANHO_MAXIMO) {
        $voltar(['erro' => 'tamanho']);
    }
    $extensao = strtolower(pathinfo(sanitize_file_name($arquivo['name']), PATHINFO_EXTENSION));
    if (!isset(THINDEX_FORMATOS[$extensao])) {
        $voltar(['erro' => 'formato']);
    }

    // tesauros médios podem levar alguns segundos para virar milhares de termos
    if (function_exists('set_time_limit')) {
        set_time_limit(300); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
    }

    try {
        $lido = thindex_ler_skos($arquivo['tmp_name'], THINDEX_FORMATOS[$extensao]);
    } catch (\Exception $e) {
        $voltar(['erro' => 'leitura']);
    }
    if (is_wp_error($lido)) {
        $voltar(['erro' => 'grande']);
    }
    if (!$lido['conceitos']) {
        $voltar(['erro' => 'vazio']);
    }

    $nome = sanitize_text_field(wp_unslash($_POST['thindex_nome'] ?? ''));
    $nome = $nome ?: ($lido['titulo'] ?: pathinfo(sanitize_file_name($arquivo['name']), PATHINFO_FILENAME));

    $taxonomia = thindex_criar_taxonomia($nome);
    if (is_wp_error($taxonomia)) {
        wp_die(esc_html($taxonomia->get_error_message()));
    }
    $criados = thindex_criar_termos($taxonomia, $lido['conceitos']);

    $colecao = absint($_POST['thindex_colecao'] ?? 0);
    if ($colecao) {
        $ligado = thindex_ligar_a_colecao($colecao, $taxonomia);
        if (is_wp_error($ligado)) {
            wp_die(esc_html($ligado->get_error_message()));
        }
    }

    $voltar([
        'criados' => $criados,
        'no_idioma' => $lido['no_idioma'],
        'taxonomia' => rawurlencode($nome),
        'ligada' => $colecao ? 1 : 0,
    ]);
}

function thindex_tela_importar()
{
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- só mostram o resultado da importação
    $erro = sanitize_key($_GET['erro'] ?? '');
    $criados = absint($_GET['criados'] ?? 0);
    $no_idioma = absint($_GET['no_idioma'] ?? 0);
    $nome = sanitize_text_field(wp_unslash($_GET['taxonomia'] ?? ''));
    $ligada = !empty($_GET['ligada']);
    // phpcs:enable

    $mensagens = [
        'envio' => __('The file could not be uploaded. Try again.', 'thesaurus-indexer-for-tainacan'),
        'tamanho' => __('The file is larger than 10 MB. Very large thesauri need to be imported by a technical team.', 'thesaurus-indexer-for-tainacan'),
        'formato' => __('Unsupported format. Upload a SKOS file in RDF/XML (.rdf, .xml), Turtle (.ttl) or N-Triples (.nt).', 'thesaurus-indexer-for-tainacan'),
        'leitura' => __('The file could not be read as SKOS. Check that it is a thesaurus in one of the supported formats.', 'thesaurus-indexer-for-tainacan'),
        'grande' => sprintf(
            /* translators: %d: maximum number of concepts */
            __('The thesaurus has more than %d concepts, which is too large to import here.', 'thesaurus-indexer-for-tainacan'),
            THINDEX_MAXIMO_DE_CONCEITOS
        ),
        'vazio' => __('No concept was found in the file.', 'thesaurus-indexer-for-tainacan'),
    ];

    echo '<h2>' . esc_html__('Import a thesaurus', 'thesaurus-indexer-for-tainacan') . '</h2>';

    if (isset($mensagens[$erro])) {
        echo '<div class="notice notice-error"><p>' . esc_html($mensagens[$erro]) . '</p></div>';
    }
    if ($criados) {
        $texto = sprintf(
            /* translators: 1: taxonomy name, 2: number of terms */
            _n('Taxonomy "%1$s" created with %2$d term.', 'Taxonomy "%1$s" created with %2$d terms.', $criados, 'thesaurus-indexer-for-tainacan'),
            $nome,
            $criados
        );
        if ($no_idioma < $criados) {
            /* translators: %d: number of terms that had no label in the site language */
            $texto .= ' ' . sprintf(__('%d of them had no label in the language of this site and were imported in another language.', 'thesaurus-indexer-for-tainacan'), $criados - $no_idioma);
        }
        $texto .= ' ' . ($ligada
            ? __('It was added to the collection as a new field.', 'thesaurus-indexer-for-tainacan')
            : __('To use it, add it to a collection as a Taxonomy metadatum.', 'thesaurus-indexer-for-tainacan'));
        echo '<div class="notice notice-success"><p>' . esc_html($texto) . '</p></div>';
    }

    if (!current_user_can('manage_options')) {
        echo '<p>' . esc_html__('Only administrators can import a thesaurus.', 'thesaurus-indexer-for-tainacan') . '</p>';
        return;
    }

    $colecoes = get_posts(['post_type' => 'tainacan-collection', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']);
    ?>
    <p><?php esc_html_e('Many thesauri are published as SKOS files. Upload one and the plugin creates a Tainacan taxonomy with its terms and hierarchy; synonyms go to the description of each term. When a term has several languages, the label in the language of this site is used.', 'thesaurus-indexer-for-tainacan'); ?></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
        <input type="hidden" name="action" value="thindex_importar">
        <?php wp_nonce_field('thindex_importar'); ?>
        <table class="form-table">
            <tr>
                <th><label for="thindex_arquivo"><?php esc_html_e('Thesaurus file', 'thesaurus-indexer-for-tainacan'); ?></label></th>
                <td><input type="file" id="thindex_arquivo" name="thindex_arquivo" accept=".rdf,.xml,.owl,.ttl,.nt" required>
                    <p class="description"><?php esc_html_e('SKOS in RDF/XML, Turtle or N-Triples, up to 10 MB.', 'thesaurus-indexer-for-tainacan'); ?></p></td>
            </tr>
            <tr>
                <th><label for="thindex_nome"><?php esc_html_e('Taxonomy name', 'thesaurus-indexer-for-tainacan'); ?></label></th>
                <td><input type="text" id="thindex_nome" name="thindex_nome" class="regular-text">
                    <p class="description"><?php esc_html_e('Optional. If empty, the name inside the file is used.', 'thesaurus-indexer-for-tainacan'); ?></p></td>
            </tr>
            <tr>
                <th><label for="thindex_colecao"><?php esc_html_e('Add to collection', 'thesaurus-indexer-for-tainacan'); ?></label></th>
                <td><select id="thindex_colecao" name="thindex_colecao">
                        <option value="0"><?php esc_html_e('Do not add now', 'thesaurus-indexer-for-tainacan'); ?></option>
                        <?php foreach ($colecoes as $c) : ?>
                            <option value="<?php echo esc_attr($c->ID); ?>"><?php echo esc_html($c->post_title); ?></option>
                        <?php endforeach; ?>
                    </select></td>
            </tr>
        </table>
        <?php submit_button(__('Import thesaurus', 'thesaurus-indexer-for-tainacan')); ?>
    </form>
    <?php
}
