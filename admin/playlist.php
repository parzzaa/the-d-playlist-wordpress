<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$campaigns_table = $wpdb->prefix . 'dpp_campaigns';
$submissions_table = $wpdb->prefix . 'dpp_submissions';
$playlist_table = $wpdb->prefix . 'dpp_playlist';
$play_history_table = $wpdb->prefix . 'dpp_play_history';
$presence_table = $wpdb->prefix . 'dpp_presence_verification';

$active_campaign = $wpdb->get_row("SELECT * FROM $campaigns_table WHERE status = 'active' ORDER BY id DESC LIMIT 1");

if (!$active_campaign) {
    echo '<div class="notice notice-error"><p>No active campaign found.</p></div>';
    return;
}

// Handle song play logging
if (isset($_POST['log_play']) && wp_verify_nonce($_POST['_wpnonce'], 'dpp_log_play')) {
    $playlist_id = intval($_POST['playlist_id']);
    $submission_id = intval($_POST['submission_id']) ?: null;
    $staff_member = sanitize_text_field($_POST['staff_member']);
    $customer_present = isset($_POST['customer_present']) ? 1 : 0;
    $coffee_given = isset($_POST['coffee_given']) ? 1 : 0;
    
    // Determine shift based on current time
    $current_hour = intval(date('H'));
    if ($current_hour >= 8 && $current_hour < 12) {
        $shift = 'morning';
    } elseif ($current_hour >= 12 && $current_hour < 18) {
        $shift = 'afternoon';
    } else {
        $shift = 'evening';
    }
    
    $result = $wpdb->insert(
        $play_history_table,
        array(
            'playlist_id' => $playlist_id,
            'submission_id' => $submission_id,
            'shift' => $shift,
            'staff_member' => $staff_member,
            'customer_present' => $customer_present,
            'coffee_given' => $coffee_given
        )
    );
    
    if ($result && $submission_id) {
        // Update submission play count
        $wpdb->query($wpdb->prepare(
            "UPDATE $submissions_table SET play_count = play_count + 1, last_played = NOW() WHERE id = %d",
            $submission_id
        ));
        
        // Update free coffee claimed count
        if ($coffee_given) {
            $wpdb->query($wpdb->prepare(
                "UPDATE $submissions_table SET free_coffee_claimed = free_coffee_claimed + 1 WHERE id = %d",
                $submission_id
            ));
        }
    }
    
    echo '<div class="notice notice-success"><p>Song play logged successfully!</p></div>';
}

// Handle verification code check
if (isset($_POST['verify_code']) && wp_verify_nonce($_POST['_wpnonce'], 'dpp_verify_code')) {
    $verification_code = sanitize_text_field($_POST['verification_code']);
    $staff_member = sanitize_text_field($_POST['staff_member']);
    
    $verification = $wpdb->get_row($wpdb->prepare(
        "SELECT pv.*, s.song_title, s.artist_name, s.instagram_id 
         FROM $presence_table pv 
         JOIN $submissions_table s ON pv.submission_id = s.id 
         WHERE pv.verification_code = %s AND pv.coffee_claimed = 0",
        $verification_code
    ));
    
    if ($verification) {
        // Mark coffee as claimed
        $wpdb->update(
            $presence_table,
            array('coffee_claimed' => 1, 'staff_verified_by' => $staff_member),
            array('id' => $verification->id)
        );
        
        echo '<div class="notice notice-success">
            <p><strong>Verification Successful!</strong><br>
            Customer: @' . esc_html($verification->instagram_id) . '<br>
            Song: ' . esc_html($verification->song_title) . ' - ' . esc_html($verification->artist_name) . '<br>
            <strong>Give them a free coffee!</strong></p>
        </div>';
    } else {
        echo '<div class="notice notice-error"><p>Invalid verification code or coffee already claimed.</p></div>';
    }
}

// Get current playlist
$current_time = date('H:i');
$time_slot = 'any';
if (date('H') >= 8 && date('H') < 12) {
    $time_slot = 'morning';
} elseif (date('H') >= 12 && date('H') < 18) {
    $time_slot = 'afternoon';
} elseif (date('H') >= 18 && date('H') < 22) {
    $time_slot = 'evening';
} else {
    $time_slot = 'night';
}

