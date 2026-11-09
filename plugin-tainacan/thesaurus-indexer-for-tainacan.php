<?php
/**
 * Plugin Name: Thesaurus Indexer for Tainacan
 * Description: Suggests descriptors from the Brazilian Thesaurus of Information Science (TBCI) for Tainacan items, based on their title and description, using AI.
 * Version: 0.3.0
 * Author: João Victor R. Lisboa
 * Author URI: https://github.com/joaovictor-rl
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: tainacan
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: thesaurus-indexer-for-tainacan
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ITBCI_DIR', __DIR__);

// os textos da tela estão em inglês no código; a tradução para português vai junto, em languages/,
// para funcionar também em quem instala pelo GitHub (no WordPress.org ela também pode vir do translate.wordpress.org)
add_action('init', function () {
    load_plugin_textdomain('thesaurus-indexer-for-tainacan', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

require_once ITBCI_DIR . '/includes/tesauro.php';
require_once ITBCI_DIR . '/includes/ia.php';
require_once ITBCI_DIR . '/includes/configuracoes.php';
require_once ITBCI_DIR . '/includes/tainacan.php';
require_once ITBCI_DIR . '/includes/pagina.php';
