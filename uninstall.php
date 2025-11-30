<?php
if (!defined('WP_UNINSTALL_PLUGIN')) exit;

delete_option('discord_webhook_url_embed');
delete_option('discord_mappings');
delete_option('discord_default_role_id');
delete_option('default_discord_image');
?>
