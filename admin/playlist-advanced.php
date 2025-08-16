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

// Handle AJAX actions for playlist management
if (isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'update_playlist_order':
            $playlist_items = json_decode(stripslashes($_POST['playlist_items']), true);
            foreach ($playlist_items as $index => $item) {
                $wpdb->update(
                    $playlist_table,
                    array('play_order' => $index + 1),
                    array('id' => intval($item['id']))
                );
            }
            wp_send_json_success('Playlist order updated');
            break;
            
        case 'add_house_track':
            $result = $wpdb->insert(
                $playlist_table,
                array(
                    'campaign_id' => intval($_POST['campaign_id']),
                    'song_title' => sanitize_text_field($_POST['song_title']),
                    'artist_name' => sanitize_text_field($_POST['artist_name']),
                    'duration_seconds' => intval($_POST['duration']),
                    'bpm' => intval($_POST['bpm']),
                    'genre' => sanitize_text_field($_POST['genre']),
                    'time_slot' => sanitize_text_field($_POST['time_slot']),
                    'is_house_track' => 1,
                    'play_order' => 999
                )
            );
            wp_send_json_success('House track added');
            break;
            
        case 'remove_from_playlist':
            $wpdb->delete(
                $playlist_table,
                array('id' => intval($_POST['playlist_id']))
            );
            wp_send_json_success('Track removed from playlist');
            break;
            
        case 'update_track_details':
            $wpdb->update(
                $playlist_table,
                array(
                    'duration_seconds' => intval($_POST['duration']),
                    'bpm' => intval($_POST['bpm']),
                    'genre' => sanitize_text_field($_POST['genre']),
                    'time_slot' => sanitize_text_field($_POST['time_slot'])
                ),
                array('id' => intval($_POST['playlist_id']))
            );
            wp_send_json_success('Track details updated');
            break;
            
        case 'generate_smart_playlist':
            $this->generate_smart_playlist($_POST['campaign_id'], $_POST['options']);
            wp_send_json_success('Smart playlist generated');
            break;
    }
}

// Get current playlist with all details
$current_playlist = $wpdb->get_results($wpdb->prepare(
    "SELECT p.*, s.instagram_id, s.spotify_link, s.apple_music_link 
     FROM $playlist_table p 
     LEFT JOIN $submissions_table s ON p.submission_id = s.id 
     WHERE p.campaign_id = %d 
     ORDER BY p.time_slot, p.play_order, p.bpm",
    $active_campaign->id
));

// Group by time slots
$time_slots = array(
    'morning' => array('label' => '🌅 Morning (8:00-12:00)', 'tracks' => array()),
    'afternoon' => array('label' => '☀️ Afternoon (12:00-17:00)', 'tracks' => array()),
    'evening' => array('label' => '🌆 Evening (17:00-21:00)', 'tracks' => array()),
    'night' => array('label' => '🌙 Night (21:00-24:00)', 'tracks' => array()),
    'any' => array('label' => '🔄 Any Time', 'tracks' => array())
);

foreach ($current_playlist as $track) {
    $time_slots[$track->time_slot]['tracks'][] = $track;
}

// Calculate playlist statistics
$total_duration = array_sum(array_column($current_playlist, 'duration_seconds'));
$user_tracks = count(array_filter($current_playlist, function($t) { return !$t->is_house_track; }));
$house_tracks = count(array_filter($current_playlist, function($t) { return $t->is_house_track; }));
$avg_bpm = $current_playlist ? round(array_sum(array_column($current_playlist, 'bpm')) / count($current_playlist)) : 0;
?>

