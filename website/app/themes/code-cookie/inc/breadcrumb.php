<?php

/**
 * "Les miettes" — the breadcrumb trail.
 *
 * @package code-cookie
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shared by the visible trail and its structured data.
 *
 * @return list<array{label: string, url: string}>
 */
function code_cookie_trail(): array
{
    if (is_front_page()) {
        return [];
    }

    $trail = [['label' => __('Accueil', 'code-cookie'), 'url' => home_url('/')]];

    if (is_singular('post')) {
        $kind = CookieKind::forPost(get_queried_object_id());
        $term = get_category_by_slug($kind->value);
        $trail[] = [
            'label' => code_cookie_kind_label($kind),
            'url' => $term instanceof WP_Term ? get_category_link($term) : '',
        ];
        $trail[] = ['label' => get_the_title(get_queried_object_id()), 'url' => ''];
    } elseif (is_category() || is_tag()) {
        $trail[] = ['label' => single_term_title('', false), 'url' => ''];
    } elseif (is_author()) {
        $trail[] = ['label' => (string) get_the_author_meta('display_name', get_queried_object_id()), 'url' => ''];
    } elseif (is_search()) {
        $trail[] = ['label' => __('Recherche', 'code-cookie'), 'url' => ''];
    } elseif (is_404()) {
        $trail[] = ['label' => __('Cookie expiré', 'code-cookie'), 'url' => ''];
    } elseif (is_archive()) {
        $trail[] = ['label' => wp_strip_all_tags(get_the_archive_title()), 'url' => ''];
    } else {
        $trail[] = ['label' => get_the_title(get_queried_object_id()), 'url' => ''];
    }

    return $trail;
}

function code_cookie_crumbs(): void
{
    $trail = code_cookie_trail();
    if ($trail === []) {
        return;
    }

    $last = array_key_last($trail);
    ?>
    <nav class="cc-crumbs" aria-label="<?php esc_attr_e('Fil d’Ariane', 'code-cookie'); ?>">
        <svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true" focusable="false">
            <circle cx="3" cy="7" r="1.6" fill="currentColor"></circle>
            <circle cx="7.5" cy="5" r="1.1" fill="currentColor"></circle>
            <circle cx="11" cy="8.5" r="1.4" fill="currentColor"></circle>
        </svg>
        <?php foreach ($trail as $index => $crumb) : ?>
            <?php if ($crumb['url'] !== '' && $index !== $last) : ?>
                <a href="<?php echo esc_url($crumb['url']); ?>"><?php echo esc_html($crumb['label']); ?></a>
            <?php else : ?>
                <span class="cc-crumbs__here"<?php echo $index === $last ? ' aria-current="page"' : ''; ?>><?php echo esc_html($crumb['label']); ?></span>
            <?php endif; ?>
            <?php if ($index !== $last) : ?>
                <span aria-hidden="true">·</span>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <?php
}
