<?php

if (!defined('ABSPATH')) {
    exit;
}

// a IA recebe as listas de termos da coleção e escolhe só entre elas; sinônimos e variações
// ("cadeira de balanço" -> "cadeiras") ficam por conta dela, mas o termo final sempre vem da lista.
// Para cada termo ela cita o trecho da ficha que o justifica, e o plugin confere se o trecho existe mesmo
const THINDEX_INSTRUCAO = 'Você ajuda a indexar itens de acervos de museus, arquivos e bibliotecas.
Leia a ficha do item e escolha, em cada lista abaixo, os termos que descrevem o item.
Regras:
- Use só termos que estão nas listas, escritos exatamente como aparecem.
- Se um conceito do item for mais específico que um termo da lista, escolha o termo da lista
  (por exemplo, "madeira torneada" -> "madeira"; "cadeira de balanço" -> "cadeiras").
- Use só o que está escrito na ficha; não deduza estilo, autor, época ou local que o texto não informe.
- Para cada termo, copie em "trecho" as palavras da ficha que justificam a escolha, exatamente como estão escritas.
- Se nenhum termo de uma lista servir, deixe essa lista vazia.
- Em "sem_par", liste até 5 conceitos importantes do item que não existem em nenhuma lista, no idioma da ficha:
  assuntos, pessoas, lugares, técnicas. Não inclua estado de conservação, medidas, doação ou forma de aquisição.
Responda apenas com JSON neste formato:
{"escolhidos": {"L1": [{"termo": "...", "trecho": "..."}], "L2": []}, "sem_par": ["..."]}

{listas}

Ficha do item:
{ficha}';

// os conectores de IA do WordPress (a partir da versão 7.0) deixam o administrador escolher o provedor
// nas configurações do próprio site; quando estão configurados, o plugin usa eles em vez da chave própria
function thindex_conectores_disponiveis()
{
    if (!function_exists('wp_ai_client_prompt')) {
        return false;
    }
    // os métodos do construtor de pedidos passam por __call, então method_exists() não os enxerga:
    // eles são chamados direto, e qualquer falha conta como "sem conector"
    try {
        return wp_ai_client_prompt('ok')->is_supported_for_text_generation() === true;
    } catch (\Throwable $e) {
        return false;
    }
}

function thindex_perguntar_pelos_conectores($pergunta)
{
    try {
        $texto = wp_ai_client_prompt($pergunta)->using_max_tokens(2000)->generate_text();
    } catch (\Throwable $e) {
        return new WP_Error('thindex_conector', $e->getMessage());
    }
    return is_wp_error($texto) ? $texto : (string) $texto;
}

function thindex_perguntar_pela_chave($pergunta)
{
    $config = thindex_config();
    if (!$config['chave']) {
        return new WP_Error('thindex_sem_ia', __('No AI is configured. Set up an AI connector in Settings → Connectors, or add an API key in Settings → Thesaurus Indexer.', 'thesaurus-indexer-for-tainacan'));
    }

    $resposta = wp_remote_post(rtrim($config['url'], '/') . '/chat/completions', [
        'timeout' => 90,
        'headers' => [
            'Authorization' => 'Bearer ' . $config['chave'],
            'Content-Type' => 'application/json',
        ],
        'body' => wp_json_encode([
            'model' => $config['modelo'],
            'max_tokens' => 2000,
            'messages' => [['role' => 'user', 'content' => $pergunta]],
        ]),
    ]);
    if (is_wp_error($resposta)) {
        return $resposta;
    }

    $dados = json_decode(wp_remote_retrieve_body($resposta), true);
    if (wp_remote_retrieve_response_code($resposta) !== 200) {
        return new WP_Error('thindex_api', sprintf(
            /* translators: %s: error message returned by the API */
            __('The API returned an error: %s', 'thesaurus-indexer-for-tainacan'),
            $dados['error']['message'] ?? __('no details', 'thesaurus-indexer-for-tainacan')
        ), ['status' => wp_remote_retrieve_response_code($resposta)]);
    }
    return (string) ($dados['choices'][0]['message']['content'] ?? '');
}

function thindex_perguntar_ia($pergunta)
{
    if (thindex_conectores_disponiveis()) {
        $texto = thindex_perguntar_pelos_conectores($pergunta);
        // plano B: se o conector falhar (cota esgotada, provedor fora do ar) e houver uma chave própria salva,
        // o plugin tenta por ela antes de mostrar o erro
        if (is_wp_error($texto) && thindex_config()['chave']) {
            $texto = thindex_perguntar_pela_chave($pergunta);
        }
    } else {
        $texto = thindex_perguntar_pela_chave($pergunta);
    }
    if (is_wp_error($texto)) {
        return $texto;
    }

    $texto = trim(preg_replace('/^```(json)?|```$/', '', trim($texto)));
    $json = json_decode($texto, true);
    if (!is_array($json) || !isset($json['escolhidos']) || !is_array($json['escolhidos'])) {
        return new WP_Error('thindex_formato', __('The AI did not answer in the expected format.', 'thesaurus-indexer-for-tainacan'));
    }
    return $json;
}

