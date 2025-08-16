<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$campaigns_table = $wpdb->prefix . 'dpp_campaigns';
$submissions_table = $wpdb->prefix . 'dpp_submissions';
$playlist_table = $wpdb->prefix . 'dpp_playlist';

// Get active campaign
$active_campaign = $wpdb->get_row("SELECT * FROM $campaigns_table WHERE status = 'active' ORDER BY id DESC LIMIT 1");

if (!$active_campaign) {
    echo '<div class="dpp-message error">No active campaign found.</div>';
    return;
}

// Get recent approved submissions with Spotify links
$recent_submissions = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM $submissions_table 
     WHERE campaign_id = %d AND status = 'approved' AND spotify_link IS NOT NULL AND spotify_link != ''
     ORDER BY approved_at DESC 
     LIMIT %d",
    $active_campaign->id,
    isset($atts['limit']) ? intval($atts['limit']) : 10
));

// Get current playlist for today
$current_time = current_time('H:i:s');
$current_time_slot = 'any';
if ($current_time >= '08:00:00' && $current_time < '12:00:00') {
    $current_time_slot = 'morning';
} elseif ($current_time >= '12:00:00' && $current_time < '17:00:00') {
    $current_time_slot = 'afternoon';
} elseif ($current_time >= '17:00:00' && $current_time < '21:00:00') {
    $current_time_slot = 'evening';
} else {
    $current_time_slot = 'night';
}

$current_playlist = $wpdb->get_results($wpdb->prepare(
    "SELECT p.*, s.spotify_link, s.instagram_id 
     FROM $playlist_table p 
     LEFT JOIN $submissions_table s ON p.submission_id = s.id 
     WHERE p.campaign_id = %d AND (p.time_slot = %s OR p.time_slot = 'any')
     ORDER BY p.play_order ASC, p.id ASC 
     LIMIT 20",
    $active_campaign->id,
    $current_time_slot
));

// Check if Spotify is connected
$spotify_connected = !empty(get_option('dpp_spotify_access_token'));
$auto_play = get_option('dpp_auto_play_enabled', 0);
$show_controls = get_option('dpp_show_player_controls', 1);
?>

