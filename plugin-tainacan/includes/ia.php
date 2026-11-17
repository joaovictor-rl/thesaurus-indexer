<?php

if (!defined('ABSPATH')) {
    exit;
}

// a IA recebe as listas de termos da coleção e escolhe só entre elas; sinônimos e variações
// ("cadeira de balanço" -> "cadeiras") ficam por conta dela, mas o termo final sempre vem da lista
const THINDEX_INSTRUCAO = 'Você ajuda a indexar itens de acervos de museus, arquivos e bibliotecas.
Leia a ficha do item e escolha, em cada lista abaixo, os termos que descrevem o item.
Regras:
- Use só termos que estão nas listas, escritos exatamente como aparecem.
- Se um conceito do item for mais específico que um termo da lista, escolha o termo da lista
  (por exemplo, "madeira torneada" -> "madeira"; "cadeira de balanço" -> "cadeiras").
- Use só o que está escrito na ficha; não deduza estilo, autor, época ou local que o texto não informe.
- Se nenhum termo de uma lista servir, deixe essa lista vazia.
- Em "sem_par", liste até 5 conceitos importantes do item que não existem em nenhuma lista, no idioma da ficha.
Responda apenas com JSON neste formato:
{"escolhidos": {"L1": ["..."], "L2": []}, "sem_par": ["..."]}

{listas}

Ficha do item:
{ficha}';

function thindex_perguntar_ia($pergunta)
{
    $config = thindex_config();
    if (!$config['chave']) {
        return new WP_Error('thindex', __('Add your API key in Settings → Thesaurus Indexer.', 'thesaurus-indexer-for-tainacan'));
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
        return new WP_Error('thindex', sprintf(
            /* translators: %s: error message returned by the API */
            __('The API returned an error: %s', 'thesaurus-indexer-for-tainacan'),
            $dados['error']['message'] ?? __('no details', 'thesaurus-indexer-for-tainacan')
        ));
    }

    $texto = trim($dados['choices'][0]['message']['content'] ?? '');
    $texto = trim(preg_replace('/^```(json)?|```$/', '', $texto));
    $json = json_decode($texto, true);
    if (!is_array($json) || !isset($json['escolhidos']) || !is_array($json['escolhidos'])) {
        return new WP_Error('thindex', __('The AI did not answer in the expected format.', 'thesaurus-indexer-for-tainacan'));
    }
    return $json;
}

// devolve as sugestões agrupadas por taxonomia e os conceitos sem par
function thindex_indexar($ficha, $taxonomias)
{
    $listas = '';
    foreach ($taxonomias as $i => $t) {
        $listas .= 'L' . ($i + 1) . ' – ' . $t['nome'] . ': ' . implode('; ', $t['termos']) . "\n";
    }
    $pergunta = str_replace(['{listas}', '{ficha}'], [trim($listas), implode("\n", $ficha)], THINDEX_INSTRUCAO);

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
        // confere cada termo na lista: o que a IA escrever fora dela é descartado
        $escolhidos = (array) ($json['escolhidos']['L' . ($i + 1)] ?? []);
        $termos = thindex_termos_da_lista($escolhidos, $t['termos']);
        foreach ($sem_par as $conceito) {
            $achado = thindex_termos_da_lista([$conceito], $t['termos']);
            if ($achado) {
                $recuperados[] = $conceito;
            } else {
                $achado = thindex_termos_contidos($conceito, $t['termos']);
            }
            foreach ($achado as $termo) {
                if (!in_array($termo, $termos, true)) {
                    $termos[] = $termo;
                }
            }
        }
        if ($termos) {
            $sugestoes[] = ['id' => $t['id'], 'nome' => $t['nome'], 'termos' => $termos];
        }
    }

    return [
        'sugestoes' => $sugestoes,
        'sem_par' => array_values(array_diff($sem_par, $recuperados)),
    ];
}
