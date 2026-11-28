<?php
/**
 * Plugin Name: Thesaurus Indexer for Tainacan
 * Description: Suggests indexing terms for Tainacan items from the taxonomies of each collection, based on the item text fields, using AI. Nothing is saved without confirmation.
 * Version: 0.4.0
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

define('THINDEX_DIR', __DIR__);

// os textos da tela estão em inglês no código; a tradução para português vai junto, em languages/,
// para funcionar também em quem instala pelo GitHub (no WordPress.org ela também pode vir do translate.wordpress.org)
add_action('init', function () {
    load_plugin_textdomain('thesaurus-indexer-for-tainacan', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

require_once THINDEX_DIR . '/includes/tesauro.php';
require_once THINDEX_DIR . '/includes/ia.php';
require_once THINDEX_DIR . '/includes/configuracoes.php';
require_once THINDEX_DIR . '/includes/tainacan.php';
require_once THINDEX_DIR . '/includes/pagina.php';
require_once THINDEX_DIR . '/includes/importar.php';
require_once THINDEX_DIR . '/includes/ficha.php';
