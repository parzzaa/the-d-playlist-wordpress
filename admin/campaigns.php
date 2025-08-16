<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
$campaigns_table = $wpdb->prefix . 'dpp_campaigns';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!wp_verify_nonce($_POST['_wpnonce'], 'campaign_management')) {
        wp_die('Security check failed');
    }
    
    switch ($_POST['action']) {
        case 'create_campaign':
            $result = $wpdb->insert(
                $campaigns_table,
                array(
                    'name' => sanitize_text_field($_POST['campaign_name']),
                    'description' => sanitize_textarea_field($_POST['campaign_description']),
                    'start_date' => sanitize_text_field($_POST['start_date']),
                    'end_date' => sanitize_text_field($_POST['end_date']),
                    'status' => sanitize_text_field($_POST['status']),
                    'max_submissions' => intval($_POST['max_submissions']),
                    'playlist_duration' => intval($_POST['playlist_duration'])
                )
            );
            
            if ($result) {
                $success_message = 'Campaign created successfully!';
            } else {
                $error_message = 'Failed to create campaign.';
            }
            break;
            
        case 'update_campaign':
            $campaign_id = intval($_POST['campaign_id']);
            $result = $wpdb->update(
                $campaigns_table,
                array(
                    'name' => sanitize_text_field($_POST['campaign_name']),
                    'description' => sanitize_textarea_field($_POST['campaign_description']),
                    'start_date' => sanitize_text_field($_POST['start_date']),
                    'end_date' => sanitize_text_field($_POST['end_date']),
                    'status' => sanitize_text_field($_POST['status']),
                    'max_submissions' => intval($_POST['max_submissions']),
                    'playlist_duration' => intval($_POST['playlist_duration'])
                ),
                array('id' => $campaign_id)
            );
            
            if ($result !== false) {
                $success_message = 'Campaign updated successfully!';
            } else {
                $error_message = 'Failed to update campaign.';
            }
            break;
            
        case 'delete_campaign':
            $campaign_id = intval($_POST['campaign_id']);
            $result = $wpdb->delete($campaigns_table, array('id' => $campaign_id));
            
            if ($result) {
                $success_message = 'Campaign deleted successfully!';
            } else {
                $error_message = 'Failed to delete campaign.';
            }
            break;
            
        case 'set_active':
            $campaign_id = intval($_POST['campaign_id']);
            
            // First, set all campaigns to inactive
            $wpdb->update($campaigns_table, array('status' => 'inactive'), array());
            
            // Then set the selected one to active
            $result = $wpdb->update(
                $campaigns_table,
                array('status' => 'active'),
                array('id' => $campaign_id)
            );
            
            if ($result !== false) {
                $success_message = 'Active campaign updated successfully!';
            } else {
                $error_message = 'Failed to set active campaign.';
            }
            break;
    }
}

// Get all campaigns
$campaigns = $wpdb->get_results("SELECT * FROM $campaigns_table ORDER BY created_at DESC");

// Get campaign being edited
$edit_campaign = null;
if (isset($_GET['edit']) && intval($_GET['edit'])) {
    $edit_campaign = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $campaigns_table WHERE id = %d",
        intval($_GET['edit'])
    ));
}
?>

