<?php
// Get current campaign
global $wpdb;
$campaigns_table = $wpdb->prefix . 'dpp_campaigns';
$campaign = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM $campaigns_table WHERE id = %d AND status = 'active'",
    $atts['campaign_id']
));

if (!$campaign) {
    echo '<div class="dpp-error">No active campaign found.</div>';
    return;
}

// Get submission count
$submissions_table = $wpdb->prefix . 'dpp_submissions';
$submission_count = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $submissions_table WHERE campaign_id = %d AND status IN ('pending', 'approved')",
    $campaign->id
));
?>

<div class="dpp-submission-container">
    <div class="dpp-campaign-header">
        <h2><?php echo esc_html($campaign->name); ?></h2>
        <p class="dpp-campaign-description"><?php echo esc_html($campaign->description); ?></p>
        <div class="dpp-campaign-stats">
            <span class="dpp-stat">
                <strong><?php echo $submission_count; ?></strong> / <?php echo $campaign->max_submissions; ?> songs submitted
            </span>
            <span class="dpp-stat">
                Campaign ends: <strong><?php echo date('M j, Y', strtotime($campaign->end_date)); ?></strong>
            </span>
        </div>
    </div>

    <div class="dpp-rules-section">
        <h3>📋 Campaign Rules</h3>
        <ul class="dpp-rules-list">
            <li>🎵 One song per Instagram account per campaign</li>
            <li>🚫 No duplicate songs allowed</li>
            <li>☕ Free coffee when your song plays and you're in the cafe</li>
            <li>🏆 First-time winners get a special cassette badge</li>
            <li>📱 Show your Instagram to staff for verification</li>
        </ul>
    </div>

    <form id="dpp-submission-form" class="dpp-form">
        <div class="dpp-form-group">
            <label for="instagram_id">Instagram Username *</label>
            <input type="text" id="instagram_id" name="instagram_id"
                   placeholder="@your_instagram_username" class="dpp-input">
            <small class="dpp-help-text">Enter your Instagram username (without @)</small>
        </div>

        <div class="dpp-form-group">
            <label for="spotify_link">Spotify Link</label>
            <input type="url" id="spotify_link" name="spotify_link" 
                   placeholder="https://open.spotify.com/track/..." class="dpp-input">
            <small class="dpp-help-text">Paste a Spotify track link and we'll auto-fill the details</small>
            <div id="spotify-preview" class="dpp-spotify-preview" style="display: none;"></div>
        </div>

        <div class="dpp-form-group">
            <label for="apple_music_link">Apple Music Link</label>
            <input type="url" id="apple_music_link" name="apple_music_link" 
                   placeholder="https://music.apple.com/..." class="dpp-input">
        </div>

        <div class="dpp-form-group">
            <label for="song_title">Song Title</label>
            <input type="text" id="song_title" name="song_title"
                   placeholder="Leave blank to auto-fill from Spotify" class="dpp-input">
            <small class="dpp-help-text">Will be auto-filled from Spotify link if provided</small>
        </div>

        <div class="dpp-form-group">
            <label for="artist_name">Artist Name</label>
            <input type="text" id="artist_name" name="artist_name"
                   placeholder="Leave blank to auto-fill from Spotify" class="dpp-input">
            <small class="dpp-help-text">Will be auto-filled from Spotify link if provided</small>
        </div>

        <div class="dpp-form-group">
            <label class="dpp-checkbox-label">
                <input type="checkbox" id="terms_agree">
                <span class="dpp-checkmark"></span>
                I agree that my song submission follows the campaign rules and I understand that duplicate songs will be rejected.
            </label>
        </div>

        <input type="hidden" name="campaign_id" value="<?php echo esc_attr($campaign->id); ?>">
        <input type="hidden" name="action" value="submit_song">
        <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('dpp_nonce'); ?>">

        <button type="submit" class="dpp-submit-btn">
            <span class="dpp-btn-text">Submit My Song</span>
            <span class="dpp-btn-loading" style="display: none;">Submitting...</span>
        </button>
    </form>

    <div id="dpp-message" class="dpp-message" style="display: none;"></div>

    <div class="dpp-verification-section">
        <h3>🎧 Already Submitted? Get Your Verification Code</h3>
        <p>If you've already submitted a song and it's been approved, get your verification code to claim your free coffee when your song plays!</p>
        
        <form id="dpp-verification-form" class="dpp-form dpp-verification-form">
            <div class="dpp-form-group">
                <label for="verify_instagram_id">Your Instagram Username</label>
                <input type="text" id="verify_instagram_id" name="instagram_id" 
                       placeholder="@your_instagram_username" class="dpp-input">
            </div>
            
            <input type="hidden" name="action" value="verify_presence">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('dpp_nonce'); ?>">
            
            <button type="submit" class="dpp-verify-btn">
                Get Verification Code
            </button>
        </form>
        
        <div id="dpp-verification-result" class="dpp-message" style="display: none;"></div>
    </div>

    <div class="dpp-current-winners">
        <h3>🏆 Recent Winners</h3>
        <div class="dpp-winners-list">
            <?php
            $recent_winners = $wpdb->get_results($wpdb->prepare(
                "SELECT s.instagram_id, s.song_title, s.artist_name, s.approved_at 
                 FROM $submissions_table s 
                 WHERE s.campaign_id = %d AND s.status = 'approved' 
                 ORDER BY s.approved_at DESC LIMIT 5",
                $campaign->id
            ));
            
            if ($recent_winners) {
                foreach ($recent_winners as $winner) {
                    echo '<div class="dpp-winner-item">';
                    echo '<span class="dpp-winner-song">' . esc_html($winner->song_title) . ' - ' . esc_html($winner->artist_name) . '</span>';
                    echo '<span class="dpp-winner-user">by @' . esc_html($winner->instagram_id) . '</span>';
                    echo '</div>';
                }
            } else {
                echo '<p class="dpp-no-winners">No approved submissions yet. Be the first!</p>';
            }
            ?>
        </div>
    </div>
