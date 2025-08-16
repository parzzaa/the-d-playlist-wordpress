<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

// Get current campaign
$campaigns_table = $wpdb->prefix . 'dpp_campaigns';
$submissions_table = $wpdb->prefix . 'dpp_submissions';
$playlist_table = $wpdb->prefix . 'dpp_playlist';
$play_history_table = $wpdb->prefix . 'dpp_play_history';

$active_campaign = $wpdb->get_row("SELECT * FROM $campaigns_table WHERE status = 'active' ORDER BY id DESC LIMIT 1");

if (!$active_campaign) {
    echo '<div class="notice notice-error"><p>No active campaign found. Please create a campaign first.</p></div>';
    return;
}

// Get statistics
$total_submissions = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $submissions_table WHERE campaign_id = %d",
    $active_campaign->id
));

$pending_submissions = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $submissions_table WHERE campaign_id = %d AND status = 'pending'",
    $active_campaign->id
));

$approved_submissions = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $submissions_table WHERE campaign_id = %d AND status = 'approved'",
    $active_campaign->id
));

$playlist_count = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $playlist_table WHERE campaign_id = %d",
    $active_campaign->id
));

$total_plays_today = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $play_history_table WHERE DATE(played_at) = CURDATE()"
));

$coffee_given_today = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $play_history_table WHERE DATE(played_at) = CURDATE() AND coffee_given = 1"
));

// Handle quick actions
if (isset($_POST['quick_action']) && wp_verify_nonce($_POST['_wpnonce'], 'dpp_quick_action')) {
    $action = sanitize_text_field($_POST['quick_action']);
    $submission_id = intval($_POST['submission_id']);
    
    if ($action === 'approve' && $submission_id) {
        $result = $wpdb->update(
            $submissions_table,
            array('status' => 'approved', 'approved_at' => current_time('mysql')),
            array('id' => $submission_id),
            array('%s', '%s'),
            array('%d')
        );
        
        if ($result) {
            // Add to playlist
            $submission = $wpdb->get_row($wpdb->prepare("SELECT * FROM $submissions_table WHERE id = %d", $submission_id));
            if ($submission) {
                $wpdb->insert(
                    $playlist_table,
                    array(
                        'campaign_id' => $submission->campaign_id,
                        'submission_id' => $submission->id,
                        'song_title' => $submission->song_title,
                        'artist_name' => $submission->artist_name,
                        'duration_seconds' => 180, // Default 3 minutes
                        'time_slot' => 'any'
                    )
                );
            }
            echo '<div class="notice notice-success"><p>Song approved and added to playlist!</p></div>';
        }
    } elseif ($action === 'reject' && $submission_id) {
        $result = $wpdb->update(
            $submissions_table,
            array('status' => 'rejected'),
            array('id' => $submission_id),
            array('%s'),
            array('%d')
        );
        
        if ($result) {
            echo '<div class="notice notice-success"><p>Song rejected.</p></div>';
        }
    }
}
?>