<div class="wrap">
    <h1>📅 Campaign Management</h1>
    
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

    <!-- Create/Edit Campaign Form -->
    <div class="campaign-form-section">
        <h2><?php echo $edit_campaign ? '✏️ Edit Campaign' : '➕ Create New Campaign'; ?></h2>
        <div class="campaign-form-card">
            <form method="post">
                <?php wp_nonce_field('campaign_management'); ?>
                <input type="hidden" name="action" value="<?php echo $edit_campaign ? 'update_campaign' : 'create_campaign'; ?>">
                <?php if ($edit_campaign): ?>
                    <input type="hidden" name="campaign_id" value="<?php echo $edit_campaign->id; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="campaign_name">Campaign Name *</label>
                        <input type="text" 
                               id="campaign_name" 
                               name="campaign_name" 
                               value="<?php echo $edit_campaign ? esc_attr($edit_campaign->name) : 'D Playlist - ' . date('F Y'); ?>" 
                               required>
                        <p class="description">e.g., "D Playlist - January 2025", "D Summer Vibes", "D Holiday Special"</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="active" <?php echo ($edit_campaign && $edit_campaign->status === 'active') ? 'selected' : ''; ?>>🟢 Active</option>
                            <option value="inactive" <?php echo ($edit_campaign && $edit_campaign->status === 'inactive') ? 'selected' : ''; ?>>🔴 Inactive</option>
                            <option value="completed" <?php echo ($edit_campaign && $edit_campaign->status === 'completed') ? 'selected' : ''; ?>>✅ Completed</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="campaign_description">Description</label>
                    <textarea id="campaign_description" 
                              name="campaign_description" 
                              rows="3"
                              placeholder="Describe this campaign's theme or special features..."><?php echo $edit_campaign ? esc_textarea($edit_campaign->description) : ''; ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">Start Date *</label>
                        <input type="datetime-local" 
                               id="start_date" 
                               name="start_date" 
                               value="<?php echo $edit_campaign ? date('Y-m-d\TH:i', strtotime($edit_campaign->start_date)) : date('Y-m-d\TH:i'); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="datetime-local" 
                               id="end_date" 
                               name="end_date" 
                               value="<?php echo $edit_campaign && $edit_campaign->end_date ? date('Y-m-d\TH:i', strtotime($edit_campaign->end_date)) : date('Y-m-d\TH:i', strtotime('+1 month')); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="max_submissions">Max Submissions</label>
                        <input type="number" 
                               id="max_submissions" 
                               name="max_submissions" 
                               value="<?php echo $edit_campaign ? $edit_campaign->max_submissions : '450'; ?>" 
                               min="1" 
                               max="1000">
                        <p class="description">Maximum number of songs that can be submitted for this campaign</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="playlist_duration">Playlist Duration (minutes)</label>
                        <input type="number" 
                               id="playlist_duration" 
                               name="playlist_duration" 
                               value="<?php echo $edit_campaign ? $edit_campaign->playlist_duration : '960'; ?>" 
                               min="60" 
                               max="1440">
                        <p class="description">Total playlist duration (960 minutes = 16 hours)</p>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="button button-primary">
                        <?php echo $edit_campaign ? '💾 Update Campaign' : '🚀 Create Campaign'; ?>
                    </button>
                    
                    <?php if ($edit_campaign): ?>
                        <a href="<?php echo admin_url('admin.php?page=d-playlist-campaigns'); ?>" class="button button-secondary">
                            ❌ Cancel Edit
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Existing Campaigns -->
    <div class="campaigns-list-section">
        <h2>📋 Existing Campaigns</h2>
        
        <?php if (empty($campaigns)): ?>
            <div class="no-campaigns-message">
                <p>🎵 No campaigns created yet. Create your first campaign above to get started!</p>
            </div>
        <?php else: ?>
            <div class="campaigns-grid">
                <?php foreach ($campaigns as $campaign): ?>
                    <div class="campaign-card <?php echo $campaign->status; ?>">
                        <div class="campaign-header">
                            <h3><?php echo esc_html($campaign->name); ?></h3>
                            <div class="campaign-status status-<?php echo $campaign->status; ?>">
                                <?php
                                switch ($campaign->status) {
                                    case 'active': echo '🟢 Active'; break;
                                    case 'inactive': echo '🔴 Inactive'; break;
                                    case 'completed': echo '✅ Completed'; break;
                                }
                                ?>
                            </div>
                        </div>
                        
                        <div class="campaign-details">
                            <?php if ($campaign->description): ?>
                                <p class="campaign-description"><?php echo esc_html($campaign->description); ?></p>
                            <?php endif; ?>
                            
                            <div class="campaign-meta">
                                <div class="meta-item">
                                    <strong>📅 Start:</strong> 
                                    <?php echo date('M j, Y g:i A', strtotime($campaign->start_date)); ?>
                                </div>
                                
                                <?php if ($campaign->end_date): ?>
                                    <div class="meta-item">
                                        <strong>🏁 End:</strong> 
                                        <?php echo date('M j, Y g:i A', strtotime($campaign->end_date)); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="meta-item">
                                    <strong>🎵 Max Submissions:</strong> <?php echo $campaign->max_submissions; ?>
                                </div>
                                
                                <div class="meta-item">
                                    <strong>⏱️ Duration:</strong> <?php echo $campaign->playlist_duration; ?> minutes
                                </div>
                            </div>
                            
                            <?php
                            // Get submission count for this campaign
                            $submissions_table = $wpdb->prefix . 'dpp_submissions';
                            $submission_count = $wpdb->get_var($wpdb->prepare(
                                "SELECT COUNT(*) FROM $submissions_table WHERE campaign_id = %d",
                                $campaign->id
                            ));
                            $approved_count = $wpdb->get_var($wpdb->prepare(
                                "SELECT COUNT(*) FROM $submissions_table WHERE campaign_id = %d AND status = 'approved'",
                                $campaign->id
                            ));
                            ?>
                            
                            <div class="campaign-stats">
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo $submission_count; ?></span>
                                    <span class="stat-label">Total Submissions</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo $approved_count; ?></span>
                                    <span class="stat-label">Approved</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo round(($approved_count / max($campaign->max_submissions, 1)) * 100); ?>%</span>
                                    <span class="stat-label">Capacity</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="campaign-actions">
                            <?php if ($campaign->status !== 'active'): ?>
                                <form method="post" style="display: inline;">
                                    <?php wp_nonce_field('campaign_management'); ?>
                                    <input type="hidden" name="action" value="set_active">
                                    <input type="hidden" name="campaign_id" value="<?php echo $campaign->id; ?>">
                                    <button type="submit" class="button button-primary" onclick="return confirm('Set this as the active campaign?')">
                                        🟢 Set Active
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="active-badge">🌟 Current Active Campaign</span>
                            <?php endif; ?>
                            
                            <a href="<?php echo admin_url('admin.php?page=d-playlist-campaigns&edit=' . $campaign->id); ?>" 
                               class="button button-secondary">
                                ✏️ Edit
                            </a>
                            
                            <a href="<?php echo admin_url('admin.php?page=d-playlist-submissions&campaign=' . $campaign->id); ?>" 
                               class="button button-secondary">
                                📋 View Submissions (<?php echo $submission_count; ?>)
                            </a>
                            
                            <?php if ($campaign->status !== 'active'): ?>
                                <form method="post" style="display: inline;">
                                    <?php wp_nonce_field('campaign_management'); ?>
                                    <input type="hidden" name="action" value="delete_campaign">
                                    <input type="hidden" name="campaign_id" value="<?php echo $campaign->id; ?>">
                                    <button type="submit" 
                                            class="button button-link-delete" 
                                            onclick="return confirm('Are you sure you want to delete this campaign? This cannot be undone!')">
                                        🗑️ Delete
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.campaign-form-section {
    margin-bottom: 40px;
}