</div>

<style>
.dpp-submission-container {
    max-width: 600px;
    margin: 0 auto;
    padding: 20px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.dpp-campaign-header {
    text-align: center;
    margin-bottom: 30px;
    padding: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 12px;
}

.dpp-campaign-header h2 {
    margin: 0 0 10px 0;
    font-size: 28px;
    font-weight: 700;
}

.dpp-campaign-description {
    margin: 0 0 15px 0;
    opacity: 0.9;
    font-size: 16px;
}

.dpp-campaign-stats {
    display: flex;
    justify-content: center;
    gap: 20px;
    flex-wrap: wrap;
}

.dpp-stat {
    background: rgba(255, 255, 255, 0.2);
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 14px;
}

.dpp-rules-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.dpp-rules-section h3 {
    margin: 0 0 15px 0;
    color: #333;
    font-size: 18px;
}

.dpp-rules-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.dpp-rules-list li {
    padding: 8px 0;
    font-size: 14px;
    color: #555;
}

.dpp-form {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    margin-bottom: 30px;
}

.dpp-form-group {
    margin-bottom: 20px;
}

.dpp-form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
    font-size: 14px;
}

.dpp-input {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    font-size: 16px;
    transition: border-color 0.3s ease;
    box-sizing: border-box;
}

.dpp-input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.dpp-help-text {
    display: block;
    margin-top: 5px;
    font-size: 12px;
    color: #666;
}

.dpp-checkbox-label {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    cursor: pointer;
    font-size: 14px;
    line-height: 1.4;
}

.dpp-checkbox-label input[type="checkbox"] {
    margin: 0;
}

.dpp-submit-btn, .dpp-verify-btn {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.2s ease;
}

.dpp-submit-btn:hover, .dpp-verify-btn:hover {
    transform: translateY(-2px);
}

.dpp-submit-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.dpp-message {
    padding: 15px;
    border-radius: 8px;
    margin: 20px 0;
    font-weight: 500;
}

.dpp-message.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.dpp-message.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.dpp-verification-section {
    background: #fff3cd;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.dpp-verification-section h3 {
    margin: 0 0 10px 0;
    color: #856404;
}

.dpp-verification-form {
    background: white;
    padding: 20px;
    margin-top: 15px;
}

.dpp-current-winners {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.dpp-current-winners h3 {
    margin: 0 0 15px 0;
    color: #333;
}

.dpp-winner-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.dpp-winner-item:last-child {
    border-bottom: none;
}

.dpp-winner-song {
    font-weight: 600;
    color: #333;
}

.dpp-winner-user {
    color: #667eea;
    font-size: 14px;
}

.dpp-no-winners {
    text-align: center;
    color: #666;
    font-style: italic;
}

@media (max-width: 768px) {
    .dpp-submission-container {
        padding: 15px;
    }
    
    .dpp-campaign-stats {
        flex-direction: column;
        gap: 10px;
    }
    
    .dpp-form {
        padding: 20px;
    }
    
    .dpp-winner-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}
</style>
