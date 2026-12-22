<?php

if (!defined('ABSPATH')) {
    exit;
}

?><p class="multiple-domain-domain">
    <select
        name="multiple-domain-domains[<?php echo esc_attr($count); ?>][protocol]"
        title="<?php esc_attr_e('Protocol', 'multiple-domain'); ?>"
    >
        <option
            value="auto"
            <?php if (empty($protocol) || $protocol === 'auto') : ?>
                selected
            <?php endif; ?>
        >Auto</option>
        <option
            value="http"
            <?php if ($protocol === 'http') : ?>
                selected
            <?php endif; ?>
        >http://</option>
        <option
            value="https"
            <?php if ($protocol === 'https') : ?>
                selected
            <?php endif; ?>
        >https://</option>
    </select>
    <input
        type="text"
        name="multiple-domain-domains[<?php echo esc_attr($count); ?>][host]"
        value="<?php echo esc_attr($host); ?>"
        class="regular-text code"
        placeholder="example.com"
        title="<?php esc_attr_e('Domain', 'multiple-domain'); ?>"
    >
    <input
        type="text"
        name="multiple-domain-domains[<?php echo esc_attr($count); ?>][base]"
        value="<?php echo esc_attr($base); ?>"
        class="regular-text code"
        placeholder="/base/path" title="<?php esc_attr_e('Base path restriction', 'multiple-domain'); ?>"
    >
    <?php echo $langField; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped in the lang view. ?>
    <button type="button" class="button multiple-domain-remove">
        <span class="required"><?php esc_html_e('Remove', 'multiple-domain'); ?></span>
    </button>
</p>
