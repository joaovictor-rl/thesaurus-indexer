<?php

if (!defined('ABSPATH')) {
    exit;
}

const ITBCI_INSTRUCAO = 'Você é um indexador de documentos de Ciência da Informação.
Leia o título e o resumo abaixo e liste de 3 a 8 conceitos principais do documento.
Escreva cada conceito como um termo curto em português, no estilo de um tesauro
(substantivos, de preferência no plural, como "bibliotecas universitárias").
Responda apenas com JSON neste formato: {"conceitos": ["...", "..."]}

Título: {titulo}
Resumo: {resumo}';

function itbci_extrair_conceitos($titulo, $resumo)
{
    $config = itbci_config();
    if (!$config['chave']) {
        return new WP_Error('itbci', __('Add your API key in Settings → Thesaurus Indexer.', 'thesaurus-indexer-for-tainacan'));
    }

    $resposta = wp_remote_post(rtrim($config['url'], '/') . '/chat/completions', [
        'timeout' => 60,
        'headers' => [
            'Authorization' => 'Bearer ' . $config['chave'],
            'Content-Type' => 'application/json',
        ],
        'body' => wp_json_encode([
            'model' => $config['modelo'],
            'max_tokens' => 1000,
            'messages' => [[
                'role' => 'user',
                'content' => str_replace(['{titulo}', '{resumo}'], [$titulo, $resumo], ITBCI_INSTRUCAO),
            ]],
        ]),
    ]);
    if (is_wp_error($resposta)) {
        return $resposta;
    }

    $dados = json_decode(wp_remote_retrieve_body($resposta), true);
    if (wp_remote_retrieve_response_code($resposta) !== 200) {
        return new WP_Error('itbci', sprintf(
            /* translators: %s: error message returned by the API */
            __('The API returned an error: %s', 'thesaurus-indexer-for-tainacan'),
            $dados['error']['message'] ?? __('no details', 'thesaurus-indexer-for-tainacan')
        ));
    }

    $texto = trim($dados['choices'][0]['message']['content'] ?? '');
    $texto = trim(preg_replace('/^```(json)?|```$/', '', $texto));
    $json = json_decode($texto, true);
    if (!isset($json['conceitos']) || !is_array($json['conceitos'])) {
        return new WP_Error('itbci', __('The AI did not answer in the expected format.', 'thesaurus-indexer-for-tainacan'));
    }
    return array_values(array_filter($json['conceitos'], 'is_string'));
}

function itbci_indexar($titulo, $resumo)
{
    $conceitos = itbci_extrair_conceitos($titulo, $resumo);
    if (is_wp_error($conceitos)) {
        return $conceitos;
    }

    $sem_par = array_values(array_filter($conceitos, function ($c) {
        return !itbci_descritores([$c]);
    }));
    return [
        'descritores' => itbci_descritores($conceitos),
        'sem_par' => $sem_par,
    ];
}
