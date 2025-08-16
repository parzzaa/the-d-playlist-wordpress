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

// Get date range for filtering
$date_from = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : date('Y-m-d');

// Campaign Overview Stats
$total_submissions = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $submissions_table WHERE campaign_id = %d",
    $active_campaign->id
));

$approved_submissions = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $submissions_table WHERE campaign_id = %d AND status = 'approved'",
    $active_campaign->id
));

$total_plays = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $play_history_table ph 
     JOIN $playlist_table p ON ph.playlist_id = p.id 
     WHERE p.campaign_id = %d AND ph.played_at BETWEEN %s AND %s",
    $active_campaign->id, $date_from . ' 00:00:00', $date_to . ' 23:59:59'
));

$total_coffee_given = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $play_history_table ph 
     JOIN $playlist_table p ON ph.playlist_id = p.id 
     WHERE p.campaign_id = %d AND ph.coffee_given = 1 AND ph.played_at BETWEEN %s AND %s",
    $active_campaign->id, $date_from . ' 00:00:00', $date_to . ' 23:59:59'
));

$unique_participants = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(DISTINCT instagram_id) FROM $submissions_table WHERE campaign_id = %d",
    $active_campaign->id
));

// Daily play statistics
$daily_stats = $wpdb->get_results($wpdb->prepare(
    "SELECT DATE(ph.played_at) as play_date, 
            COUNT(*) as total_plays,
            SUM(CASE WHEN ph.customer_present = 1 THEN 1 ELSE 0 END) as customer_present_count,
            SUM(CASE WHEN ph.coffee_given = 1 THEN 1 ELSE 0 END) as coffee_given_count
     FROM $play_history_table ph 
     JOIN $playlist_table p ON ph.playlist_id = p.id 
     WHERE p.campaign_id = %d AND ph.played_at BETWEEN %s AND %s
     GROUP BY DATE(ph.played_at) 
     ORDER BY play_date DESC",
    $active_campaign->id, $date_from . ' 00:00:00', $date_to . ' 23:59:59'
));

// Top performing songs
$top_songs = $wpdb->get_results($wpdb->prepare(
    "SELECT s.song_title, s.artist_name, s.instagram_id, s.play_count, s.free_coffee_claimed,
            COUNT(ph.id) as plays_in_period,
            SUM(CASE WHEN ph.coffee_given = 1 THEN 1 ELSE 0 END) as coffees_in_period
     FROM $submissions_table s
     LEFT JOIN $play_history_table ph ON s.id = ph.submission_id AND ph.played_at BETWEEN %s AND %s
     WHERE s.campaign_id = %d AND s.status = 'approved'
     GROUP BY s.id
     ORDER BY s.play_count DESC, s.free_coffee_claimed DESC
     LIMIT 10",
    $date_from . ' 00:00:00', $date_to . ' 23:59:59', $active_campaign->id
));

// Hourly distribution
$hourly_stats = $wpdb->get_results($wpdb->prepare(
    "SELECT HOUR(ph.played_at) as hour,
            COUNT(*) as play_count,
            AVG(CASE WHEN ph.customer_present = 1 THEN 1.0 ELSE 0.0 END) as presence_rate
     FROM $play_history_table ph 
     JOIN $playlist_table p ON ph.playlist_id = p.id 
     WHERE p.campaign_id = %d AND ph.played_at BETWEEN %s AND %s
     GROUP BY HOUR(ph.played_at)
     ORDER BY hour",
    $active_campaign->id, $date_from . ' 00:00:00', $date_to . ' 23:59:59'
));

// Shift performance
$shift_stats = $wpdb->get_results($wpdb->prepare(
    "SELECT ph.shift,
            COUNT(*) as total_plays,
            AVG(CASE WHEN ph.customer_present = 1 THEN 1.0 ELSE 0.0 END) as presence_rate,
            SUM(CASE WHEN ph.coffee_given = 1 THEN 1 ELSE 0 END) as coffees_given
     FROM $play_history_table ph 
     JOIN $playlist_table p ON ph.playlist_id = p.id 
     WHERE p.campaign_id = %d AND ph.played_at BETWEEN %s AND %s
     GROUP BY ph.shift
     ORDER BY total_plays DESC",
    $active_campaign->id, $date_from . ' 00:00:00', $date_to . ' 23:59:59'
));

