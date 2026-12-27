<?php if (!defined('ABSPATH')) { exit; } ?>
<?php $fieldId = wp_unique_id('cc-search-field-'); ?>
<form role="search" method="get" class="cc-search" action="<?php echo esc_url(home_url('/')); ?>"
    <?php if (!empty($args['aria_label'])) : ?>aria-label="<?php echo esc_attr($args['aria_label']); ?>"<?php endif; ?>>
    <label class="screen-reader-text" for="<?php echo esc_attr($fieldId); ?>">
        <?php esc_html_e('Chercher une miette', 'code-cookie'); ?>
    </label>
    <input id="<?php echo esc_attr($fieldId); ?>" type="search" name="s"
           value="<?php echo esc_attr(get_search_query()); ?>"
           placeholder="<?php esc_attr_e('Une miette ?', 'code-cookie'); ?>">
</form>