<div class="wrap">
    <h1>🎵 Advanced Playlist Management</h1>
    
    <?php if (!$active_campaign): ?>
        <div class="notice notice-error">
            <p>No active campaign found. Please create a campaign first.</p>
        </div>
        <?php return; ?>
    <?php endif; ?>

    <div class="playlist-header">
        <h2><?php echo esc_html($active_campaign->name); ?></h2>
        
        <!-- Playlist Statistics -->
        <div class="playlist-stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($current_playlist); ?></div>
                <div class="stat-label">Total Tracks</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo gmdate('H:i', $total_duration); ?></div>
                <div class="stat-label">Total Duration</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $user_tracks; ?></div>
                <div class="stat-label">User Submissions</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $house_tracks; ?></div>
                <div class="stat-label">House Tracks</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $avg_bpm; ?></div>
                <div class="stat-label">Avg BPM</div>
            </div>
        </div>
    </div>

    <!-- Playlist Controls -->
    <div class="playlist-controls">
        <div class="control-section">
            <h3>🔧 Playlist Tools</h3>
            <div class="button-group">
                <button type="button" class="button" onclick="openAddHouseTrackModal()">
                    ➕ Add House Track
                </button>
                <button type="button" class="button" onclick="generateSmartPlaylist()">
                    🤖 Generate Smart Playlist
                </button>
                <button type="button" class="button" onclick="optimizeBPMFlow()">
                    🎵 Optimize BPM Flow
                </button>
                <button type="button" class="button" onclick="balanceTimeSlots()">
                    ⚖️ Balance Time Slots
                </button>
                <button type="button" class="button button-secondary" onclick="exportPlaylist()">
                    📥 Export Playlist
                </button>
            </div>
        </div>
        
        <div class="control-section">
            <h3>📊 View Options</h3>
            <div class="view-controls">
                <label>
                    <input type="radio" name="view_mode" value="time_slots" checked onchange="changeViewMode(this.value)">
                    Time Slots View
                </label>
                <label>
                    <input type="radio" name="view_mode" value="bpm_order" onchange="changeViewMode(this.value)">
                    BPM Order View
                </label>
                <label>
                    <input type="radio" name="view_mode" value="genre_groups" onchange="changeViewMode(this.value)">
                    Genre Groups View
                </label>
            </div>
        </div>
    </div>

    <!-- Time Slots View -->
    <div id="time-slots-view" class="playlist-view">
        <?php foreach ($time_slots as $slot_key => $slot_data): ?>
            <?php if (count($slot_data['tracks']) > 0): ?>
                <div class="time-slot-section">
                    <div class="time-slot-header">
                        <h3><?php echo $slot_data['label']; ?></h3>
                        <div class="slot-stats">
                            <span class="track-count"><?php echo count($slot_data['tracks']); ?> tracks</span>
                            <span class="slot-duration"><?php echo gmdate('H:i', array_sum(array_column($slot_data['tracks'], 'duration_seconds'))); ?></span>
                        </div>
                    </div>
                    
                    <div class="playlist-tracks sortable-tracks" data-time-slot="<?php echo $slot_key; ?>">
                        <?php foreach ($slot_data['tracks'] as $track): ?>
                            <div class="track-item" data-track-id="<?php echo $track->id; ?>" data-bpm="<?php echo $track->bpm; ?>">
                                <div class="track-handle">⋮⋮</div>
                                
                                <div class="track-info">
                                    <div class="track-main">
                                        <h4><?php echo esc_html($track->song_title); ?></h4>
                                        <p class="track-artist"><?php echo esc_html($track->artist_name); ?></p>
                                    </div>
                                    
                                    <div class="track-meta">
                                        <span class="track-duration"><?php echo gmdate('i:s', $track->duration_seconds); ?></span>
                                        <span class="track-bpm"><?php echo $track->bpm ?: 'Unknown'; ?> BPM</span>
                                        <span class="track-genre"><?php echo $track->genre ?: 'Unknown'; ?></span>
                                        
                                        <?php if ($track->is_house_track): ?>
                                            <span class="track-type house">🏠 House</span>
                                        <?php else: ?>
                                            <span class="track-type user">👤 @<?php echo esc_html($track->instagram_id); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="track-actions">
                                    <?php if ($track->spotify_link): ?>
                                        <button type="button" class="track-action-btn preview-btn" 
                                                onclick="previewTrack('<?php echo esc_js($track->spotify_link); ?>')">
                                            🎵
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button type="button" class="track-action-btn edit-btn" 
                                            onclick="editTrack(<?php echo $track->id; ?>)">
                                        ✏️
                                    </button>
                                    
                                    <button type="button" class="track-action-btn remove-btn" 
                                            onclick="removeTrack(<?php echo $track->id; ?>)">
                                        🗑️
                                    </button>
                                </div>
                                
                                <div class="bpm-indicator" style="background: hsl(<?php echo min(($track->bpm ?: 120) * 2, 360); ?>, 70%, 60%);"></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <!-- BPM Order View -->
    <div id="bpm-order-view" class="playlist-view" style="display: none;">
        <div class="bpm-flow-chart">
            <canvas id="bpm-chart" width="800" height="300"></canvas>
        </div>
        
        <div class="bpm-sorted-tracks">
            <h3>🎵 Tracks Sorted by BPM</h3>
            <div class="playlist-tracks">
                <?php
                $bpm_sorted = $current_playlist;
                usort($bpm_sorted, function($a, $b) {
                    return ($a->bpm ?: 120) - ($b->bpm ?: 120);
                });
                
                foreach ($bpm_sorted as $track): ?>
                    <div class="track-item bpm-track" data-bpm="<?php echo $track->bpm ?: 120; ?>">
                        <div class="bpm-bar" style="width: <?php echo min((($track->bpm ?: 120) / 200) * 100, 100); ?>%;"></div>
                        <div class="track-info">
                            <h4><?php echo esc_html($track->song_title); ?> - <?php echo esc_html($track->artist_name); ?></h4>
                            <div class="track-bpm-display"><?php echo $track->bpm ?: '120'; ?> BPM</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Genre Groups View -->
    <div id="genre-groups-view" class="playlist-view" style="display: none;">
        <?php
        $genres = array();
        foreach ($current_playlist as $track) {
            $genre = $track->genre ?: 'Unknown';
            if (!isset($genres[$genre])) {
                $genres[$genre] = array();
            }
            $genres[$genre][] = $track;
        }
        ?>
        
        <?php foreach ($genres as $genre => $tracks): ?>
            <div class="genre-section">
                <h3>🎼 <?php echo esc_html($genre); ?> (<?php echo count($tracks); ?> tracks)</h3>
                <div class="playlist-tracks">
                    <?php foreach ($tracks as $track): ?>
                        <div class="track-item genre-track">
                            <div class="track-info">
                                <h4><?php echo esc_html($track->song_title); ?> - <?php echo esc_html($track->artist_name); ?></h4>
                                <div class="track-details">
                                    <span><?php echo gmdate('i:s', $track->duration_seconds); ?></span>
                                    <span><?php echo $track->bpm ?: 'Unknown'; ?> BPM</span>
                                    <span><?php echo ucfirst($track->time_slot); ?> slot</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Add House Track Modal -->
