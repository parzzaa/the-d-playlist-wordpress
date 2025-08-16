<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Handle settings form submission
if (isset($_POST['submit_settings']) && wp_verify_nonce($_POST['_wpnonce'], 'dpp_settings')) {
    update_option('dpp_spotify_client_id', sanitize_text_field($_POST['spotify_client_id']));
    update_option('dpp_spotify_client_secret', sanitize_text_field($_POST['spotify_client_secret']));
    update_option('dpp_spotify_redirect_uri', sanitize_url($_POST['spotify_redirect_uri']));
    
    // Playlist Display Settings
    update_option('dpp_spotify_playlist_url', sanitize_url($_POST['spotify_playlist_url']));
    update_option('dpp_show_current_track', isset($_POST['show_current_track']) ? 1 : 0);
    update_option('dpp_playlist_display_title', sanitize_text_field($_POST['playlist_display_title']));
    
    // Player Settings
    update_option('dpp_auto_play_enabled', isset($_POST['auto_play_enabled']) ? 1 : 0);
    update_option('dpp_show_player_controls', isset($_POST['show_player_controls']) ? 1 : 0);
    update_option('dpp_playlist_embed_height', intval($_POST['playlist_embed_height']));
    
    echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
}

// Get current settings
$spotify_client_id = get_option('dpp_spotify_client_id', '');
$spotify_client_secret = get_option('dpp_spotify_client_secret', '');
$spotify_redirect_uri = get_option('dpp_spotify_redirect_uri', site_url('/wp-admin/admin.php?page=d-playlist-settings&spotify_callback=1'));
$auto_play_enabled = get_option('dpp_auto_play_enabled', 0);
$show_player_controls = get_option('dpp_show_player_controls', 1);
$playlist_embed_height = get_option('dpp_playlist_embed_height', 600);

// Handle Spotify OAuth callback
if (isset($_GET['spotify_callback']) && isset($_GET['code'])) {
    $code = sanitize_text_field($_GET['code']);
    
    // Exchange code for access token
    $token_url = 'https://accounts.spotify.com/api/token';
    $token_data = array(
        'grant_type' => 'authorization_code',
        'code' => $code,
        'redirect_uri' => $spotify_redirect_uri,
        'client_id' => $spotify_client_id,
        'client_secret' => $spotify_client_secret
    );
    
    $token_response = wp_remote_post($token_url, array(
        'body' => $token_data,
        'headers' => array(
            'Content-Type' => 'application/x-www-form-urlencoded'
        )
    ));
    
    if (!is_wp_error($token_response)) {
        $token_body = json_decode(wp_remote_retrieve_body($token_response), true);
        if (isset($token_body['access_token'])) {
            update_option('dpp_spotify_access_token', $token_body['access_token']);
            update_option('dpp_spotify_refresh_token', $token_body['refresh_token']);
            update_option('dpp_spotify_token_expires', time() + $token_body['expires_in']);
            
            echo '<div class="notice notice-success"><p>Spotify connected successfully!</p></div>';
        }
    }
}

// Check if Spotify is connected
$spotify_connected = !empty(get_option('dpp_spotify_access_token'));
$spotify_auth_url = 'https://accounts.spotify.com/authorize?' . http_build_query(array(
    'client_id' => $spotify_client_id,
    'response_type' => 'code',
    'redirect_uri' => $spotify_redirect_uri,
    'scope' => 'user-read-playback-state user-modify-playback-state user-read-currently-playing playlist-modify-public playlist-modify-private'
));
?>

