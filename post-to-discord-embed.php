<?php
/*
 * Plugin Name: Post to Discord (Embed)
 * Description: Announces new WordPress posts on Discord using a rich embed message with image support and dynamic keyword → Discord ID mappings.
 * Version: 1.0
 * Author: IKKETIM.NL
  * Author URI: https://IKKETIM.NL
 * License: GPL2
*/

// Include admin page
require_once plugin_dir_path(__FILE__) . 'discord-mappings-admin.php';

/**
 * Core sending function
 */
function send_discord_embed($post, $is_test = false) {
    $webhookURL = get_option('discord_webhook_url_embed');
    if (!$webhookURL) return false;

    $authorName = get_the_author_meta('display_name', $post->post_author);
    $postTitle = $post->post_title ?: 'Test Message';
    $permalink = $is_test ? home_url() : get_permalink($post->ID);
	$site_name = $is_test ? : get_bloginfo('name');

    // Original content preserved
    $original_content = $is_test ? "✅ This is a test message from **Post to Discord** plugin." : $post->post_content;
    $processed_content = $original_content;

    // Regex replacements
    $replacements = [
        '/<strong>(.*?)<\/strong>/is' => '**$1**',
        '/<b>(.*?)<\/b>/is'           => '**$1**',
        '/<em>(.*?)<\/em>/is'         => '*$1*',
        '/<i>(.*?)<\/i>/is'           => '*$1*',
        '/<u>(.*?)<\/u>/is'           => '__$1__',
        '/<h1[^>]*>(.*?)<\/h1>/is'    => "# $1\n\n",
        '/<h2[^>]*>(.*?)<\/h2>/is'    => "## $1\n\n",
        '/<h3[^>]*>(.*?)<\/h3>/is'    => "### $1\n\n",
        '/<h4[^>]*>(.*?)<\/h4>/is'    => "#### $1\n\n",
        '/<blockquote[^>]*>\s*(?:<p>)?(.*?)(?:<\/p>)?\s*<\/blockquote>/is' => "> $1\n\n",
        '/<hr\s*\/?>/i'               => "────────────\n\n",
        '/<ul[^>]*>(.*?)<\/ul>/is'    => "\n$1\n",
        '/<li[^>]*>(.*?)<\/li>/is'    => "• $1\n",
        '/<pre><code>(.*?)<\/code><\/pre>/is' => "```\n$1\n```\n\n",
        '/<code>(.*?)<\/code>/is'     => '`$1`',
        '/<p[^>]*>(.*?)<\/p>/is'      => "$1\n\n",
        '/<br\s*\/?>/i'               => "\n",
        // Remove image tags but keep src if needed
        '/<img[^>]*src=["\']([^"\']+)["\'][^>]*>/i' => '',
    ];

    foreach ($replacements as $pattern => $replace) {
        $processed_content = preg_replace($pattern, $replace, $processed_content);
    }

    // Smart link handling: text === URL → plain text
    $processed_content = preg_replace_callback(
        '/<a href="(.*?)".*?>(.*?)<\/a>/is',
        function($matches) {
            $url = trim($matches[1]);
            $text = trim($matches[2]);
            return ($url === $text) ? $text : "[$text]($url)";
        },
        $processed_content
    );

    $processed_content = wp_strip_all_tags($processed_content);
    $processed_content = html_entity_decode($processed_content, ENT_QUOTES, 'UTF-8');
    $processed_content = trim(preg_replace('/\n{3,}/', "\n\n", $processed_content));

    if (strlen($processed_content) > 1500) {
        $processed_content = substr($processed_content, 0, 1500) . "...";
    }

    // Apply mappings
    $mappings = get_option('discord_mappings', []);
    if (!empty($mappings)) {
        foreach ($mappings as $key => $data) {
            $mention = '';
            if ($data['type'] === 'role') $mention = '<@&' . $data['id'] . '>';
            elseif ($data['type'] === 'user') $mention = '<@' . $data['id'] . '>';
            elseif ($data['type'] === 'channel') $mention = '<#' . $data['id'] . '>';
            $processed_content = str_ireplace($key, $mention, $processed_content);
            $postTitle = str_ireplace($key, $mention, $postTitle);
        }
    }

    // Extract all images from post content
	preg_match_all('/<img[^>]+src=["\']([^"\']+)["\']/i', $post->post_content, $matches);
	$images = array_map('esc_url_raw', $matches[1]);

	// Fallback: featured image or default image
	$default_image = get_option('default_discord_image', '');
	$post_thumbnail = get_the_post_thumbnail_url($post_id, 'full');
	$fallback_image = $post_thumbnail ?: $default_image;

	// If no images found in content, use fallback as first image
	if (empty($images) && !empty($fallback_image)) {
    $images[] = $fallback_image;
	}

    // Primary embed
    $embeds = [[
        'title' => $postTitle,
        'url'   => $permalink,
        'description' => $processed_content . "\n\n[Read more]($permalink)",
        'color' => hexdec('591C88'),
        'footer' => ['text' => $site_name],
        'timestamp' => gmdate('c', strtotime($post->post_date)),
        'image' => ['url' => $images[0]],
    ]];

    // Additional embeds for extra images
    for ($i = 1; $i < count($images); $i++) {
        $embeds[] = [
            'color' => hexdec('591C88'),
            'image' => ['url' => $images[$i]],
        ];
    }

    $default_role_id = get_option('discord_default_role_id');
$payload = [
    'content' => $default_role_id ? '<@&' . $default_role_id . '>' : '',
    'embeds'  => $embeds,
];

    // Send request
    $response = wp_remote_post($webhookURL, [
        'method'      => 'POST',
        'headers'     => ['Content-Type' => 'application/json'],
        'body'        => wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        'data_format' => 'body',
        'timeout'     => 15,
    ]);
}

/**
 * Hook for publishing new posts
 */
function post_to_discord_embed($new_status, $old_status, $post) {
    if ($new_status === 'publish' && $old_status !== 'publish' && $post->post_type === 'post') {
        send_discord_embed($post, false);
    }
}
add_action('transition_post_status', 'post_to_discord_embed', 10, 3);