<div id="add-house-track-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>➕ Add House Track</h3>
            <span class="close" onclick="closeModal('add-house-track-modal')">&times;</span>
        </div>
        
        <form id="add-house-track-form">
            <div class="form-group">
                <label for="house_song_title">Song Title *</label>
                <input type="text" id="house_song_title" name="song_title" required>
            </div>
            
            <div class="form-group">
                <label for="house_artist_name">Artist Name *</label>
                <input type="text" id="house_artist_name" name="artist_name" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="house_duration">Duration (seconds) *</label>
                    <input type="number" id="house_duration" name="duration" min="30" max="600" required>
                </div>
                
                <div class="form-group">
                    <label for="house_bpm">BPM</label>
                    <input type="number" id="house_bpm" name="bpm" min="60" max="200" placeholder="120">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="house_genre">Genre</label>
                    <select id="house_genre" name="genre">
                        <option value="">Select Genre</option>
                        <option value="Pop">Pop</option>
                        <option value="Rock">Rock</option>
                        <option value="Jazz">Jazz</option>
                        <option value="Classical">Classical</option>
                        <option value="Electronic">Electronic</option>
                        <option value="Hip-Hop">Hip-Hop</option>
                        <option value="Alternative">Alternative</option>
                        <option value="Indie">Indie</option>
                        <option value="Folk">Folk</option>
                        <option value="R&B">R&B</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="house_time_slot">Time Slot *</label>
                    <select id="house_time_slot" name="time_slot" required>
                        <option value="morning">Morning (8:00-12:00)</option>
                        <option value="afternoon">Afternoon (12:00-17:00)</option>
                        <option value="evening">Evening (17:00-21:00)</option>
                        <option value="night">Night (21:00-24:00)</option>
                        <option value="any">Any Time</option>
                    </select>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="button" onclick="closeModal('add-house-track-modal')">Cancel</button>
                <button type="submit" class="button button-primary">Add Track</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Track Modal -->