// Staff performance
$staff_stats = $wpdb->get_results($wpdb->prepare(
    "SELECT ph.staff_member,
            COUNT(*) as songs_logged,
            SUM(CASE WHEN ph.customer_present = 1 THEN 1 ELSE 0 END) as customers_present,
            SUM(CASE WHEN ph.coffee_given = 1 THEN 1 ELSE 0 END) as coffees_given,
            AVG(CASE WHEN ph.customer_present = 1 THEN 1.0 ELSE 0.0 END) as presence_rate
     FROM $play_history_table ph 
     JOIN $playlist_table p ON ph.playlist_id = p.id 
     WHERE p.campaign_id = %d AND ph.played_at BETWEEN %s AND %s AND ph.staff_member IS NOT NULL
     GROUP BY ph.staff_member
     ORDER BY songs_logged DESC",
    $active_campaign->id, $date_from . ' 00:00:00', $date_to . ' 23:59:59'
));

// Customer engagement stats
$engagement_stats = $wpdb->get_results($wpdb->prepare(
    "SELECT s.instagram_id, s.song_title, s.artist_name, s.play_count, s.free_coffee_claimed,
            CASE WHEN s.free_coffee_claimed > 0 THEN 'Winner' ELSE 'Participant' END as status,
            s.submitted_at,
            s.last_played
     FROM $submissions_table s
     WHERE s.campaign_id = %d AND s.status = 'approved'
     ORDER BY s.free_coffee_claimed DESC, s.play_count DESC",
    $active_campaign->id
));
?>