$playlist_query = "
    SELECT p.*, s.instagram_id, s.submission_type, s.spotify_link, s.apple_music_link 
    FROM $playlist_table p 
    LEFT JOIN $submissions_table s ON p.submission_id = s.id 
    WHERE p.campaign_id = %d 
    AND (p.time_slot = %s OR p.time_slot = 'any')
    ORDER BY p.play_order ASC, p.id ASC
";

$playlist = $wpdb->get_results($wpdb->prepare($playlist_query, $active_campaign->id, $time_slot));

// Get recently played songs (last 2 hours)
$recent_plays = $wpdb->get_results(
    "SELECT ph.*, p.song_title, p.artist_name, s.instagram_id 
     FROM $play_history_table ph 
     JOIN $playlist_table p ON ph.playlist_id = p.id 
     LEFT JOIN $submissions_table s ON ph.submission_id = s.id 
     WHERE ph.played_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR) 
     ORDER BY ph.played_at DESC"
);
?>

<div class="wrap">
    <h1>Playlist Management - <?php echo esc_html($active_campaign->name); ?></h1>
    
    <!-- Staff Controls -->
    <div class="dpp-staff-controls">
        <div class="dpp-control-section">
            <h2>🎵 Now Playing Controls</h2>
            <div class="dpp-current-info">
                <div class="dpp-time-info">
                    <strong>Current Time:</strong> <?php echo $current_time; ?> 
                    <span class="dpp-shift-badge dpp-shift-<?php echo $time_slot; ?>"><?php echo ucfirst($time_slot); ?> Shift</span>
                </div>
                <div class="dpp-playlist-info">
                    <strong>Active Playlist:</strong> <?php echo count($playlist); ?> songs available for this time slot
                </div>
            </div>
        </div>
        
        <!-- Verification Code Checker -->
        <div class="dpp-control-section">
            <h3>☕ Customer Verification</h3>
            <form method="post" class="dpp-verification-form">
                <?php wp_nonce_field('dpp_verify_code'); ?>
                <div class="dpp-form-row">
                    <input type="text" name="verification_code" placeholder="Enter customer's verification code" 
                           class="dpp-code-input" maxlength="10" required>
                    <input type="text" name="staff_member" placeholder="Your name" 
                           class="dpp-staff-input" required>
                    <button type="submit" name="verify_code" class="button button-primary">Verify & Give Coffee</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Current Playlist -->
    <div class="dpp-playlist-section">
        <h2>🎶 Current Playlist (<?php echo ucfirst($time_slot); ?> Time Slot)</h2>
        
        <?php if ($playlist): ?>
            <div class="dpp-playlist-grid">
                <?php foreach ($playlist as $index => $song): ?>
                    <div class="dpp-song-card <?php echo $song->is_house_track ? 'house-track' : 'customer-track'; ?>">
                        <div class="dpp-song-info">
                            <div class="dpp-song-title"><?php echo esc_html($song->song_title); ?></div>
                            <div class="dpp-song-artist"><?php echo esc_html($song->artist_name); ?></div>
                            <?php if ($song->instagram_id): ?>
                                <div class="dpp-song-submitter">by @<?php echo esc_html($song->instagram_id); ?></div>
                            <?php else: ?>
                                <div class="dpp-song-submitter">House Track</div>
                            <?php endif; ?>
                            
                            <div class="dpp-song-meta">
                                <?php if ($song->duration_seconds): ?>
                                    <span class="dpp-duration"><?php echo gmdate('i:s', $song->duration_seconds); ?></span>
                                <?php endif; ?>
                                <?php if ($song->bpm): ?>
                                    <span class="dpp-bpm"><?php echo $song->bpm; ?> BPM</span>
                                <?php endif; ?>
                                <?php if ($song->genre): ?>
                                    <span class="dpp-genre"><?php echo esc_html($song->genre); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="dpp-song-actions">
                            <?php if ($song->spotify_link): ?>
                                <a href="<?php echo esc_url($song->spotify_link); ?>" target="_blank" 
                                   class="button button-small dpp-spotify-btn">🎵 Spotify</a>
                            <?php endif; ?>
                            
                            <?php if ($song->apple_music_link): ?>
                                <a href="<?php echo esc_url($song->apple_music_link); ?>" target="_blank" 
                                   class="button button-small dpp-apple-btn">🍎 Apple Music</a>
                            <?php endif; ?>
                            
                            <button type="button" class="button button-primary dpp-play-btn" 
                                    onclick="logPlay(<?php echo $song->id; ?>, <?php echo $song->submission_id ?: 'null'; ?>, '<?php echo esc_js($song->song_title); ?>', '<?php echo esc_js($song->artist_name); ?>')">
                                ▶️ Mark as Played
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="dpp-no-songs">
                <p>No songs available for the current time slot. Add some songs to the playlist or check the time slot settings.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Recently Played -->
    <div class="dpp-recent-plays">
        <h2>🕐 Recently Played (Last 2 Hours)</h2>
        <?php if ($recent_plays): ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Song</th>
                        <th>Submitter</th>
                        <th>Customer Present</th>
                        <th>Coffee Given</th>
                        <th>Staff</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_plays as $play): ?>
                        <tr>
                            <td><?php echo date('H:i', strtotime($play->played_at)); ?></td>
                            <td>
                                <strong><?php echo esc_html($play->song_title); ?></strong><br>
                                <small><?php echo esc_html($play->artist_name); ?></small>
                            </td>
                            <td>
                                <?php if ($play->instagram_id): ?>
                                    @<?php echo esc_html($play->instagram_id); ?>
                                <?php else: ?>
                                    <em>House track</em>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="dpp-status dpp-status-<?php echo $play->customer_present ? 'yes' : 'no'; ?>">
                                    <?php echo $play->customer_present ? 'Yes' : 'No'; ?>
                                </span>
                            </td>
                            <td>
                                <span class="dpp-status dpp-status-<?php echo $play->coffee_given ? 'yes' : 'no'; ?>">
                                    <?php echo $play->coffee_given ? 'Yes' : 'No'; ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($play->staff_member); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No songs played in the last 2 hours.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Play Logging Modal -->
