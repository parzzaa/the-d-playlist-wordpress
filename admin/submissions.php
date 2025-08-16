<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$campaigns_table = $wpdb->prefix . 'dpp_campaigns';
$submissions_table = $wpdb->prefix . 'dpp_submissions';
$playlist_table = $wpdb->prefix . 'dpp_playlist';

$active_campaign = $wpdb->get_row("SELECT * FROM $campaigns_table WHERE status = 'active' ORDER BY id DESC LIMIT 1");

if (!$active_campaign) {
    echo '<div class="notice notice-error"><p>No active campaign found.</p></div>';
    return;
}

// Handle bulk actions
if (isset($_POST['action']) && isset($_POST['submissions']) && wp_verify_nonce($_POST['_wpnonce'], 'dpp_bulk_action')) {
    $action = sanitize_text_field($_POST['action']);
    $submission_ids = array_map('intval', $_POST['submissions']);
    
    if ($action === 'approve' && !empty($submission_ids)) {
        $placeholders = implode(',', array_fill(0, count($submission_ids), '%d'));
        $wpdb->query($wpdb->prepare(
            "UPDATE $submissions_table SET status = 'approved', approved_at = NOW() WHERE id IN ($placeholders)",
            ...$submission_ids
        ));
        
        // Add approved songs to playlist
        $approved_submissions = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $submissions_table WHERE id IN ($placeholders)",
            ...$submission_ids
        ));
        
        foreach ($approved_submissions as $submission) {
            // Check if already in playlist
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $playlist_table WHERE submission_id = %d",
                $submission->id
            ));
            
            if (!$existing) {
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
        }
        
        echo '<div class="notice notice-success"><p>' . count($submission_ids) . ' submissions approved and added to playlist!</p></div>';
        
    } elseif ($action === 'reject' && !empty($submission_ids)) {
        $placeholders = implode(',', array_fill(0, count($submission_ids), '%d'));
        $wpdb->query($wpdb->prepare(
            "UPDATE $submissions_table SET status = 'rejected' WHERE id IN ($placeholders)",
            ...$submission_ids
        ));
        
        echo '<div class="notice notice-success"><p>' . count($submission_ids) . ' submissions rejected.</p></div>';
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : 'all';
$search = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';

// Build query
$where_conditions = array("campaign_id = %d");
$query_params = array($active_campaign->id);

if ($status_filter !== 'all') {
    $where_conditions[] = "status = %s";
    $query_params[] = $status_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(song_title LIKE %s OR artist_name LIKE %s OR instagram_id LIKE %s)";
    $query_params[] = '%' . $search . '%';
    $query_params[] = '%' . $search . '%';
    $query_params[] = '%' . $search . '%';
}

$where_clause = implode(' AND ', $where_conditions);

// Get submissions with pagination
$per_page = 25;
$page = isset($_GET['paged']) ? intval($_GET['paged']) : 1;
$offset = ($page - 1) * $per_page;

$submissions = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM $submissions_table WHERE $where_clause ORDER BY submitted_at DESC LIMIT %d OFFSET %d",
    ...array_merge($query_params, array($per_page, $offset))
));

$total_items = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM $submissions_table WHERE $where_clause",
    ...$query_params
));

$total_pages = ceil($total_items / $per_page);

// Get status counts
$status_counts = array();
$statuses = array('all', 'pending', 'approved', 'rejected');
foreach ($statuses as $status) {
    if ($status === 'all') {
        $status_counts[$status] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $submissions_table WHERE campaign_id = %d",
            $active_campaign->id
        ));
    } else {
        $status_counts[$status] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $submissions_table WHERE campaign_id = %d AND status = %s",
            $active_campaign->id, $status
        ));
    }
}
?>

