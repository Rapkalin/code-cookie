<?php

/**
 * Search engines, answer engines and sharing: no SEO plugin on the site.
 *
 * @package code-cookie
 */

if (!defined('ABSPATH')) {
    exit;
}

const CODE_COOKIE_DESCRIPTION_LENGTH = 160;
const CODE_COOKIE_TITLE_LENGTH = 65;

add_action('init', 'code_cookie_page_excerpts');
add_action('wp_head', 'code_cookie_seo_tags', 5);
add_action('wp_head', 'code_cookie_structured_data', 6);
add_filter('document_title_parts', 'code_cookie_disambiguate_title');
add_filter('document_title_parts', 'code_cookie_short_title', 20);
add_action('template_redirect', 'code_cookie_redirect_paged_home');

/**
 * A page's excerpt is its meta description, so it has to be editable.
 */
function code_cookie_page_excerpts(): void
{
    add_post_type_support('page', 'excerpt');
}

function code_cookie_plain_text(string $text): string
{
    $text = html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return trim((string) preg_replace('/\s+/u', ' ', $text));
}

/**
 * Cut on a word boundary: a description ending mid-word reads as a defect.
 */
function code_cookie_shorten(string $text): string
{
    $text = code_cookie_plain_text($text);
    if (mb_strlen($text) <= CODE_COOKIE_DESCRIPTION_LENGTH) {
        return $text;
    }

    $cut = mb_substr($text, 0, CODE_COOKIE_DESCRIPTION_LENGTH - 1);
    $space = mb_strrpos($cut, ' ');

    return rtrim(mb_substr($cut, 0, $space === false ? null : $space), ' ,;:.') . '…';
}

function code_cookie_meta_description(): string
{
    if (is_search() || is_404()) {
        return '';
    }

    $object = get_queried_object();

    if ($object instanceof WP_Post) {
        if (post_password_required($object)) {
            return '';
        }

        $text = $object->post_excerpt !== '' ? $object->post_excerpt : strip_shortcodes(excerpt_remove_blocks($object->post_content));

        return code_cookie_shorten($text);
    }

    if ($object instanceof WP_Term) {
        if ($object->description !== '') {
            return code_cookie_shorten($object->description);
        }

        return code_cookie_shorten(sprintf(
            /* translators: 1: number of posts, 2: term name, 3: site name. */
            _n('%1$d article sur « %2$s » dans le bocal de %3$s.', '%1$d articles sur « %2$s » dans le bocal de %3$s.', $object->count, 'code-cookie'),
            $object->count,
            code_cookie_term_title($object),
            get_bloginfo('name')
        ));
    }

    if ($object instanceof WP_User) {
        $bio = (string) get_the_author_meta('description', $object->ID);

        return $bio !== '' ? code_cookie_shorten($bio) : code_cookie_shorten(sprintf(
            /* translators: 1: author name, 2: site name. */
            __('Tous les articles de %1$s sur %2$s.', 'code-cookie'),
            $object->display_name,
            get_bloginfo('name')
        ));
    }

    return '';
}

/**
 * A static homepage answers 200 on /page/N/ with the same content, whatever N.
 */
function code_cookie_redirect_paged_home(): void
{
    if (is_front_page() && !is_home() && max((int) get_query_var('page'), (int) get_query_var('paged')) > 1) {
        wp_safe_redirect(home_url('/'), 301);
        exit;
    }
}

/**
 * Core only prints a canonical link on singular views.
 */
function code_cookie_canonical_url(): string
{
    if (is_search() || is_404()) {
        return '';
    }

    if (is_singular()) {
        return (string) wp_get_canonical_url();
    }

    $url = get_pagenum_link(max(1, (int) get_query_var('paged')), false);

    return (string) strtok($url, '?');
}

/**
 * @return array{url: string, width: int, height: int, alt: string}
 */
function code_cookie_share_image(): array
{
    $postId = is_singular() ? (int) get_queried_object_id() : 0;

    if ($postId !== 0 && code_cookie_has_usable_thumbnail($postId)) {
        $imageId = (int) get_post_thumbnail_id($postId);
        $source = wp_get_attachment_image_src($imageId, 'large');
        if (is_array($source)) {
            return [
                'url' => $source[0],
                'width' => (int) $source[1],
                'height' => (int) $source[2],
                'alt' => code_cookie_plain_text((string) get_post_meta($imageId, '_wp_attachment_image_alt', true)),
            ];
        }
    }

    return [
        'url' => get_template_directory_uri() . '/assets/images/share.png',
        'width' => 1200,
        'height' => 630,
        'alt' => get_bloginfo('name'),
    ];
}

