<?php

if (!defined('ABSPATH')) {
    exit;
}

// o vocabulário são as taxonomias que a coleção já usa no Tainacan.
// A IA escolhe termos dessas listas; aqui o plugin confere que cada termo devolvido existe de fato,
// tolerando só diferenças de maiúsculas, acentos e plural

const THINDEX_PLURAIS = [
    ['oes', 'ao'], ['aes', 'ao'], ['ais', 'al'], ['eis', 'el'],
    ['ois', 'ol'], ['ns', 'm'], ['s', ''],
];

function thindex_normalizar($texto)
{
    $texto = remove_accents(mb_strtolower($texto, 'UTF-8'));
    $texto = str_replace('-', ' ', $texto);
    return trim(preg_replace('/\s+/u', ' ', $texto));
}

function thindex_singular_palavra($palavra)
{
    if (mb_strlen($palavra) <= 3) {
        return $palavra;
    }
    foreach (THINDEX_PLURAIS as [$fim, $troca]) {
        if (substr($palavra, -strlen($fim)) === $fim) {
            return substr($palavra, 0, -strlen($fim)) . $troca;
        }
    }
    return $palavra;
}

// aproximação: reduz cada palavra ao singular pelas terminações mais comuns do português
// (o "s" final cobre também o inglês e o espanhol); serve só para tolerar diferenças da IA
function thindex_singular($chave)
{
    return implode(' ', array_map('thindex_singular_palavra', explode(' ', $chave)));
}

// devolve, para cada palavra, o termo da lista com o mesmo nome; o que não existe na lista fica de fora
function thindex_termos_da_lista($palavras, $lista)
{
    $mapa = [];
    foreach ($lista as $termo) {
        $chave = thindex_normalizar($termo);
        $mapa[$chave] = $termo;
        $mapa += [thindex_singular($chave) => $termo];
    }

    $achados = [];
    foreach ($palavras as $p) {
        if (!is_string($p)) {
            continue;
        }
        $chave = thindex_normalizar($p);
        $termo = $mapa[$chave] ?? $mapa[thindex_singular($chave)] ?? null;
        if ($termo !== null && !in_array($termo, $achados, true)) {
            $achados[] = $termo;
        }
    }
    return $achados;
}

// termos da lista que aparecem inteiros dentro do conceito, palavra por palavra e sem ligar para plural:
// "madeira torneada" contém "madeira"; "cadeira de balanço" contém "cadeiras"
function thindex_termos_contidos($conceito, $lista)
{
    $palavras = ' ' . thindex_singular(thindex_normalizar($conceito)) . ' ';
    $achados = [];
    foreach ($lista as $termo) {
        $chave = thindex_singular(thindex_normalizar($termo));
        if ($chave !== '' && strpos($palavras, ' ' . $chave . ' ') !== false) {
            $achados[] = $termo;
        }
    }
    return $achados;
}

// confere se o trecho citado pela IA está na ficha, sem ligar para maiúsculas, acentos e pontuação.
// A IA às vezes troca uma palavrinha ("na festa" em vez de "da festa"), então a conferência olha
// as palavras com 4 letras ou mais: todas precisam estar na ficha. Uma palavra que não aparece na
// ficha ("estrutura de metal" numa cadeira de madeira) é sinal de que a IA pode ter inventado
function thindex_trecho_na_ficha($trecho, $ficha)
{
    $palavras = function ($texto) {
        $texto = thindex_normalizar(preg_replace('/[^\p{L}\p{N}\s-]+/u', ' ', $texto));
        return array_filter(explode(' ', $texto), function ($p) {
            return mb_strlen($p) >= 4;
        });
    };
    $do_trecho = $palavras($trecho);
    if (!$do_trecho) {
        return false;
    }
    $da_ficha = array_flip($palavras($ficha));
    foreach ($do_trecho as $p) {
        if (!isset($da_ficha[$p])) {
            return false;
        }
    }
    return true;
}
