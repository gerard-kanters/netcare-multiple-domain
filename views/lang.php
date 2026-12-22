<?php

if (!defined('ABSPATH')) {
    exit;
}

?><select name="multiple-domain-domains[<?php echo esc_attr($count); ?>][lang]">
    <option value=""><?php esc_html_e('None', 'multiple-domain'); ?></option>
    <option value="" disabled="disabled">--</option>
    <?php foreach ($locales as $code => $name) : ?>
        <option
            value="<?php echo esc_attr($code); ?>"
            <?php if ($lang === $code) : ?>
                selected
            <?php endif; ?>
        ><?php echo esc_html($name); ?></option>
    <?php endforeach; ?>
</select>
