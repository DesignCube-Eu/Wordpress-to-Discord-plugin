<?php
if (!defined('ABSPATH')) exit; // Exit if accessed directly

/**
 * Admin Page: Discord Mappings & Default Mention + Autosave Default Image
 */
function discord_mappings_admin_page() {
    $mappings = get_option('discord_mappings', []);
    ?>
    <div class="wrap">
        <h1>Post to Discord Settings</h1>



        <!-- Webhook Form -->
        <h2>Webhook</h2>
		
        <!-- Test Button -->
        <form method="post" style="margin-bottom: 20px;">
            <?php wp_nonce_field('discord_admin_nonce'); ?>
            <?php submit_button('🔔 Test Webhook', 'secondary', 'send_test'); ?>
        </form>		
		
        <form method="post">
            <?php wp_nonce_field('discord_admin_nonce'); ?>
            <input type="text" name="discord_webhook_url_embed" value="<?php echo esc_attr(get_option('discord_webhook_url_embed')); ?>" style="width:50%;" />
            <span class="dashicons dashicons-info" 
                  style="cursor: help; vertical-align: middle;" 
                  title="Enter your Discord webhook URL. Leave empty to clear."></span>
            <?php submit_button('Save Webhook', 'primary', 'save_webhook'); ?>
        </form>

        <!-- Default Role Form -->
        <h2>Default Mention Role ID</h2>
        <form method="post">
            <?php wp_nonce_field('discord_admin_nonce'); ?>
            <input type="text" name="discord_default_role_id" value="<?php echo esc_attr(get_option('discord_default_role_id')); ?>" style="width:25%;" />
            <span class="dashicons dashicons-info" 
                  style="cursor: help; vertical-align: middle;" 
                  title="Enter the default role ID to mention when sending a post. Leave blank to clear."></span>
            <?php submit_button('Save Default Role', 'primary', 'save_default_role'); ?>
        </form>

        <!-- Default Image (Fallback) -->
        <h2>Default Image (If no other exists)</h2>
        <form method="post" style="margin-bottom:25px;">
            <?php wp_nonce_field('discord_admin_nonce'); ?>
            <div style="display:flex; align-items:center; gap:10px;">
                <img id="discord_default_image_preview"
                     src="<?php echo esc_attr(get_option('default_discord_image')); ?>"
                     style="width:80px; height:80px; object-fit:cover; border-radius:6px; border:1px solid #ccc; <?php echo get_option('default_discord_image') ? '' : 'display:none;'; ?>">
                <input type="hidden" name="default_discord_image" id="discord_default_image_input"
                       value="<?php echo esc_attr(get_option('default_discord_image')); ?>">
                <button type="button" class="button" id="discord_default_image_button">Select Image</button>
                <?php if (get_option('default_discord_image')): ?>
                    <button type="submit" class="button button-secondary" name="reset_default_image">Reset Image</button>
                <?php endif; ?>
            </div>
        </form>

        <!-- Mappings Table -->
        <h2>Keyword → Discord Mappings</h2>
        <table class="widefat">
            <thead>
                <tr>
                    <th>Keyword</th>
                    <th>Type</th>
                    <th>Discord ID</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($mappings)) : ?>
                    <?php foreach ($mappings as $keyword => $data) : ?>
                        <tr>
                            <td><?php echo esc_html($keyword); ?></td>
                            <td><?php echo esc_html($data['type']); ?></td>
                            <td><?php echo esc_html($data['id']); ?></td>
                            <td>
                                <form method="post" style="display:inline;">
                                    <?php wp_nonce_field('discord_admin_nonce'); ?>
                                    <button type="submit" name="delete_mapping" value="<?php echo esc_attr($keyword); ?>" class="button">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="4">No mappings yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Add Mapping Form -->
        <h3>Add New Mapping</h3>
        <form method="post">
            <?php wp_nonce_field('discord_admin_nonce'); ?>
            <input type="text" name="keyword" placeholder="Keyword" required /><br><br>
            <select name="type">
                <option value="role">Role</option>
                <option value="user">User</option>
                <option value="channel">Channel</option>
            </select><br><br>
            <input type="text" name="discord_id" placeholder="Discord ID" required />
            <?php submit_button('Add Mapping', 'primary', 'add_mapping'); ?>
        </form>
    </div>
    <?php
}

/**
 * Handle form submissions
 */