<div class="wrap">
    <h1>Song Submissions - <?php echo esc_html($active_campaign->name); ?></h1>
    
    <!-- Status Filter Tabs -->
    <div class="dpp-status-tabs">
        <?php foreach ($statuses as $status): ?>
            <a href="<?php echo admin_url('admin.php?page=d-playlist-submissions&status=' . $status . ($search ? '&search=' . urlencode($search) : '')); ?>" 
               class="dpp-tab <?php echo $status_filter === $status ? 'active' : ''; ?>">
                <?php echo ucfirst($status); ?> 
                <span class="count">(<?php echo $status_counts[$status]; ?>)</span>
            </a>
        <?php endforeach; ?>
    </div>
    
    <!-- Search and Filters -->
    <div class="dpp-filters">
        <form method="get" class="dpp-search-form">
            <input type="hidden" name="page" value="d-playlist-submissions">
            <input type="hidden" name="status" value="<?php echo esc_attr($status_filter); ?>">
            <input type="search" name="search" value="<?php echo esc_attr($search); ?>" 
                   placeholder="Search songs, artists, or Instagram usernames...">
            <button type="submit" class="button">Search</button>
            <?php if ($search): ?>
                <a href="<?php echo admin_url('admin.php?page=d-playlist-submissions&status=' . $status_filter); ?>" 
                   class="button">Clear</a>
            <?php endif; ?>
        </form>
        
        <?php if ($status_filter === 'pending'): ?>
            <div class="dpp-bulk-actions">
                <button type="button" class="button button-primary" onclick="bulkApprove()">
                    Bulk Approve Selected
                </button>
                <button type="button" class="button" onclick="bulkReject()">
                    Bulk Reject Selected
                </button>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Submissions Table -->
    <?php if ($submissions): ?>
        <form method="post" id="submissions-form">
            <?php wp_nonce_field('dpp_bulk_action'); ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <?php if ($status_filter === 'pending'): ?>
                            <td class="check-column">
                                <input type="checkbox" id="select-all">
                            </td>
                        <?php endif; ?>
                        <th>Song Details</th>
                        <th>Submitter</th>
                        <th>Links</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Play Stats</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $submission): ?>
                        <tr>
                            <?php if ($status_filter === 'pending'): ?>
                                <th class="check-column">
                                    <input type="checkbox" name="submissions[]" value="<?php echo $submission->id; ?>">
                                </th>
                            <?php endif; ?>
                            <td>
                                <strong class="dpp-song-title"><?php echo esc_html($submission->song_title); ?></strong><br>
                                <span class="dpp-artist-name">by <?php echo esc_html($submission->artist_name); ?></span>
                                <div class="dpp-submission-meta">
                                    <span class="dpp-submission-type <?php echo $submission->submission_type; ?>">
                                        <?php echo $submission->submission_type === 'link' ? 'With Links' : 'Manual Entry'; ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="dpp-submitter">
                                    <strong>@<?php echo esc_html($submission->instagram_id); ?></strong>
                                </div>
                            </td>
                            <td>
                                <div class="dpp-links">
                                    <?php if ($submission->spotify_link): ?>
                                        <a href="<?php echo esc_url($submission->spotify_link); ?>" target="_blank" 
                                           class="button button-small dpp-spotify-btn">🎵 Spotify</a>
                                    <?php endif; ?>
                                    
                                    <?php if ($submission->apple_music_link): ?>
                                        <a href="<?php echo esc_url($submission->apple_music_link); ?>" target="_blank" 
                                           class="button button-small dpp-apple-btn">🍎 Apple Music</a>
                                    <?php endif; ?>
                                    
                                    <?php if (!$submission->spotify_link && !$submission->apple_music_link): ?>
                                        <em>No links provided</em>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="dpp-status-badge dpp-status-<?php echo $submission->status; ?>">
                                    <?php echo ucfirst($submission->status); ?>
                                </span>
                                <?php if ($submission->approved_at): ?>
                                    <div class="dpp-approved-date">
                                        Approved: <?php echo date('M j, Y', strtotime($submission->approved_at)); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo human_time_diff(strtotime($submission->submitted_at), current_time('timestamp')) . ' ago'; ?><br>
                                <small><?php echo date('M j, Y H:i', strtotime($submission->submitted_at)); ?></small>
                            </td>
                            <td>
                                <div class="dpp-play-stats">
                                    <div>🎵 Played: <strong><?php echo $submission->play_count; ?></strong> times</div>
                                    <div>☕ Coffees: <strong><?php echo $submission->free_coffee_claimed; ?></strong></div>
                                    <?php if ($submission->last_played): ?>
                                        <div>Last: <?php echo human_time_diff(strtotime($submission->last_played), current_time('timestamp')) . ' ago'; ?></div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="dpp-actions">
                                    <?php if ($submission->status === 'pending'): ?>
                                        <button type="button" class="button button-primary button-small" 
                                                onclick="quickAction(<?php echo $submission->id; ?>, 'approve')">
                                            Approve
                                        </button>
                                        <button type="button" class="button button-small" 
                                                onclick="quickAction(<?php echo $submission->id; ?>, 'reject')">
                                            Reject
                                        </button>
                                    <?php elseif ($submission->status === 'approved'): ?>
                                        <span class="dpp-approved-indicator">✅ In Playlist</span>
                                    <?php elseif ($submission->status === 'rejected'): ?>
                                        <span class="dpp-rejected-indicator">❌ Rejected</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </form>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="dpp-pagination">
                <div class="tablenav-pages">
                    <span class="displaying-num"><?php echo $total_items; ?> items</span>
                    
                    <?php if ($page > 1): ?>
                        <a class="button" href="<?php echo admin_url('admin.php?page=d-playlist-submissions&status=' . $status_filter . '&paged=' . ($page - 1) . ($search ? '&search=' . urlencode($search) : '')); ?>">&laquo; Previous</a>
                    <?php endif; ?>
                    
                    <span class="paging-input">
                        Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                    </span>
                    
                    <?php if ($page < $total_pages): ?>
                        <a class="button" href="<?php echo admin_url('admin.php?page=d-playlist-submissions&status=' . $status_filter . '&paged=' . ($page + 1) . ($search ? '&search=' . urlencode($search) : '')); ?>">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
    <?php else: ?>
        <div class="dpp-no-submissions">
            <h3>No submissions found</h3>
            <?php if ($search): ?>
                <p>No submissions match your search criteria.</p>
            <?php elseif ($status_filter !== 'all'): ?>
                <p>No submissions with status "<?php echo esc_html($status_filter); ?>".</p>
            <?php else: ?>
                <p>No submissions have been received for this campaign yet.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.dpp-status-tabs {
    margin: 20px 0;
    border-bottom: 1px solid #ccd0d4;
}

