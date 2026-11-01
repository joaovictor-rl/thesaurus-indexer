<?php

if (!defined('ABSPATH')) {
    exit;
}

const ITBCI_PLURAIS = [
    ['oes', 'ao'], ['aes', 'ao'], ['ais', 'al'], ['eis', 'el'],
    ['ois', 'ol'], ['ns', 'm'], ['s', ''],
];

function itbci_normalizar($texto)
{
    $texto = remove_accents(mb_strtolower($texto, 'UTF-8'));
    $texto = str_replace('-', ' ', $texto);
    return trim(preg_replace('/\s+/u', ' ', $texto));
}

function itbci_singular_palavra($palavra)
{
    if (mb_strlen($palavra) <= 3) {
        return $palavra;
    }
    foreach (ITBCI_PLURAIS as [$fim, $troca]) {
        if (substr($palavra, -strlen($fim)) === $fim) {
            return substr($palavra, 0, -strlen($fim)) . $troca;
        }
    }
    return $palavra;
}

// aproximação: reduz cada palavra ao singular pelas terminações mais comuns
function itbci_singular($chave)
{
    return implode(' ', array_map('itbci_singular_palavra', explode(' ', $chave)));
}

// mapa "termo normalizado" => descritor do TBCI (remissivas USE apontam para o descritor)
function itbci_mapa()
{
    static $mapa = null;
    if ($mapa !== null) {
        return $mapa;
    }

    $termos = json_decode(file_get_contents(ITBCI_DIR . '/tbci.json'), true);
    $mapa = [];
    foreach ($termos as $t) {
        if (!$t['use']) {
            $destino = $t['termo'];
        } elseif (count($t['use']) === 1) {
            $destino = $t['use'][0];
        } else {
            continue; // USE com mais de uma opção é ambíguo
        }
        $chave = itbci_normalizar($t['termo']);
        $mapa[$chave] = $destino;
        $singular = itbci_singular($chave);
        if (!isset($mapa[$singular])) {
            $mapa[$singular] = $destino;
        }
    }
    return $mapa;
}

function itbci_descritores($palavras)
{
    $mapa = itbci_mapa();
    $achados = [];
    foreach ($palavras as $p) {
        $chave = itbci_normalizar($p);
        $destino = $mapa[$chave] ?? $mapa[itbci_singular($chave)] ?? null;
        if ($destino && !in_array($destino, $achados, true)) {
            $achados[] = $destino;
        }
    }
    return $achados;
}
