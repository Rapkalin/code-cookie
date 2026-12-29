<?php

/**
 * Featured image helpers.
 *
 * @package code-cookie
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('image_editor_output_format', 'code_cookie_webp_sub_sizes');
add_filter('render_block_core/image', 'code_cookie_content_image_source', 10, 2);

/**
 * Resized copies of uploaded JPEGs are written as WebP.
 *
 * @param array<string, string> $formats
 * @return array<string, string>
 */
function code_cookie_webp_sub_sizes(array $formats): array
{
    $formats['image/jpeg'] = 'image/webp';

    return $formats;
}

/**
 * Whether a post has a featured image that will actually render.
 *
 * has_post_thumbnail() only checks the meta row. A media file deleted from disk
 * leaves that row behind, so the card would emit an <img> pointing at a 404 and
 * collapse the layout — which is exactly what happened to the lost illustration
 * of "Astuce PHP // Traiter correctement la validation des booléens".
 */
function code_cookie_has_usable_thumbnail(int $postId): bool
{
    $thumbnailId = (int) get_post_thumbnail_id($postId);
    if ($thumbnailId === 0) {
        return false;
    }

    $file = get_attached_file($thumbnailId);

    return is_string($file) && $file !== '' && file_exists($file);
}

/**
 * Saved image blocks point at the original JPEG sub-size, which the media
 * metadata no longer knows: no dimensions, no srcset, and the heavy file. The
 * current source gives core what it needs to add all three.
 *
 * @param array<string, mixed> $block
 */
function code_cookie_content_image_source(string $content, array $block): string
{
    $imageId = (int) ($block['attrs']['id'] ?? 0);
    $size = (string) ($block['attrs']['sizeSlug'] ?? 'full');
    $source = $imageId !== 0 ? wp_get_attachment_image_src($imageId, $size) : false;

    $processor = new WP_HTML_Tag_Processor($content);
    if (!$processor->next_tag('img') || $processor->get_attribute('width') !== null) {
        return $content;
    }

    $uploads = wp_get_upload_dir();
    $url = is_array($source) ? $source[0] : (string) $processor->get_attribute('src');
    $file = str_replace($uploads['baseurl'], $uploads['basedir'], $url);
    if (!str_starts_with($file, $uploads['basedir']) || !file_exists($file)) {
        return $content;
    }

    // Blocks saved without a media id only know their address.
    if (!is_array($source)) {
        $dimensions = wp_getimagesize($file);
        $source = is_array($dimensions) ? [$url, $dimensions[0], $dimensions[1]] : null;
    }

    if (is_array($source)) {
        $processor->set_attribute('src', $source[0]);
        $processor->set_attribute('width', (string) $source[1]);
        $processor->set_attribute('height', (string) $source[2]);
    }

    return $processor->get_updated_html();
}

/**
 * Most posts already carry their cover inside the text: the template would
 * print it a second time.
 */
function code_cookie_shows_cover_in_content(int $postId): bool
{
    $thumbnailId = (int) get_post_thumbnail_id($postId);
    if ($thumbnailId === 0) {
        return false;
    }

    return has_block('core/post-featured-image', $postId)
        || preg_match('/\bwp-image-' . $thumbnailId . '\b/', (string) get_post_field('post_content', $postId)) === 1;
}