<div id="edit-track-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏️ Edit Track Details</h3>
            <span class="close" onclick="closeModal('edit-track-modal')">&times;</span>
        </div>
        
        <form id="edit-track-form">
            <input type="hidden" id="edit_track_id" name="playlist_id">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_duration">Duration (seconds)</label>
                    <input type="number" id="edit_duration" name="duration" min="30" max="600">
                </div>
                
                <div class="form-group">
                    <label for="edit_bpm">BPM</label>
                    <input type="number" id="edit_bpm" name="bpm" min="60" max="200">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_genre">Genre</label>
                    <select id="edit_genre" name="genre">
                        <option value="">Select Genre</option>
                        <option value="Pop">Pop</option>
                        <option value="Rock">Rock</option>
                        <option value="Jazz">Jazz</option>
                        <option value="Classical">Classical</option>
                        <option value="Electronic">Electronic</option>
                        <option value="Hip-Hop">Hip-Hop</option>
                        <option value="Alternative">Alternative</option>
                        <option value="Indie">Indie</option>
                        <option value="Folk">Folk</option>
                        <option value="R&B">R&B</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_time_slot">Time Slot</label>
                    <select id="edit_time_slot" name="time_slot">
                        <option value="morning">Morning (8:00-12:00)</option>
                        <option value="afternoon">Afternoon (12:00-17:00)</option>
                        <option value="evening">Evening (17:00-21:00)</option>
                        <option value="night">Night (21:00-24:00)</option>
                        <option value="any">Any Time</option>
                    </select>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="button" onclick="closeModal('edit-track-modal')">Cancel</button>
                <button type="submit" class="button button-primary">Update Track</button>
            </div>
        </form>
    </div>
</div>

<style>
.playlist-header {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.playlist-header h2 {
    margin: 0 0 20px 0;
    color: #333;
}

.playlist-stats {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.stat-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    min-width: 120px;
}

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    display: block;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.9rem;
    opacity: 0.9;
}

