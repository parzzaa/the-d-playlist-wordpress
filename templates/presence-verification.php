<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$submissions_table = $wpdb->prefix . 'dpp_submissions';
$presence_table = $wpdb->prefix . 'dpp_presence_verification';

// Get user's approved submissions
$user_submissions = array();
if (isset($_GET['instagram_id']) && !empty($_GET['instagram_id'])) {
    $instagram_id = sanitize_text_field($_GET['instagram_id']);
    $user_submissions = $wpdb->get_results($wpdb->prepare(
        "SELECT s.*, 
                COALESCE(pv.verification_code, '') as verification_code,
                COALESCE(pv.coffee_claimed, 0) as coffee_claimed_today,
                COALESCE(pv.badge_claimed, 0) as badge_claimed
         FROM $submissions_table s 
         LEFT JOIN $presence_table pv ON s.id = pv.submission_id AND DATE(pv.verified_at) = CURDATE()
         WHERE s.instagram_id = %s AND s.status = 'approved'
         ORDER BY s.approved_at DESC",
        $instagram_id
    ));
}
?>

<div class="dpp-presence-container">
    <div class="dpp-presence-header">
        <h2>☕ Claim Your Reward</h2>
        <p>Show your Instagram ID to staff when your song plays to get your free coffee and badge!</p>
    </div>

    <!-- Instagram ID Input -->
    <div class="dpp-verification-form">
        <h3>🔍 Check Your Submissions</h3>
        <form id="presence-check-form">
            <div class="dpp-form-group">
                <label for="instagram_id_check">Your Instagram ID</label>
                <input type="text" 
                       id="instagram_id_check" 
                       name="instagram_id" 
                       placeholder="@your_instagram_id"
                       value="<?php echo isset($instagram_id) ? esc_attr($instagram_id) : ''; ?>"
                       required>
            </div>
            <button type="submit" class="dpp-check-btn">📋 Check My Songs</button>
        </form>
    </div>

    <?php if (!empty($user_submissions)): ?>
    <!-- User's Submissions -->
    <div class="dpp-user-submissions">
        <h3>🎵 Your Approved Songs (@<?php echo esc_html($instagram_id); ?>)</h3>
        
        <div class="dpp-submissions-grid">
            <?php foreach ($user_submissions as $submission): ?>
                <div class="dpp-submission-card <?php echo $submission->play_count > 0 ? 'has-plays' : ''; ?>">
                    <div class="dpp-song-info">
                        <h4><?php echo esc_html($submission->song_title); ?></h4>
                        <p class="dpp-artist"><?php echo esc_html($submission->artist_name); ?></p>
                        
                        <div class="dpp-submission-stats">
                            <div class="dpp-stat">
                                <span class="dpp-stat-icon">▶️</span>
                                <span class="dpp-stat-value"><?php echo $submission->play_count; ?></span>
                                <span class="dpp-stat-label">Total Plays</span>
                            </div>
                            <div class="dpp-stat">
                                <span class="dpp-stat-icon">☕</span>
                                <span class="dpp-stat-value"><?php echo $submission->free_coffee_claimed; ?></span>
                                <span class="dpp-stat-label">Coffees Claimed</span>
                            </div>
                            <div class="dpp-stat">
                                <span class="dpp-stat-icon">🏆</span>
                                <span class="dpp-stat-value"><?php echo $submission->badge_claimed ? 'Yes' : 'No'; ?></span>
                                <span class="dpp-stat-label">Badge Earned</span>
                            </div>
                        </div>
                        
                        <?php if ($submission->last_played): ?>
                            <p class="dpp-last-played">
                                Last played: <?php echo date('M j, Y g:i A', strtotime($submission->last_played)); ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="dpp-verification-section">
                        <?php if (empty($submission->verification_code)): ?>
                            <button type="button" 
                                    class="dpp-generate-code-btn"
                                    onclick="generateVerificationCode(<?php echo $submission->id; ?>, '<?php echo esc_js($instagram_id); ?>')">
                                🎫 Generate Verification Code
                            </button>
                        <?php else: ?>
                            <div class="dpp-verification-code">
                                <div class="dpp-code-display">
                                    <span class="dpp-code"><?php echo esc_html($submission->verification_code); ?></span>
                                    <p class="dpp-code-instruction">Show this code to staff when your song plays!</p>
                                </div>
                                
                                <?php if (!$submission->coffee_claimed_today): ?>
                                    <div class="dpp-claim-status">
                                        <span class="dpp-status-pending">☕ Coffee not claimed today</span>
                                    </div>
                                <?php else: ?>
                                    <div class="dpp-claim-status">
                                        <span class="dpp-status-claimed">✅ Coffee claimed today!</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($submission->spotify_link): ?>
                        <div class="dpp-song-preview">
                            <button type="button" 
                                    class="dpp-preview-btn"
                                    onclick="loadSpotifyPreview('<?php echo esc_js($submission->spotify_link); ?>', <?php echo $submission->id; ?>)">
                                🎵 Preview Song
                            </button>
                        </div>
                        <div class="dpp-spotify-player" id="preview-<?php echo $submission->id; ?>"></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Badge Gallery -->
    <div class="dpp-badge-gallery">
        <h3>🏆 Your Collection</h3>
        <div class="dpp-badges-grid">
            <?php foreach ($user_submissions as $submission): ?>
                <?php if ($submission->badge_claimed): ?>
                    <div class="dpp-badge-item">
                        <div class="dpp-cassette-badge">
                            <div class="dpp-cassette-body">
                                <div class="dpp-cassette-holes">
                                    <div class="dpp-hole left">
                                        <img src="https://instagram.com/<?php echo esc_attr(ltrim($instagram_id, '@')); ?>/profile_picture/" 
                                             alt="Profile" class="dpp-profile-pic" 
                                             onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIGZpbGw9IiNjY2MiPjxyZWN0IHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBkeT0iLjNlbSIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSI+PD88L3RleHQ+PC9zdmc+'">
                                    </div>
                                    <div class="dpp-hole right">
                                        <div class="dpp-album-cover">
                                            <span><?php echo strtoupper(substr($submission->song_title, 0, 1)); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="dpp-cassette-label">
                                    <div class="dpp-song-name"><?php echo esc_html($submission->song_title); ?></div>
                                    <div class="dpp-artist-name"><?php echo esc_html($submission->artist_name); ?></div>
                                </div>
                            </div>
                        </div>
                        <p class="dpp-badge-date">Earned: <?php echo date('M j, Y', strtotime($submission->approved_at)); ?></p>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            
            <?php if (count(array_filter($user_submissions, function($s) { return $s->badge_claimed; })) == 0): ?>
                <div class="dpp-no-badges">
                    <p>🎵 No badges earned yet. Wait for your song to play in the cafe to earn your first badge!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php else: ?>
    <!-- No submissions found -->
    <?php if (isset($instagram_id)): ?>
        <div class="dpp-no-submissions">
            <h3>😔 No Approved Submissions Found</h3>
            <p>No approved songs found for Instagram ID: @<?php echo esc_html($instagram_id); ?></p>
            <p>Make sure you've submitted a song and it has been approved by our team.</p>
            <a href="<?php echo site_url('/submit-song/'); ?>" class="dpp-submit-link">🎵 Submit a Song</a>
        </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- Instructions -->
    <div class="dpp-claim-instructions">
        <h3>📖 How to Claim Your Rewards</h3>
        <div class="dpp-instructions-list">
            <div class="dpp-instruction-item">
                <div class="dpp-step-number">1</div>
                <div class="dpp-step-content">
                    <h4>Generate Verification Code</h4>
                    <p>Click the button above to generate your unique verification code for today</p>
                </div>
            </div>
            <div class="dpp-instruction-item">
                <div class="dpp-step-number">2</div>
                <div class="dpp-step-content">
                    <h4>Visit D Project Cafe</h4>
                    <p>Come to our Shahrak Gharb location and listen for your song to play</p>
                </div>
            </div>
            <div class="dpp-instruction-item">
                <div class="dpp-step-number">3</div>
                <div class="dpp-step-content">
                    <h4>Show Your Code</h4>
                    <p>When your song starts playing, show your verification code to any staff member</p>
                </div>
            </div>
            <div class="dpp-instruction-item">
                <div class="dpp-step-number">4</div>
                <div class="dpp-step-content">
                    <h4>Claim Your Rewards</h4>
                    <p>Get your free coffee and collectible cassette badge (first-time visitors only)</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.dpp-presence-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.dpp-presence-header {
    text-align: center;
    margin-bottom: 40px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 30px;
    border-radius: 12px;
}