<div id="dpp-play-modal" class="dpp-modal" style="display: none;">
    <div class="dpp-modal-content">
        <span class="dpp-close">&times;</span>
        <h2>Log Song Play</h2>
        <form method="post" id="dpp-play-form">
            <?php wp_nonce_field('dpp_log_play'); ?>
            <input type="hidden" name="playlist_id" id="modal-playlist-id">
            <input type="hidden" name="submission_id" id="modal-submission-id">
            
            <div class="dpp-modal-song-info">
                <div id="modal-song-title"></div>
                <div id="modal-song-artist"></div>
            </div>
            
            <div class="dpp-form-group">
                <label for="modal-staff-member">Staff Member Name *</label>
                <input type="text" name="staff_member" id="modal-staff-member" required 
                       placeholder="Enter your name">
            </div>
            
            <div class="dpp-form-group">
                <label class="dpp-checkbox-label">
                    <input type="checkbox" name="customer_present" id="modal-customer-present">
                    Customer was present in the cafe
                </label>
            </div>
            
            <div class="dpp-form-group">
                <label class="dpp-checkbox-label">
                    <input type="checkbox" name="coffee_given" id="modal-coffee-given">
                    Free coffee was given
                </label>
            </div>
            
            <div class="dpp-form-actions">
                <button type="submit" name="log_play" class="button button-primary">Log Play</button>
                <button type="button" class="button dpp-cancel-btn">Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
.dpp-staff-controls {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.dpp-control-section {
    margin-bottom: 25px;
}

.dpp-control-section:last-child {
    margin-bottom: 0;
}

.dpp-current-info {
    display: flex;
    gap: 30px;
    margin-top: 10px;
    flex-wrap: wrap;
}

.dpp-time-info, .dpp-playlist-info {
    font-size: 14px;
    color: #666;
}

.dpp-shift-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
    text-transform: uppercase;
    margin-left: 10px;
}

.dpp-shift-morning {
    background: #fff3cd;
    color: #856404;
}

.dpp-shift-afternoon {
    background: #d4edda;
    color: #155724;
}

.dpp-shift-evening {
    background: #d1ecf1;
    color: #0c5460;
}

.dpp-shift-night {
    background: #e2e3e5;
    color: #383d41;
}

.dpp-verification-form {
    margin-top: 15px;
}