function discord_mappings_admin_handle() {
    if (!current_user_can('manage_options')) return;

    // Send Test Message
    if (isset($_POST['send_test'])) {
        check_admin_referer('discord_admin_nonce');
        $webhook = get_option('discord_webhook_url_embed');
        if ($webhook) {
            $payload = ['content' => '# ✅
This is a test message from **Post to Discord** plugin.
Your Webhook is connected and working.
if you like our work consider donating to us at [Buy Me a Coffee](https://ikketim.nl/bmc)
**Enjoy ❤**'];
            $response = wp_remote_post($webhook, [
                'method'      => 'POST',
                'headers'     => ['Content-Type' => 'application/json'],
                'body'        => wp_json_encode($payload),
                'data_format' => 'body',
                'timeout'     => 15,
            ]);
            echo is_wp_error($response) ? 
                '<div class="error"><p>❌ Test failed: '.esc_html($response->get_error_message()).'</p></div>' : 
                '<div class="updated"><p>✅ Test message sent successfully!</p></div>';
        } else {
            echo '<div class="error"><p>❌ Webhook is empty. Please set it first.</p></div>';
        }
    }

    // Save Webhook
    if (isset($_POST['save_webhook'])) {
        check_admin_referer('discord_admin_nonce');
        $webhook = isset($_POST['discord_webhook_url_embed']) ? sanitize_text_field(wp_unslash($_POST['discord_webhook_url_embed'])) : '';
        if ($webhook) update_option('discord_webhook_url_embed', $webhook);
        else delete_option('discord_webhook_url_embed');
    }

    // Save Default Role
    if (isset($_POST['save_default_role'])) {
        check_admin_referer('discord_admin_nonce');
        $role = isset($_POST['discord_default_role_id']) ? sanitize_text_field(wp_unslash($_POST['discord_default_role_id'])) : '';
        if ($role) update_option('discord_default_role_id', $role);
        else delete_option('discord_default_role_id');
    }

    // Save Default Image
    if (isset($_POST['save_default_image'])) {
        check_admin_referer('discord_admin_nonce');
        $image = isset($_POST['default_discord_image']) ? sanitize_text_field(wp_unslash($_POST['default_discord_image'])) : '';
        if ($image) update_option('default_discord_image', $image);
        else delete_option('default_discord_image');
    }

    // Reset Default Image
    if (isset($_POST['reset_default_image'])) {
        check_admin_referer('discord_admin_nonce');
        delete_option('default_discord_image');
    }

    // Add mapping
    if (isset($_POST['add_mapping'])) {
        check_admin_referer('discord_admin_nonce');
        if (!empty($_POST['keyword']) && !empty($_POST['discord_id']) && !empty($_POST['type'])) {
            $keyword = sanitize_text_field(wp_unslash($_POST['keyword']));
            $type = sanitize_text_field(wp_unslash($_POST['type']));
            $discord_id = sanitize_text_field(wp_unslash($_POST['discord_id']));
            $mappings = get_option('discord_mappings', []);
            $mappings[$keyword] = ['type'=>$type, 'id'=>$discord_id];
            update_option('discord_mappings', $mappings);
        }
    }

    // Delete mapping
    if (isset($_POST['delete_mapping'])) {
        check_admin_referer('discord_admin_nonce');
        $keyword = sanitize_text_field(wp_unslash($_POST['delete_mapping']));
        $mappings = get_option('discord_mappings', []);
        if (isset($mappings[$keyword])) {
            unset($mappings[$keyword]);
            update_option('discord_mappings', $mappings);
        }
    }
}

/**
 * Add menu page
 */
function discord_mappings_menu() {
    add_menu_page(
        'Post to Discord',
        'Post to Discord',
        'manage_options',
        'post-to-discord',
        'discord_mappings_admin_page',
        'dashicons-upload',
        4
    );
}
add_action('admin_menu', 'discord_mappings_menu');

/**
 * Enqueue media + JS
 */
add_action('admin_enqueue_scripts', function($hook) {
    if ($hook !== 'toplevel_page_post-to-discord') return;

    wp_enqueue_media();

    wp_enqueue_script(
        'post_to_discord_admin_js',
        plugin_dir_url(__FILE__) . 'post-to-discord-admin.js',
        ['jquery'],
        '1.0.0',
        true
    );

    wp_localize_script('post_to_discord_admin_js', 'postToDiscord', [
        'nonce' => wp_create_nonce('discord_admin_nonce'),
        'ajaxurl' => admin_url('admin-ajax.php')
    ]);
});

/**
 * AJAX handler for autosaving default image
 */
add_action('wp_ajax_save_default_discord_image', function() {
    check_ajax_referer('discord_admin_nonce');
    if(isset($_POST['default_image'])) {
        $image = sanitize_text_field(wp_unslash($_POST['default_image']));
        if($image) update_option('default_discord_image', $image);
        else delete_option('default_discord_image');
        wp_send_json_success();
    }
    wp_send_json_error();
});

/**
 * Handle all form submissions
 */
add_action('admin_init', 'discord_mappings_admin_handle');