.dpp-presence-header h2 {
    margin: 0 0 10px 0;
    font-size: 2rem;
}

.dpp-verification-form {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.dpp-verification-form h3 {
    margin: 0 0 20px 0;
    color: #333;
}

.dpp-form-group {
    margin-bottom: 20px;
}

.dpp-form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
}

.dpp-form-group input {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    font-size: 16px;
    transition: border-color 0.3s ease;
    box-sizing: border-box;
}

.dpp-form-group input:focus {
    border-color: #667eea;
    outline: none;
}

.dpp-check-btn {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
}

.dpp-check-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
}

.dpp-user-submissions {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.dpp-user-submissions h3 {
    margin: 0 0 25px 0;
    color: #333;
    font-size: 1.3rem;
}

.dpp-submissions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 25px;
}

.dpp-submission-card {
    border: 1px solid #e1e5e9;
    border-radius: 12px;
    padding: 25px;
    transition: all 0.3s ease;
    background: #fafbfc;
}

.dpp-submission-card.has-plays {
    border-color: #1DB954;
    background: #f8fffa;
}

.dpp-submission-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

.dpp-song-info h4 {
    margin: 0 0 8px 0;
    color: #333;
    font-size: 1.1rem;
}

.dpp-artist {
    margin: 0 0 15px 0;
    color: #666;
    font-weight: 500;
}

