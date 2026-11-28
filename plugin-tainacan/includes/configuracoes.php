<?php

if (!defined('ABSPATH')) {
    exit;
}

function thindex_config()
{
    return [
        'url' => get_option('thindex_url') ?: 'https://api.groq.com/openai/v1',
        'chave' => get_option('thindex_chave', ''),
        'modelo' => get_option('thindex_modelo') ?: 'openai/gpt-oss-120b',
    ];
}

add_action('admin_init', function () {
    register_setting('thindex', 'thindex_url', ['sanitize_callback' => 'esc_url_raw']);
    register_setting('thindex', 'thindex_chave', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('thindex', 'thindex_modelo', ['sanitize_callback' => 'sanitize_text_field']);
});

add_action('admin_menu', function () {
    add_options_page(__('Thesaurus Indexer', 'thesaurus-indexer-for-tainacan'), __('Thesaurus Indexer', 'thesaurus-indexer-for-tainacan'), 'manage_options', 'thindex-config', 'thindex_tela_config');
});

function thindex_tela_config()
{
    $config = thindex_config();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Thesaurus Indexer settings', 'thesaurus-indexer-for-tainacan'); ?></h1>
        <p><?php esc_html_e('The plugin suggests terms from the taxonomies each collection already uses in Tainacan. There is no vocabulary to upload: the better the taxonomies of the collection, the better the suggestions.', 'thesaurus-indexer-for-tainacan'); ?></p>
        <h2><?php esc_html_e('AI', 'thesaurus-indexer-for-tainacan'); ?></h2>
        <?php if (thindex_conectores_disponiveis()) : ?>
            <div class="notice notice-success inline"><p><?php esc_html_e('The AI connectors of WordPress are configured, and the plugin is using them. The key below is not needed.', 'thesaurus-indexer-for-tainacan'); ?></p></div>
        <?php else : ?>
            <p><?php esc_html_e('If your WordPress has AI connectors (Settings → Connectors, from WordPress 7.0), configure one there and the plugin uses it automatically. Otherwise, add a key from any OpenAI-compatible API below. The default is Groq, which has a free plan. Create a key at:', 'thesaurus-indexer-for-tainacan'); ?>
                <a href="https://console.groq.com/keys" target="_blank" rel="noopener">console.groq.com/keys</a></p>
        <?php endif; ?>
        <p><?php esc_html_e('The text fields of each item you index, and the terms of the collection taxonomies, are sent to this API.', 'thesaurus-indexer-for-tainacan'); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields('thindex'); ?>
            <table class="form-table">
                <tr>
                    <th><label for="thindex_url"><?php esc_html_e('API URL', 'thesaurus-indexer-for-tainacan'); ?></label></th>
                    <td><input type="url" id="thindex_url" name="thindex_url" class="regular-text" value="<?php echo esc_attr($config['url']); ?>"></td>
                </tr>
                <tr>
                    <th><label for="thindex_chave"><?php esc_html_e('API key', 'thesaurus-indexer-for-tainacan'); ?></label></th>
                    <td><input type="password" id="thindex_chave" name="thindex_chave" class="regular-text" value="<?php echo esc_attr($config['chave']); ?>" autocomplete="off"></td>
                </tr>
                <tr>
                    <th><label for="thindex_modelo"><?php esc_html_e('Model', 'thesaurus-indexer-for-tainacan'); ?></label></th>
                    <td><input type="text" id="thindex_modelo" name="thindex_modelo" class="regular-text" value="<?php echo esc_attr($config['modelo']); ?>"></td>
                </tr>
            </table>
            <?php submit_button(__('Save settings', 'thesaurus-indexer-for-tainacan')); ?>
        </form>
    </div>
    <?php
}
