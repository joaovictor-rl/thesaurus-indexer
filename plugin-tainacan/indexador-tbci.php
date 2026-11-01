<?php
/**
 * Plugin Name: Indexador TBCI para Tainacan
 * Description: Sugere descritores do Tesauro Brasileiro de Ciência da Informação (TBCI) para os itens do Tainacan, a partir do título e da descrição, usando IA.
 * Version: 0.2.0
 * Author: João Victor R. Lisboa
 * Author URI: https://github.com/joaovictor-rl
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: tainacan
 * License: GPLv3
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ITBCI_DIR', __DIR__);

require_once ITBCI_DIR . '/includes/tesauro.php';
require_once ITBCI_DIR . '/includes/ia.php';
require_once ITBCI_DIR . '/includes/configuracoes.php';
require_once ITBCI_DIR . '/includes/tainacan.php';
require_once ITBCI_DIR . '/includes/pagina.php';
