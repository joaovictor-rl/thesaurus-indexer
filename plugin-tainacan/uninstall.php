<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// apaga só as configurações; as taxonomias e os termos aplicados ficam, porque fazem parte do acervo
delete_option('thindex_url');
delete_option('thindex_chave');
delete_option('thindex_modelo');