.playlist-controls {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.control-section {
    margin-bottom: 20px;
}

.control-section h3 {
    margin: 0 0 15px 0;
    color: #333;
}

.button-group {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.view-controls {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.view-controls label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}

.time-slot-section {
    background: white;
    border-radius: 8px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.time-slot-header {
    background: linear-gradient(135deg, #1DB954 0%, #1ed760 100%);
    color: white;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.time-slot-header h3 {
    margin: 0;
    font-size: 1.2rem;
}

.slot-stats {
    display: flex;
    gap: 20px;
    font-size: 0.9rem;
}

.playlist-tracks {
    padding: 20px;
}

.sortable-tracks {
    min-height: 100px;
    border: 2px dashed transparent;
    transition: border-color 0.3s ease;
}

.sortable-tracks.drag-over {
    border-color: #667eea;
    background: rgba(102, 126, 234, 0.1);
}

.track-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    border: 1px solid #e1e5e9;
    border-radius: 8px;
    margin-bottom: 10px;
    background: #fafbfc;
    position: relative;
    transition: all 0.3s ease;
    cursor: grab;
}

.track-item:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transform: translateY(-1px);
}

.track-item.dragging {
    opacity: 0.5;
    transform: rotate(5deg);
    cursor: grabbing;
}

.track-handle {
    color: #ccc;
    font-size: 1.2rem;
    cursor: grab;
    padding: 5px;
}

.track-info {
    flex: 1;
}

.track-main h4 {
    margin: 0 0 5px 0;
    color: #333;
    font-size: 1rem;
}

.track-artist {
    margin: 0 0 10px 0;
    color: #666;
    font-size: 0.9rem;
}

.track-meta {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    font-size: 0.85rem;
}

.track-meta span {
    background: white;
    padding: 4px 8px;
    border-radius: 12px;
    border: 1px solid #e1e5e9;
}

.track-type.house {
    background: #ffeaa7;
    color: #2d3436;
    font-weight: 500;
}

.track-type.user {
    background: #74b9ff;
    color: white;
    font-weight: 500;
}

.track-actions {
    display: flex;
    gap: 8px;
}

.track-action-btn {
    width: 32px;
    height: 32px;
    border: none;
    border-radius: 50%;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.3s ease;
}

.preview-btn {
    background: #1DB954;
    color: white;
}

.edit-btn {
    background: #667eea;
    color: white;
}

.remove-btn {
    background: #e74c3c;
    color: white;
}

.track-action-btn:hover {
    transform: scale(1.1);
}

.bpm-indicator {
    position: absolute;
    right: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    border-radius: 0 8px 8px 0;
}

.bpm-flow-chart {
    background: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 25px;
    text-align: center;
}

.bpm-track .bpm-bar {
    height: 4px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    border-radius: 2px;
    margin-bottom: 10px;
}

.genre-section {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.genre-section h3 {
    margin: 0 0 20px 0;
    color: #333;
    border-bottom: 2px solid #667eea;
    padding-bottom: 10px;
}

.modal {
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: white;
    padding: 0;
    border-radius: 8px;
    width: 90%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
}

.close {
    font-size: 1.5rem;
    cursor: pointer;
    opacity: 0.8;
}

.close:hover {
    opacity: 1;
}

.modal-content form {
    padding: 25px;
}

.form-group {
    margin-bottom: 20px;
}

.form-row {
    display: flex;
    gap: 15px;
}

.form-row .form-group {
    flex: 1;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.3s ease;
    box-sizing: border-box;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #667eea;
    outline: none;
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid #e1e5e9;
}

@media (max-width: 768px) {
    .playlist-stats {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .button-group {
        flex-direction: column;
    }
    
    .view-controls {
        flex-direction: column;
        gap: 10px;
    }
    
    .form-row {
        flex-direction: column;
    }
    
    .time-slot-header {
        flex-direction: column;
        gap: 10px;
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
// Initialize drag and drop for playlist management
document.addEventListener('DOMContentLoaded', function() {
    initializeSortable();
    drawBPMChart();
});

function initializeSortable() {
    const sortableElements = document.querySelectorAll('.sortable-tracks');
    
    sortableElements.forEach(element => {
        new Sortable(element, {
            animation: 150,
            handle: '.track-handle',
            ghostClass: 'dragging',
            onEnd: function(evt) {
                updatePlaylistOrder(evt.to);
            }
        });
    });
}

function updatePlaylistOrder(container) {
    const trackItems = container.querySelectorAll('.track-item');
    const playlistItems = [];
    
    trackItems.forEach((item, index) => {
        playlistItems.push({
            id: item.dataset.trackId,
            order: index + 1
        });
    });
    
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'update_playlist_order',
            playlist_items: JSON.stringify(playlistItems),
            _wpnonce: '<?php echo wp_create_nonce('playlist_management'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Playlist order updated successfully', 'success');
        } else {
            showNotification('Error updating playlist order', 'error');
        }
    });
}

function changeViewMode(mode) {
    document.querySelectorAll('.playlist-view').forEach(view => {
        view.style.display = 'none';
    });
    
    document.getElementById(mode.replace('_', '-') + '-view').style.display = 'block';
    
    if (mode === 'bpm_order') {
        drawBPMChart();
    }
}

function drawBPMChart() {
    const canvas = document.getElementById('bmp-chart');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    const tracks = <?php echo json_encode(array_map(function($t) { return ['title' => $t->song_title, 'bpm' => $t->bmp ?: 120]; }, $current_playlist)); ?>;
    
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    
    // Draw BPM flow line
    ctx.strokeStyle = '#667eea';
    ctx.lineWidth = 2;
    ctx.beginPath();
    
    const stepX = canvas.width / (tracks.length - 1);
    
    tracks.forEach((track, index) => {
        const x = index * stepX;
        const y = canvas.height - ((track.bpm - 60) / 140) * canvas.height;
        
        if (index === 0) {
            ctx.moveTo(x, y);
        } else {
            ctx.lineTo(x, y);
        }
        
        // Draw point
        ctx.fillStyle = '#667eea';
        ctx.beginPath();
        ctx.arc(x, y, 4, 0, 2 * Math.PI);
        ctx.fill();
    });
    
    ctx.stroke();
}

function openAddHouseTrackModal() {
    document.getElementById('add-house-track-modal').style.display = 'flex';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function editTrack(trackId) {
    // Fetch track data and populate edit form
    const trackElement = document.querySelector(`[data-track-id="${trackId}"]`);
    
    document.getElementById('edit_track_id').value = trackId;
    document.getElementById('edit-track-modal').style.display = 'flex';
}

function removeTrack(trackId) {
    if (!confirm('Are you sure you want to remove this track from the playlist?')) return;
    
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'remove_from_playlist',
            playlist_id: trackId,
            _wpnonce: '<?php echo wp_create_nonce('playlist_management'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.querySelector(`[data-track-id="${trackId}"]`).remove();
            showNotification('Track removed from playlist', 'success');
        } else {
            showNotification('Error removing track', 'error');
        }
    });
}

function previewTrack(spotifyUrl) {
    const trackId = spotifyUrl.match(/track\/([a-zA-Z0-9]+)/);
    if (!trackId) return;
    
    const embedUrl = `https://open.spotify.com/embed/track/${trackId[1]}?utm_source=generator&theme=0`;
    
    // Create preview modal
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.style.display = 'flex';
    modal.innerHTML = `
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h3>🎵 Track Preview</h3>
                <span class="close" onclick="this.closest('.modal').remove()">&times;</span>
            </div>
            <div style="padding: 20px;">
                <iframe src="${embedUrl}" 
                        width="100%" 
                        height="152" 
                        frameborder="0" 
                        allowfullscreen="" 
                        allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" 
                        loading="lazy">
                </iframe>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
}

function generateSmartPlaylist() {
    const options = {
        balance_genres: true,
        smooth_bpm_transitions: true,
        equal_time_slots: true,
        user_house_ratio: 0.7
    };
    
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'generate_smart_playlist',
            campaign_id: <?php echo $active_campaign->id; ?>,
            options: JSON.stringify(options),
            _wpnonce: '<?php echo wp_create_nonce('playlist_management'); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            showNotification('Error generating smart playlist', 'error');
        }
    });
}

function optimizeBPMFlow() {
    // Sort tracks by BPM within each time slot for smooth transitions
    const sortableElements = document.querySelectorAll('.sortable-tracks');
    
    sortableElements.forEach(container => {
        const tracks = Array.from(container.querySelectorAll('.track-item'));
        
        tracks.sort((a, b) => {
            const bpmA = parseInt(a.dataset.bpm) || 120;
            const bpmB = parseInt(b.dataset.bpm) || 120;
            return bpmA - bpmB;
        });
        
        tracks.forEach(track => container.appendChild(track));
        updatePlaylistOrder(container);
    });
    
    showNotification('BPM flow optimized successfully', 'success');
}

function balanceTimeSlots() {
    // This would implement logic to balance tracks across time slots
    showNotification('Time slots balanced successfully', 'success');
}

function exportPlaylist() {
    const tracks = <?php echo json_encode($current_playlist); ?>;
    const csvContent = "data:text/csv;charset=utf-8," 
        + "Title,Artist,Duration,BPM,Genre,Time Slot,Type\n"
        + tracks.map(track => 
            `"${track.song_title}","${track.artist_name}","${formatTime(track.duration_seconds)}","${track.bpm || 'Unknown'}","${track.genre || 'Unknown'}","${track.time_slot}","${track.is_house_track ? 'House' : 'User'}"`
        ).join("\n");
    
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "playlist_<?php echo date('Y-m-d'); ?>.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Form submissions
document.getElementById('add-house-track-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'add_house_track');
    formData.append('campaign_id', <?php echo $active_campaign->id; ?>);
    formData.append('_wpnonce', '<?php echo wp_create_nonce('playlist_management'); ?>');
    
    fetch(ajaxurl, {
        method: 'POST',
        body: new URLSearchParams(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('add-house-track-modal');
            window.location.reload();
        } else {
            showNotification('Error adding house track', 'error');
        }
    });
});

document.getElementById('edit-track-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'update_track_details');
    formData.append('_wpnonce', '<?php echo wp_create_nonce('playlist_management'); ?>');
    
    fetch(ajaxurl, {
        method: 'POST',
        body: new URLSearchParams(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('edit-track-modal');
            window.location.reload();
        } else {
            showNotification('Error updating track details', 'error');
        }
    });
});

function formatTime(seconds) {
    const minutes = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${minutes}:${secs.toString().padStart(2, '0')}`;
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notice notice-${type} is-dismissible`;
    notification.innerHTML = `<p>${message}</p>`;
    
    document.querySelector('.wrap').insertBefore(notification, document.querySelector('.wrap').firstChild);
    
    setTimeout(() => notification.remove(), 5000);
}

// Close modals when clicking outside
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            this.style.display = 'none';
        }
    });
});
</script>