<div class="wrap">
    <h1>Campaign Analytics - <?php echo esc_html($active_campaign->name); ?></h1>
    
    <!-- Date Range Filter -->
    <div class="dpp-analytics-filters">
        <form method="get" class="dpp-date-filter">
            <input type="hidden" name="page" value="d-playlist-analytics">
            <label>From: <input type="date" name="date_from" value="<?php echo esc_attr($date_from); ?>"></label>
            <label>To: <input type="date" name="date_to" value="<?php echo esc_attr($date_to); ?>"></label>
            <button type="submit" class="button">Update Range</button>
            <a href="<?php echo admin_url('admin.php?page=d-playlist-analytics'); ?>" class="button">Reset</a>
        </form>
    </div>
    
    <!-- Overview Cards -->
    <div class="dpp-analytics-grid">
        <div class="dpp-analytics-card">
            <div class="dpp-card-header">📊 Campaign Overview</div>
            <div class="dpp-stats-grid">
                <div class="dpp-stat">
                    <div class="dpp-stat-number"><?php echo $total_submissions; ?></div>
                    <div class="dpp-stat-label">Total Submissions</div>
                </div>
                <div class="dpp-stat">
                    <div class="dpp-stat-number"><?php echo $approved_submissions; ?></div>
                    <div class="dpp-stat-label">Approved Songs</div>
                </div>
                <div class="dpp-stat">
                    <div class="dpp-stat-number"><?php echo $unique_participants; ?></div>
                    <div class="dpp-stat-label">Unique Participants</div>
                </div>
                <div class="dpp-stat">
                    <div class="dpp-stat-number"><?php echo round(($approved_submissions / $total_submissions) * 100, 1); ?>%</div>
                    <div class="dpp-stat-label">Approval Rate</div>
                </div>
            </div>
        </div>
        
        <div class="dpp-analytics-card">
            <div class="dpp-card-header">🎵 Playback Stats (<?php echo $date_from; ?> to <?php echo $date_to; ?>)</div>
            <div class="dpp-stats-grid">
                <div class="dpp-stat">
                    <div class="dpp-stat-number"><?php echo $total_plays; ?></div>
                    <div class="dpp-stat-label">Total Plays</div>
                </div>
                <div class="dpp-stat">
                    <div class="dpp-stat-number"><?php echo $total_coffee_given; ?></div>
                    <div class="dpp-stat-label">Free Coffees Given</div>
                </div>
                <div class="dpp-stat">
                    <div class="dpp-stat-number"><?php echo $total_plays > 0 ? round(($total_coffee_given / $total_plays) * 100, 1) : 0; ?>%</div>
                    <div class="dpp-stat-label">Customer Present Rate</div>
                </div>
                <div class="dpp-stat">
                    <div class="dpp-stat-number">$<?php echo $total_coffee_given * 3; // Assuming $3 per coffee ?></div>
                    <div class="dpp-stat-label">Est. Coffee Cost</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Daily Performance Chart -->
    <div class="dpp-analytics-card">
        <div class="dpp-card-header">📈 Daily Performance</div>
        <div class="dpp-chart-container">
            <?php if ($daily_stats): ?>
                <table class="wp-list-table widefat striped">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Total Plays</th>
                            <th>Customer Present</th>
                            <th>Coffees Given</th>
                            <th>Presence Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daily_stats as $day): ?>
                            <tr>
                                <td><?php echo date('M j, Y', strtotime($day->play_date)); ?></td>
                                <td><strong><?php echo $day->total_plays; ?></strong></td>
                                <td><?php echo $day->customer_present_count; ?></td>
                                <td><?php echo $day->coffee_given_count; ?></td>
                                <td><?php echo round(($day->customer_present_count / $day->total_plays) * 100, 1); ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No play data for the selected date range.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Top Performing Songs -->
    <div class="dpp-analytics-card">
        <div class="dpp-card-header">🏆 Top Performing Songs</div>
        <?php if ($top_songs): ?>
            <table class="wp-list-table widefat striped">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Song</th>
                        <th>Submitter</th>
                        <th>Total Plays</th>
                        <th>Total Coffees</th>
                        <th>Success Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_songs as $index => $song): ?>
                        <tr>
                            <td><strong>#<?php echo $index + 1; ?></strong></td>
                            <td>
                                <strong><?php echo esc_html($song->song_title); ?></strong><br>
                                <small><?php echo esc_html($song->artist_name); ?></small>
                            </td>
                            <td>@<?php echo esc_html($song->instagram_id); ?></td>
                            <td><?php echo $song->play_count; ?></td>
                            <td><?php echo $song->free_coffee_claimed; ?></td>
                            <td>
                                <?php 
                                $success_rate = $song->play_count > 0 ? round(($song->free_coffee_claimed / $song->play_count) * 100, 1) : 0;
                                echo $success_rate . '%';
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No approved songs yet.</p>
        <?php endif; ?>
    </div>
    
    <!-- Time-based Analysis -->
    <div class="dpp-analytics-grid-2">
        <div class="dpp-analytics-card">
            <div class="dpp-card-header">⏰ Hourly Distribution</div>
            <?php if ($hourly_stats): ?>
                <div class="dpp-hourly-chart">
                    <?php foreach ($hourly_stats as $hour_stat): ?>
                        <div class="dpp-hour-bar">
                            <div class="dpp-hour-label"><?php echo sprintf('%02d:00', $hour_stat->hour); ?></div>
                            <div class="dpp-bar-container">
                                <div class="dpp-bar" style="width: <?php echo min(100, ($hour_stat->play_count / max(1, max(array_column($hourly_stats, 'play_count')))) * 100); ?>%">
                                    <span class="dpp-bar-value"><?php echo $hour_stat->play_count; ?></span>
                                </div>
                            </div>
                            <div class="dpp-hour-rate"><?php echo round($hour_stat->presence_rate * 100, 1); ?>%</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>No hourly data available.</p>
            <?php endif; ?>
        </div>
        
        <div class="dpp-analytics-card">
            <div class="dpp-card-header">👥 Shift Performance</div>
            <?php if ($shift_stats): ?>
                <table class="wp-list-table widefat striped">
                    <thead>
                        <tr>
                            <th>Shift</th>
                            <th>Plays</th>
                            <th>Coffees</th>
                            <th>Presence Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shift_stats as $shift): ?>
                            <tr>
                                <td><strong><?php echo ucfirst($shift->shift); ?></strong></td>
                                <td><?php echo $shift->total_plays; ?></td>
                                <td><?php echo $shift->coffees_given; ?></td>
                                <td><?php echo round($shift->presence_rate * 100, 1); ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No shift data available.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Staff Performance -->
    <div class="dpp-analytics-card">
        <div class="dpp-card-header">👨‍💼 Staff Performance</div>
        <?php if ($staff_stats): ?>
            <table class="wp-list-table widefat striped">
                <thead>
                    <tr>
                        <th>Staff Member</th>
                        <th>Songs Logged</th>
                        <th>Customers Present</th>
                        <th>Coffees Given</th>
                        <th>Accuracy Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staff_stats as $staff): ?>
                        <tr>
                            <td><strong><?php echo esc_html($staff->staff_member); ?></strong></td>
                            <td><?php echo $staff->songs_logged; ?></td>
                            <td><?php echo $staff->customers_present; ?></td>
                            <td><?php echo $staff->coffees_given; ?></td>
                            <td><?php echo round($staff->presence_rate * 100, 1); ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No staff performance data available.</p>
        <?php endif; ?>
    </div>
    
    <!-- Export Options -->
    <div class="dpp-export-section">
        <h3>📊 Export Data</h3>
        <div class="dpp-export-buttons">
            <a href="<?php echo admin_url('admin-ajax.php?action=export_submissions&campaign_id=' . $active_campaign->id . '&_wpnonce=' . wp_create_nonce('export_submissions')); ?>" 
               class="button">Export Submissions CSV</a>
            <a href="<?php echo admin_url('admin-ajax.php?action=export_play_history&campaign_id=' . $active_campaign->id . '&date_from=' . $date_from . '&date_to=' . $date_to . '&_wpnonce=' . wp_create_nonce('export_play_history')); ?>" 
               class="button">Export Play History CSV</a>
            <a href="<?php echo admin_url('admin-ajax.php?action=export_analytics&campaign_id=' . $active_campaign->id . '&date_from=' . $date_from . '&date_to=' . $date_to . '&_wpnonce=' . wp_create_nonce('export_analytics')); ?>" 
               class="button button-primary">Export Analytics Report</a>
        </div>
    </div>
