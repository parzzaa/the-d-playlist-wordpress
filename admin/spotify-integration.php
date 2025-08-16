<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$campaigns_table = $wpdb->prefix . 'dpp_campaigns';
$submissions_table = $wpdb->prefix . 'dpp_submissions';

// Handle Spotify OAuth callback
if (isset($_GET['code']) && isset($_GET['state'])) {
    $this->handle_spotify_callback($_GET['code'], $_GET['state']);
}

// Get Spotify connection status
$spotify_connected = !empty(get_option('dpp_spotify_access_token'));
$spotify_client_id = get_option('dpp_spotify_client_id', '');
$spotify_client_secret = get_option('dpp_spotify_client_secret', '');

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!wp_verify_nonce($_POST['_wpnonce'], 'spotify_settings')) {
        wp_die('Security check failed');
    }
    
    switch ($_POST['action']) {
        case 'save_spotify_settings':
            update_option('dpp_spotify_client_id', sanitize_text_field($_POST['client_id']));
            update_option('dpp_spotify_client_secret', sanitize_text_field($_POST['client_secret']));
            update_option('dpp_spotify_playlist_id', sanitize_text_field($_POST['playlist_id']));
            $success_message = 'Spotify settings saved successfully';
            break;
            
        case 'disconnect_spotify':
            delete_option('dpp_spotify_access_token');
            delete_option('dpp_spotify_refresh_token');
            delete_option('dpp_spotify_token_expires');
            $success_message = 'Spotify disconnected successfully';
            $spotify_connected = false;
            break;
            
        case 'sync_playlist':
            $this->sync_approved_tracks_to_spotify();
            $success_message = 'Playlist synced with Spotify successfully';
            break;
            
        case 'create_playlist':
            $playlist_id = $this->create_spotify_playlist($_POST['playlist_name'], $_POST['playlist_description']);
            if ($playlist_id) {
                update_option('dpp_spotify_playlist_id', $playlist_id);
                $success_message = 'Spotify playlist created successfully';
            } else {
                $error_message = 'Failed to create Spotify playlist';
            }
            break;
    }
}

// Get current playlist info if connected
$current_playlist_info = array();
if ($spotify_connected) {
    $playlist_id = get_option('dpp_spotify_playlist_id');
    if ($playlist_id) {
        $current_playlist_info = $this->get_spotify_playlist_info($playlist_id);
    }
}

?>