<div class="dpp-playlist-container">
    <!-- Campaign Header -->
    <div class="dpp-campaign-header">
        <h2>🎵 <?php echo esc_html($active_campaign->name); ?></h2>
        <p class="dpp-campaign-description"><?php echo esc_html($active_campaign->description); ?></p>
        
        <div class="dpp-campaign-stats">
            <div class="dpp-stat">
                <span class="dpp-stat-number"><?php echo count($recent_submissions); ?></span>
                <span class="dpp-stat-label">Songs with Spotify</span>
            </div>
            <div class="dpp-stat">
                <span class="dpp-stat-number"><?php echo ucfirst($current_time_slot); ?></span>
                <span class="dpp-stat-label">Current Time Slot</span>
            </div>
            <?php if ($spotify_connected): ?>
                <div class="dpp-stat">
                    <span class="dpp-stat-number">✅</span>
                    <span class="dpp-stat-label">Spotify Connected</span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Spotify Playlist Embed -->
    <?php 
    $playlist_url = get_option('dpp_spotify_playlist_url');
    $playlist_title = get_option('dpp_playlist_display_title', 'D Project Playlist - Now Playing');
    if ($playlist_url): 
    ?>
    <div class="dpp-spotify-playlist">
        <h3><?php echo esc_html($playlist_title); ?></h3>
        <div class="dpp-playlist-embed">
            <?php
            // Extract playlist ID from Spotify URL
            if (preg_match('/playlist\/([a-zA-Z0-9]+)/', $playlist_url, $matches)) {
                $playlist_id = $matches[1];
                $embed_height = get_option('dpp_playlist_embed_height', 600);
                echo '<iframe src="https://open.spotify.com/embed/playlist/' . $playlist_id . '?utm_source=generator&theme=0" width="100%" height="' . $embed_height . '" frameBorder="0" allowfullscreen="" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" loading="lazy"></iframe>';
            } else {
                echo '<div class="dpp-playlist-error">Invalid Spotify playlist URL. Please check the settings.</div>';
            }
            ?>
        </div>
        <div class="dpp-playlist-actions">
            <a href="<?php echo esc_url($playlist_url); ?>" target="_blank" class="dpp-open-spotify-btn">
                🎧 Open Full Playlist in Spotify
            </a>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($spotify_connected): ?>
    <!-- Currently Playing Section -->
    <div class="dpp-current-playing">
        <h3>🎧 Now Playing</h3>
        <div id="current-track-info" class="dpp-current-track">
            <div class="dpp-loading">Loading current track...</div>
        </div>
        <button type="button" class="dpp-refresh-btn" onclick="getCurrentTrack()">🔄 Refresh</button>
    </div>
    <?php endif; ?>

    <!-- Recent Spotify Submissions -->
    <?php if ($recent_submissions): ?>
    <div class="dpp-spotify-submissions">
        <h3>🎵 Recent Spotify Submissions (Last 10)</h3>
        <div class="dpp-tracks-grid">
            <?php foreach ($recent_submissions as $submission): ?>
                <div class="dpp-track-card" data-track-id="<?php echo esc_attr($submission->id); ?>">
                    <div class="dpp-track-info">
                        <h4><?php echo esc_html($submission->song_title); ?></h4>
                        <p class="dpp-artist"><?php echo esc_html($submission->artist_name); ?></p>
                        <p class="dpp-submitter">by @<?php echo esc_html($submission->instagram_id); ?></p>
                        
                        <?php if ($submission->play_count > 0): ?>
                            <div class="dpp-play-stats">
                                <span class="dpp-plays">▶️ <?php echo $submission->play_count; ?> plays</span>
                                <?php if ($submission->free_coffee_claimed > 0): ?>
                                    <span class="dpp-coffees">☕ <?php echo $submission->free_coffee_claimed; ?> coffees</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="dpp-track-actions">
                        <?php if ($submission->spotify_link): ?>
                            <button type="button" class="dpp-preview-btn" 
                                    onclick="loadSpotifyTrack('<?php echo esc_js($submission->spotify_link); ?>', <?php echo $submission->id; ?>)">
                                🎵 Preview
                            </button>
                            <a href="<?php echo esc_url($submission->spotify_link); ?>" 
                               target="_blank" class="dpp-spotify-btn">
                                🎧 Open in Spotify
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="dpp-track-player" id="player-<?php echo $submission->id; ?>"></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="dpp-no-spotify">
        <h3>🎵 No Spotify Submissions Yet</h3>
        <p>Be the first to submit a song with a Spotify link!</p>
        <a href="<?php echo site_url('/submit-song/'); ?>" class="dpp-submit-link">Submit Your Song</a>
    </div>
    <?php endif; ?>

    <!-- Current Time Slot Playlist -->
    <?php if ($current_playlist): ?>
    <div class="dpp-current-playlist">
        <h3>🕒 Current Playlist (<?php echo ucfirst($current_time_slot); ?> Slot)</h3>
        <div class="dpp-playlist-table">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Song</th>
                        <th>Artist</th>
                        <th>Submitter</th>
                        <th>Type</th>
                        <th>Duration</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($current_playlist as $index => $track): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><strong><?php echo esc_html($track->song_title); ?></strong></td>
                            <td><?php echo esc_html($track->artist_name); ?></td>
                            <td>
                                <?php if ($track->instagram_id): ?>
                                    @<?php echo esc_html($track->instagram_id); ?>
                                <?php else: ?>
                                    <em>House Track</em>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($track->is_house_track): ?>
                                    <span class="dpp-house-tag">🏠 House</span>
                                <?php else: ?>
                                    <span class="dpp-user-tag">👤 User</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo gmdate('i:s', $track->duration_seconds); ?></td>
                            <td>
                                <?php if ($track->spotify_link): ?>
                                    <button type="button" class="dpp-mini-play-btn" 
                                            onclick="loadSpotifyTrack('<?php echo esc_js($track->spotify_link); ?>', 'playlist-<?php echo $track->id; ?>')">
                                        ▶️
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Instructions -->
    <div class="dpp-instructions">
        <h3>📖 How It Works</h3>
        <div class="dpp-instructions-grid">
            <div class="dpp-instruction-card">
                <div class="dpp-step-number">1</div>
                <h4>Submit Your Song</h4>
                <p>Add your favorite song with Spotify link to our playlist</p>
            </div>
            <div class="dpp-instruction-card">
                <div class="dpp-step-number">2</div>
                <h4>Wait for Approval</h4>
                <p>Our team reviews and adds approved songs to the rotation</p>
            </div>
            <div class="dpp-instruction-card">
                <div class="dpp-step-number">3</div>
                <h4>Visit the Cafe</h4>
                <p>Come to D Project Cafe and listen for your song</p>
            </div>
            <div class="dpp-instruction-card">
                <div class="dpp-step-number">4</div>
                <h4>Claim Your Reward</h4>
                <p>Show your Instagram when your song plays for free coffee!</p>
            </div>
        </div>
    </div>
