<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// apaga as configurações de versões antigas (chave de API própria); as taxonomias e os termos aplicados ficam,
// porque fazem parte do acervo
delete_option('thindex_url');
delete_option('thindex_chave');
delete_option('thindex_modelo');