<div class="wrap">
    <h1>D Project Playlist Dashboard</h1>
    
    <!-- Campaign Overview -->
    <div class="dpp-dashboard-grid">
        <div class="dpp-campaign-card">
            <h2><?php echo esc_html($active_campaign->name); ?></h2>
            <p class="description"><?php echo esc_html($active_campaign->description); ?></p>
            <div class="dpp-campaign-dates">
                <strong>Start:</strong> <?php echo date('M j, Y', strtotime($active_campaign->start_date)); ?><br>
                <strong>End:</strong> <?php echo date('M j, Y', strtotime($active_campaign->end_date)); ?>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="dpp-stats-grid">
            <div class="dpp-stat-card">
                <div class="dpp-stat-number"><?php echo $total_submissions; ?></div>
                <div class="dpp-stat-label">Total Submissions</div>
                <div class="dpp-stat-progress">
                    <div class="dpp-progress-bar">
                        <div class="dpp-progress-fill" style="width: <?php echo ($total_submissions / $active_campaign->max_submissions) * 100; ?>%"></div>
                    </div>
                    <small><?php echo $total_submissions; ?> / <?php echo $active_campaign->max_submissions; ?></small>
                </div>
            </div>
            
            <div class="dpp-stat-card pending">
                <div class="dpp-stat-number"><?php echo $pending_submissions; ?></div>
                <div class="dpp-stat-label">Pending Review</div>
                <?php if ($pending_submissions > 0): ?>
                    <a href="<?php echo admin_url('admin.php?page=d-playlist-submissions&status=pending'); ?>" class="button button-primary button-small">Review Now</a>
                <?php endif; ?>
            </div>
            
            <div class="dpp-stat-card approved">
                <div class="dpp-stat-number"><?php echo $approved_submissions; ?></div>
                <div class="dpp-stat-label">Approved Songs</div>
            </div>
            
            <div class="dpp-stat-card playlist">
                <div class="dpp-stat-number"><?php echo $playlist_count; ?></div>
                <div class="dpp-stat-label">Playlist Length</div>
                <small><?php echo round($playlist_count * 3 / 60, 1); ?> hours estimated</small>
            </div>
            
            <div class="dpp-stat-card plays">
                <div class="dpp-stat-number"><?php echo $total_plays_today; ?></div>
                <div class="dpp-stat-label">Songs Played Today</div>
            </div>
            
            <div class="dpp-stat-card coffee">
                <div class="dpp-stat-number"><?php echo $coffee_given_today; ?></div>
                <div class="dpp-stat-label">Free Coffees Given</div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="dpp-quick-actions">
        <h2>Quick Actions</h2>
        <div class="dpp-action-buttons">
            <a href="<?php echo admin_url('admin.php?page=d-playlist-submissions&status=pending'); ?>" class="button button-primary">
                Review Pending Submissions (<?php echo $pending_submissions; ?>)
            </a>
            <a href="<?php echo admin_url('admin.php?page=d-playlist-management'); ?>" class="button">
                Manage Playlist
            </a>
            <a href="<?php echo admin_url('admin.php?page=d-playlist-analytics'); ?>" class="button">
                View Analytics
            </a>
            <button type="button" class="button" onclick="exportPlaylist()">Export Playlist</button>
        </div>
    </div>
    
    <!-- Recent Submissions -->
    <div class="dpp-recent-submissions">
        <h2>Recent Submissions</h2>
        <?php
        $recent_submissions = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $submissions_table WHERE campaign_id = %d ORDER BY submitted_at DESC LIMIT 10",
            $active_campaign->id
        ));
        
        if ($recent_submissions): ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Song</th>
                        <th>Artist</th>
                        <th>Instagram</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_submissions as $submission): ?>
                        <tr>
                            <td><strong><?php echo esc_html($submission->song_title); ?></strong></td>
                            <td><?php echo esc_html($submission->artist_name); ?></td>
                            <td>@<?php echo esc_html($submission->instagram_id); ?></td>
                            <td>
                                <span class="dpp-status dpp-status-<?php echo $submission->status; ?>">
                                    <?php echo ucfirst($submission->status); ?>
                                </span>
                            </td>
                            <td><?php echo human_time_diff(strtotime($submission->submitted_at), current_time('timestamp')) . ' ago'; ?></td>
                            <td>
                                <?php if ($submission->status === 'pending'): ?>
                                    <form method="post" style="display: inline;">
                                        <?php wp_nonce_field('dpp_quick_action'); ?>
                                        <input type="hidden" name="submission_id" value="<?php echo $submission->id; ?>">
                                        <button type="submit" name="quick_action" value="approve" class="button button-small button-primary">Approve</button>
                                        <button type="submit" name="quick_action" value="reject" class="button button-small">Reject</button>
                                    </form>
                                <?php endif; ?>
                                
                                <?php if ($submission->spotify_link): ?>
                                    <a href="<?php echo esc_url($submission->spotify_link); ?>" target="_blank" class="button button-small">Spotify</a>
                                <?php endif; ?>
                                
                                <?php if ($submission->apple_music_link): ?>
                                    <a href="<?php echo esc_url($submission->apple_music_link); ?>" target="_blank" class="button button-small">Apple Music</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No submissions yet.</p>
        <?php endif; ?>
    </div>
    
    <!-- Today's Activity -->
    <div class="dpp-todays-activity">
        <h2>Today's Activity</h2>
        <?php
        $todays_plays = $wpdb->get_results(
            "SELECT ph.*, s.song_title, s.artist_name, s.instagram_id 
             FROM $play_history_table ph 
             LEFT JOIN $submissions_table s ON ph.submission_id = s.id 
             WHERE DATE(ph.played_at) = CURDATE() 
             ORDER BY ph.played_at DESC 
             LIMIT 20"
        );
        
        if ($todays_plays): ?>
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
                    <?php foreach ($todays_plays as $play): ?>
                        <tr>
                            <td><?php echo date('H:i', strtotime($play->played_at)); ?></td>
                            <td>
                                <?php if ($play->song_title): ?>
                                    <strong><?php echo esc_html($play->song_title); ?></strong><br>
                                    <small><?php echo esc_html($play->artist_name); ?></small>
                                <?php else: ?>
                                    <em>House track</em>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($play->instagram_id): ?>
                                    @<?php echo esc_html($play->instagram_id); ?>
                                <?php else: ?>
                                    -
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
                            <td><?php echo esc_html($play->staff_member ?: '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No songs played today yet.</p>
        <?php endif; ?>
    </div>
</div>

<style>
.dpp-dashboard-grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 20px;
    margin-bottom: 30px;
}

