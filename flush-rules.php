<?php
/**
 * Simple script to flush rewrite rules for D Project Playlist
 * Run this once after setting up the plugin to enable public pages
 */

// Include WordPress
require_once(dirname(__FILE__) . '/../../../wp-load.php');

// Check if user is admin
if (!current_user_can('manage_options')) {
    die('Access denied');
}

// Add the rewrite rules
add_rewrite_rule('^submit-song/?$', 'index.php?dpp_page=submit-song', 'top');
add_rewrite_rule('^claim-coffee/?$', 'index.php?dpp_page=claim-coffee', 'top');
add_rewrite_rule('^d-playlist/?$', 'index.php?dpp_page=d-playlist', 'top');
add_rewrite_rule('^current-playlist/?$', 'index.php?dpp_page=current-playlist', 'top');

// Flush rewrite rules
flush_rewrite_rules();

echo "✅ Rewrite rules have been flushed successfully!\n";
echo "📝 The following URLs should now work:\n";
echo "• " . home_url('/submit-song/') . "\n";
echo "• " . home_url('/claim-coffee/') . "\n";
echo "• " . home_url('/d-playlist/') . "\n";
echo "• " . home_url('/current-playlist/') . "\n";
echo "\n🔄 Please delete this file after running it for security.\n";
?>
