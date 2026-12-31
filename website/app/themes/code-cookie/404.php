<?php

/**
 * "Ce cookie a expiré." — the 404 page.
 *
 * @package code-cookie
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>

<div class="cc-shell">
    <?php code_cookie_crumbs(); ?>

    <section class="cc-error">
        <?php get_template_part('components/bitten-cookie'); ?>

        <div class="cc-error__body">
            <p class="cc-error__code"><?php esc_html_e('404 — expired', 'code-cookie'); ?></p>
            <h1 class="cc-error__title"><?php esc_html_e('Ce cookie a expiré.', 'code-cookie'); ?></h1>
            <p class="cc-error__text">
                <?php esc_html_e('Quelqu’un l’a mangé, ou la date de péremption est passée. Dans les deux cas il n’en reste que des miettes — et les miettes, ça ne se ressert pas.', 'code-cookie'); ?>
            </p>
            <p class="cc-error__actions">
                <a class="cc-error__action" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Retourner au bocal', 'code-cookie'); ?></a>
                <a class="cc-error__action cc-error__action--outline" href="<?php echo esc_url(home_url('/?s=')); ?>"><?php esc_html_e('Chercher une miette', 'code-cookie'); ?></a>
            </p>
        </div>
    </section>
</div>

<?php
get_footer();