<div class="wrap">
    <h1>🎧 Spotify Integration</h1>
    
    <?php if (isset($success_message)): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html($success_message); ?></p>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="notice notice-error is-dismissible">
            <p><?php echo esc_html($error_message); ?></p>
        </div>
    <?php endif; ?>

    <!-- Connection Status -->
    <div class="spotify-status-card">
        <?php if ($spotify_connected): ?>
            <div class="status-connected">
                <div class="status-icon">✅</div>
                <div class="status-content">
                    <h3>Spotify Connected</h3>
                    <p>Your D Project Cafe playlist is connected to Spotify</p>
                    <div class="connection-actions">
                        <button type="button" class="button" onclick="testSpotifyConnection()">
                            🧪 Test Connection
                        </button>
                        <form method="post" style="display: inline;">
                            <?php wp_nonce_field('spotify_settings'); ?>
                            <input type="hidden" name="action" value="disconnect_spotify">
                            <button type="submit" class="button button-secondary" onclick="return confirm('Are you sure you want to disconnect Spotify?')">
                                🔌 Disconnect
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="status-disconnected">
                <div class="status-icon">❌</div>
                <div class="status-content">
                    <h3>Spotify Not Connected</h3>
                    <p>Connect your Spotify account to enable real-time playlist management and track previews</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Spotify Settings -->
    <div class="spotify-settings-section">
        <h2>⚙️ Spotify App Settings</h2>
        <div class="settings-card">
            <form method="post">
                <?php wp_nonce_field('spotify_settings'); ?>
                <input type="hidden" name="action" value="save_spotify_settings">
                
                <div class="form-group">
                    <label for="client_id">Spotify Client ID</label>
                    <input type="text" 
                           id="client_id" 
                           name="client_id" 
                           value="<?php echo esc_attr($spotify_client_id); ?>"
                           placeholder="Your Spotify App Client ID"
                           required>
                    <p class="description">Get this from your <a href="https://developer.spotify.com/dashboard" target="_blank">Spotify Developer Dashboard</a></p>
                </div>
                
                <div class="form-group">
                    <label for="client_secret">Spotify Client Secret</label>
                    <input type="password" 
                           id="client_secret" 
                           name="client_secret" 
                           value="<?php echo esc_attr($spotify_client_secret); ?>"
                           placeholder="Your Spotify App Client Secret"
                           required>
                </div>
                
                <div class="form-group">
                    <label for="playlist_id">Spotify Playlist ID (Optional)</label>
                    <input type="text" 
                           id="playlist_id" 
                           name="playlist_id" 
                           value="<?php echo esc_attr(get_option('dpp_spotify_playlist_id', '')); ?>"
                           placeholder="Leave empty to create a new playlist">
                    <p class="description">If you have an existing playlist, enter its ID here</p>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="button button-primary">💾 Save Settings</button>
                    
                    <?php if (!empty($spotify_client_id) && !empty($spotify_client_secret) && !$spotify_connected): ?>
                        <a href="<?php echo $this->get_spotify_auth_url(); ?>" class="button button-secondary">
                            🔗 Connect to Spotify
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <?php if ($spotify_connected): ?>
    <!-- Current Playlist Management -->
    <div class="playlist-management-section">
        <h2>📝 Playlist Management</h2>
        
        <?php if (!empty($current_playlist_info)): ?>
            <div class="current-playlist-card">
                <div class="playlist-header">
                    <div class="playlist-image">
                        <?php if (!empty($current_playlist_info['images'])): ?>
                            <img src="<?php echo esc_url($current_playlist_info['images'][0]['url']); ?>" alt="Playlist cover">
                        <?php else: ?>
                            <div class="playlist-placeholder">🎵</div>
                        <?php endif; ?>
                    </div>
                    <div class="playlist-info">
                        <h3><?php echo esc_html($current_playlist_info['name']); ?></h3>
                        <p><?php echo esc_html($current_playlist_info['description'] ?: 'No description'); ?></p>
                        <div class="playlist-stats">
                            <span><?php echo $current_playlist_info['tracks']['total']; ?> tracks</span>
                            <span><?php echo $current_playlist_info['followers']['total']; ?> followers</span>
                            <span><?php echo $current_playlist_info['public'] ? 'Public' : 'Private'; ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="playlist-actions">
                    <a href="<?php echo esc_url($current_playlist_info['external_urls']['spotify']); ?>" 
                       target="_blank" class="button button-secondary">
                        🎧 Open in Spotify
                    </a>
                    
                    <form method="post" style="display: inline;">
                        <?php wp_nonce_field('spotify_settings'); ?>
                        <input type="hidden" name="action" value="sync_playlist">
                        <button type="submit" class="button button-primary">
                            🔄 Sync Approved Tracks
                        </button>
                    </form>
                    
                    <button type="button" class="button" onclick="refreshPlaylistInfo()">
                        ↻ Refresh Info
                    </button>
                </div>
            </div>
        <?php else: ?>
            <!-- Create New Playlist -->
            <div class="create-playlist-card">
                <h3>📝 Create New Spotify Playlist</h3>
                <form method="post">
                    <?php wp_nonce_field('spotify_settings'); ?>
                    <input type="hidden" name="action" value="create_playlist">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="playlist_name">Playlist Name</label>
                            <input type="text" 
                                   id="playlist_name" 
                                   name="playlist_name" 
                                   value="D Project Playlist - <?php echo date('F Y'); ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="playlist_description">Description</label>
                            <textarea id="playlist_description" 
                                      name="playlist_description" 
                                      rows="3"
                                      placeholder="Customer-curated playlist from D Project Cafe - Shahrak Gharb">Customer-curated playlist from D Project Cafe - Shahrak Gharb. Submit your favorite songs and get free coffee when they play!</textarea>
                        </div>
                    </div>
                    
                    <button type="submit" class="button button-primary">🎵 Create Playlist</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <!-- Live Playback Control -->
    <div class="playback-control-section">
        <h2>🎮 Live Playback Control</h2>
        <div class="playback-card">
            <div class="current-track" id="current-track-display">
                <div class="track-loading">Loading current track...</div>
            </div>
            
            <div class="playback-controls">
                <button type="button" class="control-btn" onclick="spotifyControl('previous')">⏮️</button>
                <button type="button" class="control-btn play-pause" id="play-pause-btn" onclick="spotifyControl('play-pause')">⏸️</button>
                <button type="button" class="control-btn" onclick="spotifyControl('next')">⏭️</button>
                <button type="button" class="control-btn" onclick="spotifyControl('shuffle')">🔀</button>
                <button type="button" class="control-btn" onclick="getCurrentTrack()">🔄</button>
            </div>
            
            <div class="playback-info">
                <div class="volume-control">
                    <label>Volume:</label>
                    <input type="range" id="volume-slider" min="0" max="100" value="70" onchange="setVolume(this.value)">
                    <span id="volume-display">70%</span>
                </div>
                
                <div class="device-info">
                    <label>Playing on:</label>
                    <select id="device-selector" onchange="setActiveDevice(this.value)">
                        <option value="">Loading devices...</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Track Analytics -->
    <div class="track-analytics-section">
        <h2>📊 Track Analytics</h2>
        <div class="analytics-card">
            <div class="analytics-tabs">
                <button type="button" class="tab-btn active" onclick="showAnalyticsTab('popular')">
                    📈 Most Popular
                </button>
                <button type="button" class="tab-btn" onclick="showAnalyticsTab('recent')">
                    🕒 Recently Added
                </button>
                <button type="button" class="tab-btn" onclick="showAnalyticsTab('genres')">
                    🎼 Genre Distribution
                </button>
            </div>
            
            <div id="analytics-content">
                <div class="analytics-loading">Loading analytics...</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Setup Instructions -->
    <?php if (!$spotify_connected): ?>
    <div class="setup-instructions">
        <h2>📖 Setup Instructions</h2>
        <div class="instructions-card">
            <div class="instruction-steps">
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h4>Create Spotify App</h4>
                        <p>Go to <a href="https://developer.spotify.com/dashboard" target="_blank">Spotify Developer Dashboard</a> and create a new app</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h4>Configure Redirect URI</h4>
                        <p>In your Spotify app settings, add this redirect URI:</p>
                        <code><?php echo admin_url('admin.php?page=dpp-spotify'); ?></code>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h4>Get Credentials</h4>
                        <p>Copy your Client ID and Client Secret from the Spotify app dashboard</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">4</div>
                    <div class="step-content">
                        <h4>Enter & Connect</h4>
                        <p>Enter your credentials above and click "Connect to Spotify"</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.spotify-status-card {
    background: white;
    border-radius: 8px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.status-connected {
    display: flex;
    align-items: center;
    gap: 20px;
}

.status-disconnected {
    display: flex;
    align-items: center;
    gap: 20px;
}

.status-icon {
    font-size: 3rem;
    flex-shrink: 0;
}

.status-content h3 {
    margin: 0 0 10px 0;
    color: #333;
}

.status-content p {
    margin: 0 0 15px 0;
    color: #666;
}

.connection-actions {
    display: flex;
    gap: 15px;
    align-items: center;
}

.spotify-settings-section {
    margin-bottom: 25px;
}

.settings-card {
    background: white;
    border-radius: 8px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.3s ease;
    box-sizing: border-box;
}

.form-group input:focus,
.form-group textarea:focus {
    border-color: #1DB954;
    outline: none;
}

.form-group .description {
    margin: 8px 0 0 0;
    font-size: 13px;
    color: #666;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 25px;
}

.playlist-management-section {
    margin-bottom: 25px;
}

.current-playlist-card {
    background: white;
    border-radius: 8px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.playlist-header {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 20px;
}

.playlist-image {
    flex-shrink: 0;
}

.playlist-image img {
    width: 80px;
    height: 80px;
    border-radius: 8px;
    object-fit: cover;
}

.playlist-placeholder {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #1DB954 0%, #1ed760 100%);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
}

.playlist-info h3 {
    margin: 0 0 8px 0;
    color: #333;
}

.playlist-info p {
    margin: 0 0 10px 0;
    color: #666;
}

.playlist-stats {
    display: flex;
    gap: 15px;
    font-size: 14px;
}

.playlist-stats span {
    background: #f0f0f0;
    padding: 4px 8px;
    border-radius: 12px;
    color: #666;
}

.playlist-actions {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.create-playlist-card {
    background: white;
    border-radius: 8px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.create-playlist-card h3 {
    margin: 0 0 20px 0;
    color: #333;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.form-row .form-group {
    flex: 1;
}

.playback-control-section {
    margin-bottom: 25px;
}

.playback-card {
    background: white;
    border-radius: 8px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.current-track {
    background: linear-gradient(135deg, #1DB954 0%, #1ed760 100%);
    color: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
}

.playback-controls {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-bottom: 20px;
}

.control-btn {
    width: 50px;
    height: 50px;
    background: #1DB954;
    color: white;
    border: none;
    border-radius: 50%;
    font-size: 1.2rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.control-btn:hover {
    background: #1ed760;
    transform: scale(1.05);
}

.control-btn.play-pause {
    width: 60px;
    height: 60px;
    font-size: 1.5rem;
}

.playback-info {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    align-items: center;
}

.volume-control {
    display: flex;
    align-items: center;
    gap: 10px;
}

.volume-control input[type="range"] {
    width: 150px;
}

.device-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.device-info select {
    padding: 8px 12px;
    border: 1px solid #e1e5e9;
    border-radius: 4px;
}

.track-analytics-section {
    margin-bottom: 25px;
}

.analytics-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.analytics-tabs {
    display: flex;
    background: #f8f9fa;
    border-bottom: 1px solid #e1e5e9;
}

.tab-btn {
    flex: 1;
    padding: 15px 20px;
    background: none;
    border: none;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s ease;
}

.tab-btn:hover {
    background: #e9ecef;
}

.tab-btn.active {
    background: #1DB954;
    color: white;
}

#analytics-content {
    padding: 25px;
}

.setup-instructions {
    margin-bottom: 25px;
}

.instructions-card {
    background: white;
    border-radius: 8px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.instruction-steps {
    display: grid;
    gap: 20px;
}

.step {
    display: flex;
    align-items: flex-start;
    gap: 15px;
}

.step-number {
    background: linear-gradient(135deg, #1DB954 0%, #1ed760 100%);
    color: white;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    flex-shrink: 0;
}

.step-content h4 {
    margin: 0 0 8px 0;
    color: #333;
}

.step-content p {
    margin: 0;
    color: #666;
    line-height: 1.5;
}

.step-content code {
    background: #f8f9fa;
    padding: 4px 8px;
    border-radius: 4px;
    font-family: monospace;
    font-size: 13px;
    word-break: break-all;
}

@media (max-width: 768px) {
    .status-connected,
    .status-disconnected {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .playlist-header {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .playback-info {
        flex-direction: column;
        gap: 15px;
    }
    
    .analytics-tabs {
        flex-direction: column;
    }
    
    .connection-actions,
    .playlist-actions,
    .form-actions {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>

<script>
// Initialize Spotify integration
document.addEventListener('DOMContentLoaded', function() {
    <?php if ($spotify_connected): ?>
    getCurrentTrack();
    getAvailableDevices();
    loadAnalytics('popular');
    
    // Update current track every 10 seconds
    setInterval(getCurrentTrack, 10000);
    <?php endif; ?>
});

function testSpotifyConnection() {
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'test_spotify_connection',
            _wpnonce: '<?php echo wp_create_nonce('spotify_test'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✅ Spotify connection successful!');
        } else {
            alert('❌ Spotify connection failed: ' + data.data);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Connection test failed');
    });
}

function getCurrentTrack() {
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'get_current_track',
            _wpnonce: '<?php echo wp_create_nonce('spotify_current_track'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        updateCurrentTrackDisplay(data.data);
    })
    .catch(error => {
        console.error('Error fetching current track:', error);
    });
}

function updateCurrentTrackDisplay(trackData) {
    const display = document.getElementById('current-track-display');
    
    if (trackData && trackData.item) {
        const track = trackData.item;
        const isPlaying = trackData.is_playing;
        
        display.innerHTML = `
            <div class="track-display">
                ${track.album.images[0] ? `<img src="${track.album.images[0].url}" alt="Album cover" class="track-image">` : ''}
                <div class="track-details">
                    <div class="track-name">${track.name}</div>
                    <div class="track-artist">${track.artists.map(a => a.name).join(', ')}</div>
                    <div class="track-progress">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: ${(trackData.progress_ms / track.duration_ms) * 100}%"></div>
                        </div>
                        <div class="progress-time">
                            ${formatTime(trackData.progress_ms)} / ${formatTime(track.duration_ms)}
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Update play/pause button
        const playPauseBtn = document.getElementById('play-pause-btn');
        playPauseBtn.textContent = isPlaying ? '⏸️' : '▶️';
        
    } else {
        display.innerHTML = '<div class="no-track">No track currently playing</div>';
    }
}

function spotifyControl(action) {
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'spotify_control',
            control_action: action,
            _wpnonce: '<?php echo wp_create_nonce('spotify_control'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update UI after control action
            setTimeout(getCurrentTrack, 1000);
        } else {
            console.error('Spotify control error:', data.data);
        }
    })
    .catch(error => {
        console.error('Error controlling Spotify:', error);
    });
}

function setVolume(volume) {
    document.getElementById('volume-display').textContent = volume + '%';
    
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'set_spotify_volume',
            volume: volume,
            _wpnonce: '<?php echo wp_create_nonce('spotify_volume'); ?>'
        })
    })
    .then(response => response.json())
    .catch(error => {
        console.error('Error setting volume:', error);
    });
}

function getAvailableDevices() {
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'get_spotify_devices',
            _wpnonce: '<?php echo wp_create_nonce('spotify_devices'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.data.devices) {
            updateDeviceSelector(data.data.devices);
        }
    })
    .catch(error => {
        console.error('Error fetching devices:', error);
    });
}

function updateDeviceSelector(devices) {
    const selector = document.getElementById('device-selector');
    selector.innerHTML = '';
    
    devices.forEach(device => {
        const option = document.createElement('option');
        option.value = device.id;
        option.textContent = `${device.name} (${device.type})`;
        option.selected = device.is_active;
        selector.appendChild(option);
    });
}

function setActiveDevice(deviceId) {
    if (!deviceId) return;
    
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'set_active_device',
            device_id: deviceId,
            _wpnonce: '<?php echo wp_create_nonce('spotify_device'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('✅ Device changed successfully', 'success');
        } else {
            showNotification('❌ Failed to change device', 'error');
        }
    })
    .catch(error => {
        console.error('Error setting device:', error);
    });
}

function showAnalyticsTab(tab) {
    // Update tab buttons
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    
    // Load analytics data
    loadAnalytics(tab);
}

function loadAnalytics(type) {
    const content = document.getElementById('analytics-content');
    content.innerHTML = '<div class="analytics-loading">Loading analytics...</div>';
    
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'get_playlist_analytics',
            analytics_type: type,
            _wpnonce: '<?php echo wp_create_nonce('playlist_analytics'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayAnalytics(type, data.data);
        } else {
            content.innerHTML = '<div class="analytics-error">Error loading analytics</div>';
        }
    })
    .catch(error => {
        console.error('Error loading analytics:', error);
        content.innerHTML = '<div class="analytics-error">Error loading analytics</div>';
    });
}

function displayAnalytics(type, data) {
    const content = document.getElementById('analytics-content');
    
    switch (type) {
        case 'popular':
            content.innerHTML = `
                <div class="popular-tracks">
                    <h4>📈 Most Played Tracks</h4>
                    <div class="track-list">
                        ${data.map(track => `
                            <div class="analytics-track-item">
                                <div class="track-info">
                                    <strong>${track.song_title}</strong> by ${track.artist_name}
                                    <div class="track-submitter">@${track.instagram_id}</div>
                                </div>
                                <div class="track-stats">
                                    <span class="play-count">▶️ ${track.play_count}</span>
                                    <span class="coffee-count">☕ ${track.free_coffee_claimed}</span>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
            break;
            
        case 'recent':
            content.innerHTML = `
                <div class="recent-tracks">
                    <h4>🕒 Recently Added Tracks</h4>
                    <div class="track-list">
                        ${data.map(track => `
                            <div class="analytics-track-item">
                                <div class="track-info">
                                    <strong>${track.song_title}</strong> by ${track.artist_name}
                                    <div class="track-date">Added ${formatDate(track.approved_at)}</div>
                                </div>
                                <div class="track-submitter">
                                    <span>@${track.instagram_id}</span>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
            break;
            
        case 'genres':
            content.innerHTML = `
                <div class="genre-analytics">
                    <h4>🎼 Genre Distribution</h4>
                    <div class="genre-chart">
                        ${Object.entries(data).map(([genre, count]) => {
                            const percentage = Math.round((count.count / count.total) * 100);
                            return `
                                <div class="genre-bar">
                                    <div class="genre-label">${genre}</div>
                                    <div class="genre-progress">
                                        <div class="genre-fill" style="width: ${percentage}%"></div>
                                        <span class="genre-count">${count.count} tracks (${percentage}%)</span>
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                </div>
            `;
            break;
    }
}

function refreshPlaylistInfo() {
    location.reload();
}

function formatTime(ms) {
    const minutes = Math.floor(ms / 60000);
    const seconds = Math.floor((ms % 60000) / 1000);
    return `${minutes}:${seconds.toString().padStart(2, '0')}`;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffTime = Math.abs(now - date);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays === 1) return 'today';
    if (diffDays === 2) return 'yesterday';
    if (diffDays <= 7) return `${diffDays} days ago`;
    
    return date.toLocaleDateString();
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notice notice-${type} is-dismissible`;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '10000';
    notification.innerHTML = `<p>${message}</p>`;
    
    document.body.appendChild(notification);
    
    setTimeout(() => notification.remove(), 5000);
}

// Add CSS for analytics and track display
const analyticsCSS = `
<style>
.track-display {
    display: flex;
    align-items: center;
    gap: 15px;
}

.track-image {
    width: 60px;
    height: 60px;
    border-radius: 8px;
    flex-shrink: 0;
}

.track-details {
    flex: 1;
}

.track-name {
    font-size: 1.2rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.track-artist {
    font-size: 1rem;
    opacity: 0.8;
    margin-bottom: 10px;
}

.track-progress {
    margin-top: 10px;
}

.progress-bar {
    width: 100%;
    height: 4px;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 2px;
    overflow: hidden;
    margin-bottom: 5px;
}

.progress-fill {
    height: 100%;
    background: white;
    border-radius: 2px;
    transition: width 1s ease;
}

.progress-time {
    font-size: 0.9rem;
    opacity: 0.8;
}

.no-track {
    text-align: center;
    font-style: italic;
    opacity: 0.8;
}

.analytics-track-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    border: 1px solid #e1e5e9;
    border-radius: 8px;
    margin-bottom: 10px;
    background: #fafbfc;
}

.analytics-track-item:hover {
    background: white;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.track-submitter {
    font-size: 0.9rem;
    color: #1DB954;
    font-weight: 500;
}

.track-date {
    font-size: 0.8rem;
    color: #666;
    margin-top: 5px;
}

.track-stats {
    display: flex;
    gap: 10px;
    font-size: 0.9rem;
}

.play-count {
    background: #e3f2fd;
    color: #1976d2;
    padding: 4px 8px;
    border-radius: 12px;
}

.coffee-count {
    background: #fff3e0;
    color: #f57c00;
    padding: 4px 8px;
    border-radius: 12px;
}

.genre-chart {
    display: grid;
    gap: 15px;
}

.genre-bar {
    display: flex;
    align-items: center;
    gap: 15px;
}

.genre-label {
    min-width: 80px;
    font-weight: 500;
    color: #333;
}

.genre-progress {
    flex: 1;
    height: 25px;
    background: #f0f0f0;
    border-radius: 12px;
    position: relative;
    overflow: hidden;
}

.genre-fill {
    height: 100%;
    background: linear-gradient(135deg, #1DB954 0%, #1ed760 100%);
    border-radius: 12px;
    transition: width 0.5s ease;
}

.genre-count {
    position: absolute;
    top: 50%;
    left: 10px;
    transform: translateY(-50%);
    font-size: 0.8rem;
    font-weight: 500;
    color: white;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
}

.analytics-loading,
.analytics-error {
    text-align: center;
    padding: 40px;
    color: #666;
    font-style: italic;
}
</style>
`;

// Inject the CSS
document.head.insertAdjacentHTML('beforeend', analyticsCSS);
</script>