</div>

<style>
.dpp-analytics-filters {
    background: white;
    padding: 15px;
    margin: 20px 0;
    border-radius: 6px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.dpp-date-filter {
    display: flex;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
}

.dpp-date-filter label {
    display: flex;
    align-items: center;
    gap: 5px;
    font-weight: 500;
}

.dpp-date-filter input[type="date"] {
    padding: 6px 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.dpp-analytics-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.dpp-analytics-grid-2 {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.dpp-analytics-card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.dpp-card-header {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.dpp-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 15px;
}

.dpp-stat {
    text-align: center;
    padding: 15px 10px;
    background: #f8f9fa;
    border-radius: 6px;
}

.dpp-stat-number {
    font-size: 24px;
    font-weight: bold;
    color: #0073aa;
    margin-bottom: 5px;
}

.dpp-stat-label {
    font-size: 12px;
    color: #666;
    text-transform: uppercase;
    font-weight: 500;
}

.dpp-hourly-chart {
    max-height: 400px;
    overflow-y: auto;
}

.dpp-hour-bar {
    display: grid;
    grid-template-columns: 60px 1fr 60px;
    gap: 10px;
    align-items: center;
    padding: 5px 0;
    border-bottom: 1px solid #f0f0f0;
}

.dpp-hour-label {
    font-size: 12px;
    font-weight: 500;
}

.dpp-bar-container {
    position: relative;
    height: 20px;
    background: #f0f0f0;
    border-radius: 10px;
    overflow: hidden;
}

.dpp-bar {
    height: 100%;
    background: linear-gradient(45deg, #667eea, #764ba2);
    border-radius: 10px;
    position: relative;
    min-width: 20px;
}

.dpp-bar-value {
    position: absolute;
    right: 5px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 10px;
    color: white;
    font-weight: 500;
}

.dpp-hour-rate {
    font-size: 11px;
    color: #666;
    text-align: right;
}

.dpp-export-section {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.dpp-export-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.dpp-chart-container {
    max-height: 400px;
    overflow-y: auto;
}

@media (max-width: 1200px) {
    .dpp-analytics-grid,
    .dpp-analytics-grid-2 {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .dpp-date-filter {
        flex-direction: column;
        align-items: stretch;
    }
    
    .dpp-stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
    }
    
    .dpp-export-buttons {
        flex-direction: column;
    }
}
</style>