// a IA pode devolver só o termo ("cadeiras") ou o termo com o trecho ({"termo", "trecho"})
function thindex_escolhas($lista_da_ia)
{
    $escolhas = [];
    foreach ((array) $lista_da_ia as $escolha) {
        if (is_string($escolha)) {
            $escolhas[] = ['termo' => $escolha, 'trecho' => ''];
        } elseif (is_array($escolha) && isset($escolha['termo']) && is_string($escolha['termo'])) {
            $escolhas[] = ['termo' => $escolha['termo'], 'trecho' => is_string($escolha['trecho'] ?? null) ? $escolha['trecho'] : ''];
        }
    }
    return $escolhas;
}

// devolve as sugestões agrupadas por taxonomia, cada termo com o trecho que o justifica, e os conceitos sem par
function thindex_indexar($ficha, $taxonomias)
{
    $listas = '';
    foreach ($taxonomias as $i => $t) {
        $listas .= 'L' . ($i + 1) . ' – ' . $t['nome'] . ': ' . implode('; ', $t['termos']) . "\n";
    }
    $texto_da_ficha = implode("\n", $ficha);
    $pergunta = str_replace(['{listas}', '{ficha}'], [trim($listas), $texto_da_ficha], THINDEX_INSTRUCAO);

    $json = thindex_perguntar_ia($pergunta);
    if (is_wp_error($json)) {
        return $json;
    }

    // rede de segurança para os conceitos que a IA pôs em "sem_par":
    // - se o conceito existe numa lista, ele volta para as sugestões e sai de "sem_par";
    // - se ele contém um termo da lista ("madeira torneada" contém "madeira"), o termo geral é sugerido,
    //   e o conceito continua em "sem_par", porque pode valer como termo novo
    $sem_par = array_values(array_filter((array) ($json['sem_par'] ?? []), 'is_string'));
    $recuperados = [];

    $sugestoes = [];
    foreach ($taxonomias as $i => $t) {
        $termos = []; // termo => trecho
        foreach (thindex_escolhas($json['escolhidos']['L' . ($i + 1)] ?? []) as $escolha) {
            // confere cada termo na lista: o que a IA escrever fora dela é descartado
            $achado = thindex_termos_da_lista([$escolha['termo']], $t['termos']);
            if ($achado && !isset($termos[$achado[0]])) {
                $termos[$achado[0]] = $escolha['trecho'];
            }
        }
        foreach ($sem_par as $conceito) {
            $achado = thindex_termos_da_lista([$conceito], $t['termos']);
            if ($achado) {
                $recuperados[] = $conceito;
            } else {
                $achado = thindex_termos_contidos($conceito, $t['termos']);
            }
            foreach ($achado as $termo) {
                if (!isset($termos[$termo])) {
                    $termos[$termo] = $conceito;
                }
            }
        }
        if ($termos) {
            $itens = [];
            foreach ($termos as $termo => $trecho) {
                // o trecho só vale como prova se estiver escrito na ficha
                $itens[] = ['termo' => $termo, 'trecho' => $trecho, 'confirmado' => thindex_trecho_na_ficha($trecho, $texto_da_ficha)];
            }
            $sugestoes[] = ['id' => $t['id'], 'nome' => $t['nome'], 'termos' => $itens];
        }
    }

    return [
        'sugestoes' => $sugestoes,
        'sem_par' => array_values(array_diff($sem_par, $recuperados)),
    ];
}

// as mensagens dos provedores de IA são longas e técnicas: o museólogo vê uma frase curta,
// e o texto original fica em "Ver detalhes" para quem for resolver o problema
function thindex_mostrar_erro($erro)
{
    $codigo = $erro->get_error_code();
    $dados = $erro->get_error_data();
    $status = is_array($dados) ? (int) ($dados['status'] ?? 0) : 0;

    if (in_array($codigo, ['thindex_sem_ia', 'thindex_formato'], true)) {
        $curta = $erro->get_error_message();
    } elseif ($status === 401 || $status === 403) {
        $curta = __('The AI provider did not accept the key. Check the key in Settings → Connectors or Settings → Thesaurus Indexer.', 'thesaurus-indexer-for-tainacan');
    } elseif ($status === 429) {
        $curta = __('The usage limit of the AI account was reached. Try again later, or check the plan of the AI account.', 'thesaurus-indexer-for-tainacan');
    } elseif ($status >= 500 || $codigo === 'http_request_failed' || $codigo === 'prompt_network_error') {
        $curta = __('The AI provider did not answer. Try again in a few minutes.', 'thesaurus-indexer-for-tainacan');
    } else {
        $curta = __('The AI could not suggest terms for this item.', 'thesaurus-indexer-for-tainacan');
    }

    echo '<div class="notice notice-error"><p>' . esc_html($curta) . '</p>';
    if ($curta !== $erro->get_error_message()) {
        echo '<details style="margin-bottom:.5em"><summary>' . esc_html__('Show details', 'thesaurus-indexer-for-tainacan') . '</summary><p><code style="white-space:pre-wrap">'
            . esc_html($erro->get_error_message()) . '</code></p></details>';
    }
    echo '</div>';
}
