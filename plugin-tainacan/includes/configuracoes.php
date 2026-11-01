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
    add_options_page('Indexador TBCI', 'Indexador TBCI', 'manage_options', 'itbci-config', 'itbci_tela_config');
});

function itbci_tela_config()
{
    $config = itbci_config();
    ?>
    <div class="wrap">
        <h1>Indexador TBCI — configurações</h1>
        <p>Qualquer API compatível com a da OpenAI funciona. O padrão é o Groq, que tem plano gratuito:
            crie a chave em <a href="https://console.groq.com/keys" target="_blank" rel="noopener">console.groq.com/keys</a>.</p>
        <form method="post" action="options.php">
            <?php settings_fields('itbci'); ?>
            <table class="form-table">
                <tr>
                    <th><label for="itbci_url">Endereço da API</label></th>
                    <td><input type="url" id="itbci_url" name="itbci_url" class="regular-text" value="<?php echo esc_attr($config['url']); ?>"></td>
                </tr>
                <tr>
                    <th><label for="itbci_chave">Chave da API</label></th>
                    <td><input type="password" id="itbci_chave" name="itbci_chave" class="regular-text" value="<?php echo esc_attr($config['chave']); ?>" autocomplete="off"></td>
                </tr>
                <tr>
                    <th><label for="itbci_modelo">Modelo</label></th>
                    <td><input type="text" id="itbci_modelo" name="itbci_modelo" class="regular-text" value="<?php echo esc_attr($config['modelo']); ?>"></td>
                </tr>
            </table>
            <?php submit_button('Salvar configurações'); ?>
        </form>
    </div>
    <?php
}