function code_cookie_seo_tags(): void
{
    $description = code_cookie_meta_description();
    $canonical = code_cookie_canonical_url();
    $image = code_cookie_share_image();

    if ($description !== '') {
        printf('<meta name="description" content="%s">' . "\n", esc_attr($description));
    }

    if ($canonical === '') {
        return;
    }

    if (!is_singular()) {
        printf('<link rel="canonical" href="%s">' . "\n", esc_url($canonical));
    }

    $properties = [
        'og:site_name' => get_bloginfo('name'),
        'og:locale' => get_locale(),
        'og:type' => is_singular('post') ? 'article' : 'website',
        'og:title' => code_cookie_plain_text(wp_get_document_title()),
        'og:description' => $description,
        'og:url' => $canonical,
        'og:image' => $image['url'],
        'og:image:width' => (string) $image['width'],
        'og:image:height' => (string) $image['height'],
        'og:image:alt' => $image['alt'],
    ];

    if (is_singular('post')) {
        $properties['article:published_time'] = (string) get_the_date('c', get_queried_object_id());
        $properties['article:modified_time'] = (string) get_the_modified_date('c', get_queried_object_id());
    }

    foreach (array_filter($properties, static fn (string $value): bool => $value !== '') as $property => $value) {
        printf('<meta property="%s" content="%s">' . "\n", esc_attr($property), esc_attr($value));
    }

    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}

/**
 * @return array<string, mixed>
 */
function code_cookie_person(int $userId): array
{
    return array_filter([
        '@type' => 'Person',
        '@id' => get_author_posts_url($userId) . '#person',
        'name' => get_the_author_meta('display_name', $userId),
        'url' => get_author_posts_url($userId),
        'description' => code_cookie_plain_text((string) get_the_author_meta('description', $userId)),
    ]);
}

function code_cookie_structured_data(): void
{
    if (is_search() || is_404()) {
        return;
    }

    $home = home_url('/');
    $organizationId = $home . '#organization';
    $websiteId = $home . '#website';

    $graph = [
        [
            '@type' => 'Organization',
            '@id' => $organizationId,
            'name' => get_bloginfo('name'),
            'url' => $home,
            'logo' => get_template_directory_uri() . '/assets/icons/cookie.svg',
        ],
        array_filter([
            '@type' => 'WebSite',
            '@id' => $websiteId,
            'name' => get_bloginfo('name'),
            'description' => get_bloginfo('description'),
            'url' => $home,
            'inLanguage' => get_bloginfo('language'),
            'publisher' => ['@id' => $organizationId],
        ]),
    ];

    $object = get_queried_object();

    if (is_singular('post') && $object instanceof WP_Post) {
        $topic = code_cookie_topic($object->ID);
        $tags = get_the_tags($object->ID);
        $graph[] = array_filter([
            '@type' => 'BlogPosting',
            '@id' => get_permalink($object) . '#article',
            'headline' => code_cookie_plain_text(get_the_title($object)),
            'description' => code_cookie_meta_description(),
            'image' => code_cookie_share_image()['url'],
            'datePublished' => get_the_date('c', $object),
            'dateModified' => get_the_modified_date('c', $object),
            'author' => code_cookie_person((int) $object->post_author),
            'publisher' => ['@id' => $organizationId],
            'isPartOf' => ['@id' => $websiteId],
            'mainEntityOfPage' => get_permalink($object),
            'inLanguage' => get_bloginfo('language'),
            'articleSection' => $topic instanceof WP_Term ? $topic->name : '',
            'keywords' => is_array($tags) ? wp_list_pluck($tags, 'name') : [],
        ]);
    }

    if (is_author() && $object instanceof WP_User) {
        $graph[] = [
            '@type' => 'ProfilePage',
            'url' => get_author_posts_url($object->ID),
            'mainEntity' => code_cookie_person($object->ID),
        ];
    }

    $trail = code_cookie_trail();
    if (count($trail) > 1) {
        $items = [];
        foreach ($trail as $index => $crumb) {
            $items[] = array_filter([
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => code_cookie_plain_text($crumb['label']),
                'item' => $crumb['url'],
            ]);
        }
        $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    printf(
        '<script type="application/ld+json">%s</script>' . "\n",
        wp_json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        )
    );
}

/**
 * The taxonomy repeats "Backend", "Git"… under both families and among the
 * tags: the family tells them apart in titles and descriptions.
 */
function code_cookie_term_title(WP_Term $term): string
{
    if ($term->taxonomy === 'post_tag') {
        /* translators: %s: tag name. */
        return sprintf(__('%s (étiquette)', 'code-cookie'), $term->name);
    }

    $parent = $term->parent !== 0 ? get_term($term->parent) : null;

    return $parent instanceof WP_Term ? sprintf('%s (%s)', $term->name, $parent->name) : $term->name;
}

/**
 * @param array<string, string> $parts
 * @return array<string, string>
 */
function code_cookie_disambiguate_title(array $parts): array
{
    $object = get_queried_object();

    if ($object instanceof WP_Term) {
        $parts['title'] = code_cookie_term_title($object);
    }

    return $parts;
}

/**
 * The "Titre court" field wins, then the site name goes when the whole is still
 * longer than what search engines display.
 *
 * @param array<string, string> $parts
 * @return array<string, string>
 */
function code_cookie_short_title(array $parts): array
{
    if (is_singular() || is_home()) {
        $short = trim((string) get_post_meta(get_queried_object_id(), 'seo_title', true));
        if ($short !== '') {
            $parts[is_front_page() ? 'tagline' : 'title'] = $short;
        }
    }

    if (isset($parts['site']) && mb_strlen(code_cookie_plain_text(implode(' – ', $parts))) > CODE_COOKIE_TITLE_LENGTH) {
        unset($parts['site']);
    }

    return $parts;
}