.dpp-campaign-card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.dpp-campaign-card h2 {
    margin-top: 0;
    color: #333;
}

.dpp-campaign-dates {
    margin-top: 15px;
    font-size: 14px;
    color: #666;
}

.dpp-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
}

.dpp-stat-card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    text-align: center;
    border-left: 4px solid #0073aa;
}

.dpp-stat-card.pending {
    border-left-color: #f56565;
}

.dpp-stat-card.approved {
    border-left-color: #48bb78;
}

.dpp-stat-card.playlist {
    border-left-color: #9f7aea;
}

.dpp-stat-card.plays {
    border-left-color: #ed8936;
}

.dpp-stat-card.coffee {
    border-left-color: #38b2ac;
}

.dpp-stat-number {
    font-size: 32px;
    font-weight: bold;
    color: #333;
    margin-bottom: 5px;
}

.dpp-stat-label {
    font-size: 14px;
    color: #666;
    margin-bottom: 10px;
}

.dpp-stat-progress {
    margin-top: 10px;
}

.dpp-progress-bar {
    width: 100%;
    height: 6px;
    background: #e2e8f0;
    border-radius: 3px;
    overflow: hidden;
    margin-bottom: 5px;
}

.dpp-progress-fill {
    height: 100%;
    background: #0073aa;
    border-radius: 3px;
    transition: width 0.3s ease;
}

.dpp-quick-actions {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.dpp-action-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.dpp-recent-submissions,
.dpp-todays-activity {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.dpp-status {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
    text-transform: uppercase;
}

.dpp-status-pending {
    background: #fed7d7;
    color: #c53030;
}

.dpp-status-approved {
    background: #c6f6d5;
    color: #2f855a;
}

.dpp-status-rejected {
    background: #fed7d7;
    color: #c53030;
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
    .dpp-dashboard-grid {
        grid-template-columns: 1fr;
    }
    
    .dpp-stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    }
    
    .dpp-action-buttons {
        flex-direction: column;
    }
}
</style>

<script>
function exportPlaylist() {
    if (confirm('Export current playlist to CSV?')) {
        window.location.href = '<?php echo admin_url('admin-ajax.php?action=export_playlist&campaign_id=' . $active_campaign->id . '&_wpnonce=' . wp_create_nonce('export_playlist')); ?>';
    }
}
</script>