.dpp-submission-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 15px;
    padding: 15px;
    background: white;
    border-radius: 8px;
}

.dpp-stat {
    text-align: center;
}

.dpp-stat-icon {
    display: block;
    font-size: 1.2rem;
    margin-bottom: 5px;
}

.dpp-stat-value {
    display: block;
    font-size: 1.1rem;
    font-weight: bold;
    color: #333;
    margin-bottom: 2px;
}

.dpp-stat-label {
    font-size: 0.8rem;
    color: #666;
}

.dpp-last-played {
    font-size: 0.85rem;
    color: #888;
    font-style: italic;
    margin: 10px 0;
}

.dpp-verification-section {
    margin: 20px 0;
}

.dpp-generate-code-btn {
    width: 100%;
    background: #1DB954;
    color: white;
    border: none;
    padding: 12px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.3s ease;
}

.dpp-generate-code-btn:hover {
    background: #1ed760;
}

.dpp-verification-code {
    background: linear-gradient(135deg, #1DB954 0%, #1ed760 100%);
    color: white;
    padding: 20px;
    border-radius: 8px;
    text-align: center;
}

.dpp-code-display .dpp-code {
    display: block;
    font-size: 2rem;
    font-weight: bold;
    font-family: 'Courier New', monospace;
    letter-spacing: 3px;
    margin-bottom: 10px;
    padding: 10px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 6px;
}

.dpp-code-instruction {
    margin: 0;
    font-size: 0.9rem;
    opacity: 0.9;
}

.dpp-claim-status {
    margin-top: 15px;
}

.dpp-status-pending {
    color: #ffd700;
    font-weight: 500;
}

.dpp-status-claimed {
    color: #90EE90;
    font-weight: 500;
}

.dpp-song-preview {
    margin-top: 15px;
}

.dpp-preview-btn {
    background: #667eea;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 14px;
    cursor: pointer;
    transition: background 0.3s ease;
}

.dpp-preview-btn:hover {
    background: #5a6fd8;
}

.dpp-spotify-player {
    margin-top: 15px;
}

.dpp-badge-gallery {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.dpp-badge-gallery h3 {
    margin: 0 0 25px 0;
    color: #333;
    text-align: center;
}

.dpp-badges-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 20px;
}

.dpp-badge-item {
    text-align: center;
}

.dpp-cassette-badge {
    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 10px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.dpp-cassette-body {
    background: #ecf0f1;
    border-radius: 6px;
    padding: 15px;
    position: relative;
}

.dpp-cassette-holes {
    display: flex;
    justify-content: space-between;
    margin-bottom: 15px;
}

.dpp-hole {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid #34495e;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.dpp-profile-pic {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

.dpp-album-cover {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    border-radius: 50%;
}

.dpp-cassette-label {
    background: white;
    padding: 8px;
    border-radius: 4px;
    border: 1px solid #bdc3c7;
}

.dpp-song-name {
    font-size: 0.8rem;
    font-weight: bold;
    color: #333;
    margin-bottom: 2px;
}

.dpp-artist-name {
    font-size: 0.7rem;
    color: #666;
}

.dpp-badge-date {
    font-size: 0.8rem;
    color: #888;
    margin: 0;
}

.dpp-no-badges {
    grid-column: 1 / -1;
    text-align: center;
    padding: 40px;
    color: #666;
    font-style: italic;
}

.dpp-no-submissions {
    background: white;
    padding: 40px;
    border-radius: 12px;
    text-align: center;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.dpp-submit-link {
    display: inline-block;
    background: #1DB954;
    color: white;
    padding: 12px 24px;
    text-decoration: none;
    border-radius: 8px;
    margin-top: 15px;
    font-weight: 500;
    transition: background 0.3s ease;
}

.dpp-submit-link:hover {
    background: #1ed760;
    color: white;
}

.dpp-claim-instructions {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
}

.dpp-claim-instructions h3 {
    margin: 0 0 25px 0;
    color: #333;
    text-align: center;
}

.dpp-instructions-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.dpp-instruction-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
}

.dpp-step-number {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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

.dpp-step-content h4 {
    margin: 0 0 5px 0;
    color: #333;
    font-size: 1rem;
}

.dpp-step-content p {
    margin: 0;
    color: #666;
    font-size: 0.9rem;
    line-height: 1.4;
}

@media (max-width: 768px) {
    .dpp-presence-container {
        padding: 15px;
    }
    
    .dpp-submissions-grid {
        grid-template-columns: 1fr;
    }
    
    .dpp-badges-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .dpp-instructions-list {
        grid-template-columns: 1fr;
    }
    
    .dpp-submission-stats {
        grid-template-columns: 1fr;
        gap: 10px;
    }
}
</style>

<script>
// Handle presence check form
document.getElementById('presence-check-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const instagramId = document.getElementById('instagram_id_check').value.trim();
    if (instagramId) {
        // Clean Instagram ID
        const cleanId = instagramId.replace('@', '');
        window.location.href = window.location.pathname + '?instagram_id=' + encodeURIComponent(cleanId);
    }
});

// Generate verification code
function generateVerificationCode(submissionId, instagramId) {
    fetch(dpp_ajax.ajax_url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'verify_presence',
            instagram_id: instagramId,
            submission_id: submissionId,
            nonce: dpp_ajax.nonce
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Reload page to show the new verification code
            window.location.reload();
        } else {
            alert('Error: ' + data.data);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error generating verification code. Please try again.');
    });
}

// Load Spotify preview
function loadSpotifyPreview(spotifyUrl, submissionId) {
    const trackId = spotifyUrl.match(/track\/([a-zA-Z0-9]+)/);
    if (!trackId) return;
    
    const container = document.getElementById('preview-' + submissionId);
    if (!container) return;
    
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
</script>