.dpp-form-row {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

.dpp-code-input, .dpp-staff-input {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.dpp-code-input {
    width: 150px;
    text-transform: uppercase;
    font-family: monospace;
    font-weight: bold;
}

.dpp-staff-input {
    width: 200px;
}

.dpp-playlist-section {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.dpp-playlist-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.dpp-song-card {
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    padding: 15px;
    background: #f8f9fa;
    transition: all 0.3s ease;
}

.dpp-song-card:hover {
    border-color: #667eea;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.dpp-song-card.customer-track {
    border-left: 4px solid #48bb78;
}

.dpp-song-card.house-track {
    border-left: 4px solid #9f7aea;
}

.dpp-song-title {
    font-size: 16px;
    font-weight: bold;
    color: #333;
    margin-bottom: 5px;
}

.dpp-song-artist {
    font-size: 14px;
    color: #666;
    margin-bottom: 5px;
}

.dpp-song-submitter {
    font-size: 12px;
    color: #667eea;
    margin-bottom: 10px;
}

.dpp-song-meta {
    display: flex;
    gap: 10px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}

.dpp-duration, .dpp-bpm, .dpp-genre {
    background: #e2e8f0;
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 11px;
    color: #4a5568;
}

.dpp-song-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.dpp-spotify-btn {
    background: #1db954 !important;
    color: white !important;
    border-color: #1db954 !important;
}

.dpp-apple-btn {
    background: #fa233b !important;
    color: white !important;
    border-color: #fa233b !important;
}

.dpp-play-btn {
    background: #667eea !important;
    border-color: #667eea !important;
}

.dpp-recent-plays {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.dpp-no-songs {
    text-align: center;
    padding: 40px;
    color: #666;
    font-style: italic;
}

/* Modal Styles */
.dpp-modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.dpp-modal-content {
    background-color: white;
    margin: 5% auto;
    padding: 20px;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    position: relative;
}

.dpp-close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    position: absolute;
    right: 15px;
    top: 10px;
}

.dpp-close:hover {
    color: #000;
}

.dpp-modal-song-info {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
    text-align: center;
}

.dpp-modal-song-info div:first-child {
    font-size: 18px;
    font-weight: bold;
    color: #333;
}

.dpp-modal-song-info div:last-child {
    font-size: 14px;
    color: #666;
    margin-top: 5px;
}

.dpp-form-group {
    margin-bottom: 15px;
}

.dpp-form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: #333;
}

.dpp-form-group input[type="text"] {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.dpp-checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    font-size: 14px;
}

.dpp-form-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 20px;
}

.dpp-status {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
    text-transform: uppercase;
}

.dpp-status-yes {
    background: #c6f6d5;
    color: #2f855a;
}

.dpp-status-no {
    background: #fed7d7;
    color: #c53030;
}

@media (max-width: 768px) {
    .dpp-playlist-grid {
        grid-template-columns: 1fr;
    }
    
    .dpp-current-info {
        flex-direction: column;
        gap: 10px;
    }
    
    .dpp-form-row {
        flex-direction: column;
        align-items: stretch;
    }
    
    .dpp-code-input, .dpp-staff-input {
        width: 100%;
    }
    
    .dpp-song-actions {
        flex-direction: column;
    }
}
</style>

<script>
function logPlay(playlistId, submissionId, songTitle, songArtist) {
    document.getElementById('modal-playlist-id').value = playlistId;
    document.getElementById('modal-submission-id').value = submissionId || '';
    document.getElementById('modal-song-title').textContent = songTitle;
    document.getElementById('modal-song-artist').textContent = songArtist;
    
    document.getElementById('dpp-play-modal').style.display = 'block';
}

// Modal close functionality
document.addEventListener('DOMContentLoaded', function() {
    var modal = document.getElementById('dpp-play-modal');
    var closeBtn = document.querySelector('.dpp-close');
    var cancelBtn = document.querySelector('.dpp-cancel-btn');
    
    closeBtn.onclick = function() {
        modal.style.display = 'none';
    }
    
    cancelBtn.onclick = function() {
        modal.style.display = 'none';
    }
    
    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    
    // Auto-uppercase verification codes
    var codeInput = document.querySelector('.dpp-code-input');
    if (codeInput) {
        codeInput.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }
});
</script>