.campaign-form-card {
    background: white;
    border-radius: 8px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    max-width: 800px;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    flex: 1;
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    box-sizing: border-box;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #667eea;
    outline: none;
    box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.1);
}

.form-group .description {
    margin: 5px 0 0 0;
    font-size: 13px;
    color: #666;
}

.form-actions {
    margin-top: 25px;
    display: flex;
    gap: 15px;
}

.campaigns-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 20px;
}

.campaign-card {
    background: white;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    border-left: 4px solid #ddd;
    transition: all 0.3s ease;
}

.campaign-card:hover {
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    transform: translateY(-2px);
}

.campaign-card.active {
    border-left-color: #4CAF50;
    background: linear-gradient(135deg, #f8fff8 0%, #ffffff 100%);
}

.campaign-card.inactive {
    border-left-color: #f44336;
}

.campaign-card.completed {
    border-left-color: #2196F3;
    background: linear-gradient(135deg, #f0f8ff 0%, #ffffff 100%);
}

.campaign-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.campaign-header h3 {
    margin: 0;
    color: #333;
    font-size: 1.2rem;
}

.campaign-status {
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: bold;
}

.status-active {
    background: #e8f5e8;
    color: #4CAF50;
}

.status-inactive {
    background: #ffebee;
    color: #f44336;
}

.status-completed {
    background: #e3f2fd;
    color: #2196F3;
}

.campaign-description {
    margin: 0 0 15px 0;
    color: #666;
    font-style: italic;
}

.campaign-meta {
    margin-bottom: 15px;
}

.meta-item {
    margin-bottom: 5px;
    font-size: 14px;
    color: #555;
}

.campaign-stats {
    display: flex;
    justify-content: space-between;
    background: #f8f9fa;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 15px;
}

.stat-item {
    text-align: center;
}

.stat-number {
    display: block;
    font-size: 1.5rem;
    font-weight: bold;
    color: #333;
}

.stat-label {
    font-size: 12px;
    color: #666;
    text-transform: uppercase;
}

.campaign-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
}

.active-badge {
    background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
    color: white;
    padding: 6px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: bold;
}

.no-campaigns-message {
    background: white;
    border-radius: 8px;
    padding: 40px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.no-campaigns-message p {
    font-size: 1.1rem;
    color: #666;
    margin: 0;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .campaigns-grid {
        grid-template-columns: 1fr;
    }
    
    .campaign-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .campaign-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
}
</style>