.dpp-tab {
    display: inline-block;
    padding: 10px 15px;
    margin: 0 2px -1px 0;
    background: #f1f1f1;
    border: 1px solid #ccd0d4;
    border-bottom: none;
    text-decoration: none;
    color: #0073aa;
    border-radius: 4px 4px 0 0;
}

.dpp-tab.active {
    background: white;
    border-bottom: 1px solid white;
    font-weight: 600;
}

.dpp-tab .count {
    background: #646970;
    color: white;
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 11px;
    margin-left: 5px;
}

.dpp-tab.active .count {
    background: #0073aa;
}

.dpp-filters {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 20px 0;
    flex-wrap: wrap;
    gap: 15px;
}

.dpp-search-form {
    display: flex;
    gap: 8px;
    align-items: center;
}

.dpp-search-form input[type="search"] {
    width: 300px;
    padding: 6px 12px;
}

.dpp-bulk-actions {
    display: flex;
    gap: 8px;
}

.dpp-song-title {
    font-size: 14px;
    color: #333;
}

.dpp-artist-name {
    font-size: 13px;
    color: #666;
}

.dpp-submission-meta {
    margin-top: 5px;
}

.dpp-submission-type {
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 11px;
    text-transform: uppercase;
    font-weight: 500;
}

.dpp-submission-type.link {
    background: #d4edda;
    color: #155724;
}

.dpp-submission-type.manual {
    background: #fff3cd;
    color: #856404;
}

.dpp-submitter strong {
    color: #667eea;
}

.dpp-links {
    display: flex;
    flex-direction: column;
    gap: 4px;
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

.dpp-status-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 500;
    text-transform: uppercase;
}

.dpp-status-pending {
    background: #fff3cd;
    color: #856404;
}

.dpp-status-approved {
    background: #d4edda;
    color: #155724;
}

.dpp-status-rejected {
    background: #f8d7da;
    color: #721c24;
}

.dpp-approved-date {
    font-size: 11px;
    color: #666;
    margin-top: 3px;
}

.dpp-play-stats {
    font-size: 12px;
    line-height: 1.4;
}

.dpp-play-stats > div {
    margin-bottom: 2px;
}

.dpp-actions {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.dpp-approved-indicator {
    color: #155724;
    font-size: 12px;
    font-weight: 500;
}

.dpp-rejected-indicator {
    color: #721c24;
    font-size: 12px;
    font-weight: 500;
}

.dpp-pagination {
    margin: 20px 0;
    text-align: center;
}

.dpp-no-submissions {
    text-align: center;
    padding: 40px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

@media (max-width: 768px) {
    .dpp-filters {
        flex-direction: column;
        align-items: stretch;
    }
    
    .dpp-search-form input[type="search"] {
        width: 100%;
    }
    
    .dpp-bulk-actions {
        justify-content: center;
    }
    
    .wp-list-table {
        font-size: 13px;
    }
    
    .dpp-links {
        flex-direction: row;
        flex-wrap: wrap;
    }
}
</style>

<script>
function quickAction(submissionId, action) {
    if (!confirm(`Are you sure you want to ${action} this submission?`)) {
        return;
    }
    
    const form = document.createElement('form');
    form.method = 'post';
    form.innerHTML = `
        <?php echo wp_nonce_field('dpp_bulk_action', '_wpnonce', true, false); ?>
        <input type="hidden" name="action" value="${action}">
        <input type="hidden" name="submissions[]" value="${submissionId}">
    `;
    document.body.appendChild(form);
    form.submit();
}

function bulkApprove() {
    const selected = document.querySelectorAll('input[name="submissions[]"]:checked');
    if (selected.length === 0) {
        alert('Please select at least one submission.');
        return;
    }
    
    if (confirm(`Approve ${selected.length} selected submissions?`)) {
        document.querySelector('input[name="action"]').value = 'approve';
        document.getElementById('submissions-form').submit();
    }
}

function bulkReject() {
    const selected = document.querySelectorAll('input[name="submissions[]"]:checked');
    if (selected.length === 0) {
        alert('Please select at least one submission.');
        return;
    }
    
    if (confirm(`Reject ${selected.length} selected submissions?`)) {
        document.querySelector('input[name="action"]').value = 'reject';
        document.getElementById('submissions-form').submit();
    }
}

// Add hidden action input for bulk actions
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('submissions-form');
    if (form) {
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        form.appendChild(actionInput);
    }
    
    // Select all functionality
    const selectAll = document.getElementById('select-all');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('input[name="submissions[]"]');
            checkboxes.forEach(checkbox => checkbox.checked = this.checked);
        });
    }
});
</script>
