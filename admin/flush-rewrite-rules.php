<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Handle form submission
if (isset($_POST['flush_rules']) && wp_verify_nonce($_POST['_wpnonce'], 'flush_rewrite_rules')) {
    // Add the rewrite rules
    add_rewrite_rule('^submit-song/?$', 'index.php?dpp_page=submit-song', 'top');
    add_rewrite_rule('^claim-coffee/?$', 'index.php?dpp_page=claim-coffee', 'top');
    add_rewrite_rule('^d-playlist/?$', 'index.php?dpp_page=d-playlist', 'top');
    add_rewrite_rule('^current-playlist/?$', 'index.php?dpp_page=current-playlist', 'top');
    
    // Flush rewrite rules
    flush_rewrite_rules();
    
    $success_message = 'Rewrite rules have been flushed successfully! Your public pages should now work.';
}
?>

<div class="wrap">
    <h1>🔄 Flush Rewrite Rules</h1>
    
    <?php if (isset($success_message)): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html($success_message); ?></p>
        </div>
    <?php endif; ?>

    <div class="card" style="max-width: 600px;">
        <h2>Fix Public Page URLs</h2>
        <p>If your public pages are not working (showing 404 errors), click the button below to flush the rewrite rules.</p>
        
        <div style="background: #f9f9f9; padding: 15px; border-left: 4px solid #0073aa; margin: 20px 0;">
            <h3>📝 Public Pages That Should Work:</h3>
            <ul>
                <li><strong>Submit Song:</strong> <a href="<?php echo home_url('/submit-song/'); ?>" target="_blank"><?php echo home_url('/submit-song/'); ?></a></li>
                <li><strong>Claim Coffee:</strong> <a href="<?php echo home_url('/claim-coffee/'); ?>" target="_blank"><?php echo home_url('/claim-coffee/'); ?></a></li>
                <li><strong>Current Playlist:</strong> <a href="<?php echo home_url('/d-playlist/'); ?>" target="_blank"><?php echo home_url('/d-playlist/'); ?></a></li>
                <li><strong>Alternative Playlist URL:</strong> <a href="<?php echo home_url('/current-playlist/'); ?>" target="_blank"><?php echo home_url('/current-playlist/'); ?></a></li>
            </ul>
        </div>
        
        <form method="post">
            <?php wp_nonce_field('flush_rewrite_rules'); ?>
            <input type="hidden" name="flush_rules" value="1">
            
            <p>
                <button type="submit" class="button button-primary button-large">
                    🔄 Flush Rewrite Rules
                </button>
            </p>
        </form>
        
        <div style="background: #fff3cd; padding: 15px; border-left: 4px solid #856404; margin-top: 20px;">
            <h3>📋 Troubleshooting Steps:</h3>
            <ol>
                <li><strong>Click the "Flush Rewrite Rules" button above</strong></li>
                <li>If that doesn't work, go to <strong>Settings → Permalinks</strong> in your WordPress admin and click "Save Changes"</li>
                <li>Test the URLs by clicking on them above</li>
                <li>If you're still having issues, check that your web server supports URL rewriting (.htaccess for Apache)</li>
            </ol>
        </div>
        
        <div style="background: #d1ecf1; padding: 15px; border-left: 4px solid #0c5460; margin-top: 20px;">
            <h3>🔍 Debug Information:</h3>
            <p><strong>WordPress Site URL:</strong> <?php echo home_url(); ?></p>
            <p><strong>Plugin Directory:</strong> <?php echo DPP_PLUGIN_URL; ?></p>
            <p><strong>Current User Can Manage Options:</strong> <?php echo current_user_can('manage_options') ? 'Yes' : 'No'; ?></p>
            <p><strong>Permalink Structure:</strong> <?php echo get_option('permalink_structure') ?: 'Default (not pretty URLs)'; ?></p>
        </div>
    </div>
</div>

<style>
.card {
    background: white;
    border: 1px solid #c3c4c7;
    border-radius: 4px;
    padding: 20px;
    margin-top: 20px;
}

.card h2 {
    margin-top: 0;
    color: #1d2327;
}

.card h3 {
    color: #1d2327;
    margin-bottom: 10px;
}

.card ul {
    margin: 10px 0;
}

.card ul li {
    margin-bottom: 8px;
}

.card a {
    text-decoration: none;
    color: #0073aa;
}

.card a:hover {
    color: #005177;
}

.button-large {
    height: auto !important;
    padding: 12px 24px !important;
    font-size: 16px !important;
}
</style>
