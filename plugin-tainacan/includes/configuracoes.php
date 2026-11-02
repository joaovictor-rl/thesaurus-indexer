<?php

if (!defined('ABSPATH')) {
    exit;
}

function itbci_config()
{
    return [
        'url' => get_option('itbci_url') ?: 'https://api.groq.com/openai/v1',
        'chave' => get_option('itbci_chave', ''),
        'modelo' => get_option('itbci_modelo') ?: 'openai/gpt-oss-120b',
    ];
}

add_action('admin_init', function () {
    register_setting('itbci', 'itbci_url', ['sanitize_callback' => 'esc_url_raw']);
    register_setting('itbci', 'itbci_chave', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('itbci', 'itbci_modelo', ['sanitize_callback' => 'sanitize_text_field']);
});

add_action('admin_menu', function () {
    add_options_page(__('TBCI Indexer', 'indexador-tbci-para-tainacan'), __('TBCI Indexer', 'indexador-tbci-para-tainacan'), 'manage_options', 'itbci-config', 'itbci_tela_config');
});

function itbci_tela_config()
{
    $config = itbci_config();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('TBCI Indexer settings', 'indexador-tbci-para-tainacan'); ?></h1>
        <p><?php esc_html_e('Any OpenAI-compatible API works. The default is Groq, which has a free plan. Create a key at:', 'indexador-tbci-para-tainacan'); ?>
            <a href="https://console.groq.com/keys" target="_blank" rel="noopener">console.groq.com/keys</a></p>
        <p><?php esc_html_e('The title and description of each item you index are sent to this API.', 'indexador-tbci-para-tainacan'); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields('itbci'); ?>
            <table class="form-table">
                <tr>
                    <th><label for="itbci_url"><?php esc_html_e('API URL', 'indexador-tbci-para-tainacan'); ?></label></th>
                    <td><input type="url" id="itbci_url" name="itbci_url" class="regular-text" value="<?php echo esc_attr($config['url']); ?>"></td>
                </tr>
                <tr>
                    <th><label for="itbci_chave"><?php esc_html_e('API key', 'indexador-tbci-para-tainacan'); ?></label></th>
                    <td><input type="password" id="itbci_chave" name="itbci_chave" class="regular-text" value="<?php echo esc_attr($config['chave']); ?>" autocomplete="off"></td>
                </tr>
                <tr>
                    <th><label for="itbci_modelo"><?php esc_html_e('Model', 'indexador-tbci-para-tainacan'); ?></label></th>
                    <td><input type="text" id="itbci_modelo" name="itbci_modelo" class="regular-text" value="<?php echo esc_attr($config['modelo']); ?>"></td>
                </tr>
            </table>
            <?php submit_button(__('Save settings', 'indexador-tbci-para-tainacan')); ?>
        </form>
    </div>
    <?php
}
