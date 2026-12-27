<?php

/**
 * A single post.
 *
 * @package code-cookie
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

while (have_posts()) :
    the_post();
    $kind = CookieKind::forPost(get_the_ID());
    ?>

    <div class="cc-shell">
        <?php code_cookie_crumbs(); ?>
    </div>

    <article <?php post_class('cc-shell cc-prose'); ?>>
        <header>
            <p>
                <span class="cc-badge <?php echo esc_attr($kind->flavour()->modifier('cc-badge')); ?>">
                    <?php echo esc_html(code_cookie_kind_label($kind)); ?>
                </span>
            </p>
            <h1><?php the_title(); ?></h1>
            <p class="cc-card__excerpt cc-prose__meta">
                <?php
                printf(
                    /* translators: %1$s: author name, %2$s: publication date. */
                    esc_html__('Par %1$s · %2$s', 'code-cookie'),
                    '<a href="' . esc_url(get_author_posts_url((int) get_the_author_meta('ID'))) . '" rel="author">' . esc_html(get_the_author()) . '</a>',
                    esc_html(get_the_date())
                );
                ?>
            </p>
        </header>

        <?php if (code_cookie_has_usable_thumbnail(get_the_ID()) && !code_cookie_shows_cover_in_content(get_the_ID())) : ?>
            <?php the_post_thumbnail('large'); ?>
        <?php endif; ?>

        <div class="entry-content">
            <?php the_content(); ?>
        </div>

        <footer>
            <?php the_tags('<p class="cc-card__excerpt cc-prose__meta">' . esc_html__('Pépites :', 'code-cookie') . ' ', ', ', '</p>'); ?>
        </footer>
    </article>

    <div class="cc-shell cc-prose">
        <?php
        if (comments_open() || get_comments_number()) {
            comments_template();
        }
        ?>
    </div>

    <?php
endwhile;

get_footer();