<div class="wrap">
    <h1>🎵 D Project Playlist Settings</h1>
    
    <form method="post" action="">
        <?php wp_nonce_field('dpp_settings'); ?>
        
        <!-- Spotify API Settings -->
        <div class="dpp-settings-section">
            <h2>🎧 Spotify API Configuration</h2>
            <p>To enable Spotify integration, you need to create a Spotify App at <a href="https://developer.spotify.com/dashboard" target="_blank">Spotify Developer Dashboard</a>.</p>
            
            <table class="form-table">
                <tr>
                    <th scope="row">Spotify Client ID</th>
                    <td>
                        <input type="text" name="spotify_client_id" value="<?php echo esc_attr($spotify_client_id); ?>" class="regular-text" required>
                        <p class="description">Get this from your Spotify App settings</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Spotify Client Secret</th>
                    <td>
                        <input type="password" name="spotify_client_secret" value="<?php echo esc_attr($spotify_client_secret); ?>" class="regular-text" required>
                        <p class="description">Keep this secret! Get it from your Spotify App settings</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Redirect URI</th>
                    <td>
                        <input type="url" name="spotify_redirect_uri" value="<?php echo esc_attr($spotify_redirect_uri); ?>" class="regular-text" required>
                        <p class="description">Add this exact URL to your Spotify App's redirect URIs</p>
                    </td>
                </tr>
            </table>
            
            <!-- Spotify Connection Status -->
            <div class="dpp-connection-status">
                <?php if ($spotify_connected): ?>
                    <div class="notice notice-success inline">
                        <p><strong>✅ Spotify Connected!</strong> Your app can now access Spotify features.</p>
                    </div>
                <?php else: ?>
                    <div class="notice notice-warning inline">
                        <p><strong>⚠️ Spotify Not Connected</strong> Save your settings first, then connect to Spotify.</p>
                    </div>
                <?php endif; ?>
                
                <?php if ($spotify_client_id && $spotify_client_secret): ?>
                    <a href="<?php echo esc_url($spotify_auth_url); ?>" class="button button-primary">
                        🔗 Connect to Spotify
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Playlist Display Settings -->
        <div class="dpp-settings-section">
            <h2>🎵 Playlist Display Settings</h2>
            <p>Configure how the playlist is displayed to customers on the public pages.</p>
            
            <table class="form-table">
                <tr>
                    <th scope="row">Spotify Playlist URL</th>
                    <td>
                        <input type="url" name="spotify_playlist_url" value="<?php echo esc_attr(get_option('dpp_spotify_playlist_url', '')); ?>" class="regular-text" placeholder="https://open.spotify.com/playlist/...">
                        <p class="description">The public Spotify playlist URL that customers can see on the current playlist page</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Show Currently Playing</th>
                    <td>
                        <label>
                            <input type="checkbox" name="show_current_track" value="1" <?php checked(get_option('dpp_show_current_track', 1), 1); ?>>
                            Display the currently playing track on the playlist page
                        </label>
                        <p class="description">Requires Spotify integration to be connected</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Playlist Title</th>
                    <td>
                        <input type="text" name="playlist_display_title" value="<?php echo esc_attr(get_option('dpp_playlist_display_title', 'D Project Playlist - Now Playing')); ?>" class="regular-text">
                        <p class="description">Title shown on the public playlist page</p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Player Settings -->
        <div class="dpp-settings-section">
            <h2>🎮 Player Settings</h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">Auto-play Songs</th>
                    <td>
                        <label>
                            <input type="checkbox" name="auto_play_enabled" value="1" <?php checked($auto_play_enabled, 1); ?>>
                            Automatically play songs when users submit Spotify links
                        </label>
                        <p class="description">Note: Auto-play may be blocked by some browsers</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Show Player Controls</th>
                    <td>
                        <label>
                            <input type="checkbox" name="show_player_controls" value="1" <?php checked($show_player_controls, 1); ?>>
                            Show play/pause/volume controls on embedded players
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Playlist Embed Height</th>
                    <td>
                        <input type="number" name="playlist_embed_height" value="<?php echo esc_attr($playlist_embed_height); ?>" min="300" max="800" step="50" class="small-text">px
                        <p class="description">Height of the embedded Spotify playlist player</p>
                    </td>
                </tr>
            </table>
        </div>
        
        <!-- API Testing -->
        <?php if ($spotify_connected): ?>
        <div class="dpp-settings-section">
            <h2>🧪 API Testing</h2>
            <div class="dpp-api-test">
                <button type="button" class="button" onclick="testSpotifyConnection()">Test Spotify Connection</button>
                <button type="button" class="button" onclick="getCurrentTrack()">Get Currently Playing</button>
                <div id="api-test-results" style="margin-top: 15px;"></div>
            </div>
        </div>
        <?php endif; ?>
        
        <p class="submit">
            <input type="submit" name="submit_settings" class="button-primary" value="Save Settings">
        </p>
    </form>
    
    <!-- Setup Instructions -->
    <div class="dpp-settings-section">
        <h2>📋 Setup Instructions</h2>
        <div class="dpp-setup-steps">
            <div class="dpp-step">
                <h4>Step 1: Create Spotify App</h4>
                <p>Go to <a href="https://developer.spotify.com/dashboard" target="_blank">Spotify Developer Dashboard</a> and create a new app.</p>
            </div>
            
            <div class="dpp-step">
                <h4>Step 2: Configure Redirect URI</h4>
                <p>In your Spotify app settings, add this redirect URI: <code><?php echo esc_html($spotify_redirect_uri); ?></code></p>
            </div>
            
            <div class="dpp-step">
                <h4>Step 3: Enter Credentials</h4>
                <p>Copy your Client ID and Client Secret from your Spotify app and paste them in the fields above.</p>
            </div>
            
            <div class="dpp-step">
                <h4>Step 4: Connect to Spotify</h4>
                <p>Save your settings and click "Connect to Spotify" to authorize your WordPress site.</p>
            </div>
        </div>
    </div>
</div>

<style>
.dpp-settings-section {
    background: white;
    padding: 25px;
    margin-bottom: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.dpp-settings-section h2 {
    margin-top: 0;
    color: #333;
    border-bottom: 2px solid #667eea;
    padding-bottom: 10px;
}

.dpp-connection-status {
    margin-top: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 6px;
}

.dpp-setup-steps {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.dpp-step {
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #667eea;
}

.dpp-step h4 {
    margin: 0 0 10px 0;
    color: #333;
}

.dpp-step p {
    margin: 0;
    color: #666;
    line-height: 1.5;
}

.dpp-api-test {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 6px;
}

#api-test-results {
    background: white;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 15px;
    max-height: 200px;
    overflow-y: auto;
    font-family: monospace;
    font-size: 12px;
}
</style>

<script>
function testSpotifyConnection() {
    const resultsDiv = document.getElementById('api-test-results');
    resultsDiv.innerHTML = 'Testing connection...';
    
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'test_spotify_connection',
            _wpnonce: '<?php echo wp_create_nonce('test_spotify'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        resultsDiv.innerHTML = JSON.stringify(data, null, 2);
    })
    .catch(error => {
        resultsDiv.innerHTML = 'Error: ' + error.message;
    });
}

function getCurrentTrack() {
    const resultsDiv = document.getElementById('api-test-results');
    resultsDiv.innerHTML = 'Getting current track...';
    
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'get_current_track',
            _wpnonce: '<?php echo wp_create_nonce('get_current_track'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        resultsDiv.innerHTML = JSON.stringify(data, null, 2);
    })
    .catch(error => {
        resultsDiv.innerHTML = 'Error: ' + error.message;
    });
}
</script>