</div>

<style>
.dpp-playlist-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.dpp-spotify-playlist {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.dpp-spotify-playlist h3 {
    margin: 0 0 25px 0;
    color: #333;
    font-size: 20px;
    text-align: center;
}

.dpp-playlist-embed {
    margin-bottom: 20px;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.dpp-playlist-error {
    background: #fff3cd;
    color: #856404;
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    border: 1px solid #ffeaa7;
}

.dpp-playlist-actions {
    text-align: center;
}

.dpp-open-spotify-btn {
    display: inline-block;
    background: linear-gradient(135deg, #1DB954 0%, #1ed760 100%);
    color: white;
    padding: 12px 24px;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(29, 185, 84, 0.2);
}

.dpp-open-spotify-btn:hover {
    background: linear-gradient(135deg, #1ed760 0%, #1DB954 100%);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(29, 185, 84, 0.3);
}

.dpp-current-playing {
    background: linear-gradient(135deg, #1DB954 0%, #1ed760 100%);
    color: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 30px;
    box-shadow: 0 8px 32px rgba(29, 185, 84, 0.2);
}

.dpp-current-playing h3 {
    margin: 0 0 20px 0;
    font-size: 20px;
}

.dpp-current-track {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    backdrop-filter: blur(10px);
    margin-bottom: 15px;
}

.dpp-loading {
    text-align: center;
    font-style: italic;
    opacity: 0.8;
}

.dpp-refresh-btn {
    background: rgba(255, 255, 255, 0.2);
    border: 1px solid rgba(255, 255, 255, 0.3);
    color: white;
    padding: 10px 15px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
}

.dpp-refresh-btn:hover {
    background: rgba(255, 255, 255, 0.3);
}

.dpp-spotify-submissions {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.dpp-spotify-submissions h3 {
    margin: 0 0 25px 0;
    color: #333;
    font-size: 20px;
}

.dpp-tracks-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}

.dpp-track-card {
    border: 1px solid #e1e5e9;
    border-radius: 10px;
    padding: 20px;
    transition: all 0.3s ease;
    background: #fafbfc;
}

.dpp-track-card:hover {
    border-color: #1DB954;
    box-shadow: 0 4px 15px rgba(29, 185, 84, 0.1);
    transform: translateY(-2px);
}

.dpp-track-info h4 {
    margin: 0 0 8px 0;
    color: #333;
    font-size: 16px;
}

.dpp-artist {
    margin: 0 0 5px 0;
    color: #666;
    font-weight: 500;
}

.dpp-submitter {
    margin: 0 0 15px 0;
    color: #1DB954;
    font-size: 14px;
    font-weight: 600;
}

.dpp-play-stats {
    display: flex;
    gap: 15px;
    margin-bottom: 15px;
}

.dpp-plays, .dpp-coffees {
    font-size: 12px;
    background: #e3f2fd;
    color: #1976d2;
    padding: 4px 8px;
    border-radius: 12px;
}

.dpp-track-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.dpp-preview-btn, .dpp-spotify-btn {
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.dpp-preview-btn {
    background: #667eea;
    color: white;
    border: none;
}

.dpp-preview-btn:hover {
    background: #5a6fd8;
}

.dpp-spotify-btn {
    background: #1DB954;
    color: white;
}

.dpp-spotify-btn:hover {
    background: #1ed760;
    color: white;
}

.dpp-track-player {
    margin-top: 15px;
}

.dpp-current-playlist {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.dpp-playlist-table table {
    width: 100%;
    border-collapse: collapse;
}

.dpp-playlist-table th,
.dpp-playlist-table td {
    padding: 12px 8px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.dpp-playlist-table th {
    background: #f8f9fa;
    font-weight: 600;
    color: #333;
}

.dpp-house-tag {
    background: #ffeaa7;
    color: #2d3436;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
}

.dpp-user-tag {
    background: #74b9ff;
    color: white;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
}

.dpp-mini-play-btn {
    background: #1DB954;
    color: white;
    border: none;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 12px;
}

.dpp-mini-play-btn:hover {
    background: #1ed760;
}

.dpp-no-spotify {
    background: white;
    padding: 40px;
    border-radius: 12px;
    text-align: center;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.dpp-submit-link {
    display: inline-block;
    background: #667eea;
    color: white;
    padding: 12px 24px;
    text-decoration: none;
    border-radius: 8px;
    margin-top: 15px;
    font-weight: 500;
    transition: background 0.3s ease;
}

.dpp-submit-link:hover {
    background: #5a6fd8;
    color: white;
}

.dpp-instructions {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
}

.dpp-instructions h3 {
    margin: 0 0 25px 0;
    color: #333;
    font-size: 20px;
    text-align: center;
}

.dpp-instructions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.dpp-instruction-card {
    text-align: center;
    padding: 20px;
    border: 1px solid #e1e5e9;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.dpp-instruction-card:hover {
    border-color: #667eea;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.1);
    transform: translateY(-2px);
}

.dpp-step-number {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 18px;
    margin: 0 auto 15px auto;
}

.dpp-instruction-card h4 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 16px;
}

.dpp-instruction-card p {
    margin: 0;
    color: #666;
    font-size: 14px;
    line-height: 1.5;
}

@media (max-width: 768px) {
    .dpp-playlist-container {
        padding: 15px;
    }
    
    .dpp-tracks-grid {
        grid-template-columns: 1fr;
    }
    
    .dpp-instructions-grid {
        grid-template-columns: 1fr;
    }
    
    .dpp-playlist-table {
        overflow-x: auto;
    }
    
    .dpp-playlist-table table {
        min-width: 600px;
    }
}
</style>

<script>
// Load current track when page loads
document.addEventListener('DOMContentLoaded', function() {
    <?php if ($spotify_connected): ?>
    getCurrentTrack();
    
    // Refresh every 30 seconds
    setInterval(getCurrentTrack, 30000);
    <?php endif; ?>
});

function getCurrentTrack() {
    fetch(dpp_ajax.ajax_url, {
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
        const trackInfo = document.getElementById('current-track-info');
        
        if (data.success && data.data && data.data.item) {
            const track = data.data.item;
            trackInfo.innerHTML = `
                <div class="dpp-track-display">
                    ${track.album.images[0] ? `<img src="${track.album.images[0].url}" alt="Album cover" class="dpp-album-cover">` : ''}
                    <div class="dpp-track-details">
                        <div class="dpp-track-name">${track.name}</div>
                        <div class="dpp-track-artist">${track.artists.map(a => a.name).join(', ')}</div>
                        <div class="dpp-track-progress">
                            <div class="dpp-progress-bar">
                                <div class="dpp-progress-fill" style="width: ${(data.data.progress_ms / track.duration_ms) * 100}%"></div>
                            </div>
                            <div class="dpp-progress-time">
                                ${formatTime(data.data.progress_ms)} / ${formatTime(track.duration_ms)}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        } else {
            trackInfo.innerHTML = '<div class="dpp-no-track">No track currently playing</div>';
        }
    })
    .catch(error => {
        console.error('Error fetching current track:', error);
        document.getElementById('current-track-info').innerHTML = '<div class="dpp-error">Error loading track info</div>';
    });
}

function loadSpotifyTrack(spotifyUrl, containerId) {
    // Extract track ID from Spotify URL
    const trackId = spotifyUrl.match(/track\/([a-zA-Z0-9]+)/);
    if (!trackId) return;
    
    const container = document.getElementById('player-' + containerId) || document.getElementById(containerId);
    if (!container) return;
    
    // Create Spotify embed
    const embedUrl = `https://open.spotify.com/embed/track/${trackId[1]}?utm_source=generator&theme=0`;
    
    container.innerHTML = `
        <iframe src="${embedUrl}" 
                width="100%" 
                height="152" 
                frameborder="0" 
                allowfullscreen="" 
                allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" 
                loading="lazy">
        </iframe>
    `;
}

function formatTime(ms) {
    const minutes = Math.floor(ms / 60000);
    const seconds = Math.floor((ms % 60000) / 1000);
    return `${minutes}:${seconds.toString().padStart(2, '0')}`;
}
</script>

<style>
.dpp-track-display {
    display: flex;
    align-items: center;
    gap: 15px;
}

.dpp-album-cover {
    width: 60px;
    height: 60px;
    border-radius: 6px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
}

.dpp-track-details {
    flex: 1;
}

.dpp-track-name {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 5px;
}

.dpp-track-artist {
    font-size: 14px;
    opacity: 0.9;
    margin-bottom: 10px;
}

.dpp-progress-bar {
    width: 100%;
    height: 4px;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 2px;
    overflow: hidden;
    margin-bottom: 5px;
}

.dpp-progress-fill {
    height: 100%;
    background: white;
    border-radius: 2px;
    transition: width 1s ease;
}

.dpp-progress-time {
    font-size: 12px;
    opacity: 0.8;
}

.dpp-no-track,
.dpp-error {
    text-align: center;
    font-style: italic;
    opacity: 0.8;
}
</style>
