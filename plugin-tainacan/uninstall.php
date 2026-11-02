<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// apaga só as configurações; a taxonomia e os termos aplicados ficam, porque já fazem parte do acervo
delete_option('itbci_url');
delete_option('itbci_chave');
delete_option('itbci_modelo');
