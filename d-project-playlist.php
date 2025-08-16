<?php
/**
 * Plugin Name: D Project Playlist Campaign
 * Description: Music submission campaign system for D Project Cafe
 * Version: 1.0.0
 * Author: D Project Cafe
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('DPP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DPP_PLUGIN_PATH', plugin_dir_path(__FILE__));

class DProjectPlaylist {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function init() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_menu', array($this, 'admin_menu'));
        add_action('wp_ajax_submit_song', array($this, 'handle_song_submission'));
        add_action('wp_ajax_nopriv_submit_song', array($this, 'handle_song_submission'));
        add_action('wp_ajax_verify_presence', array($this, 'handle_presence_verification'));
        add_action('wp_ajax_nopriv_verify_presence', array($this, 'handle_presence_verification'));
        add_action('wp_ajax_get_spotify_track', array($this, 'handle_get_spotify_track'));
        add_action('wp_ajax_nopriv_get_spotify_track', array($this, 'handle_get_spotify_track'));
        add_action('wp_ajax_test_spotify_connection', array($this, 'handle_test_spotify_connection'));
        add_action('wp_ajax_get_current_track', array($this, 'handle_get_current_track'));
        add_shortcode('d_playlist_form', array($this, 'submission_form_shortcode'));
        add_shortcode('d_playlist_current', array($this, 'current_playlist_shortcode'));
        
        // Add URL rewriting for public pages
        add_action('init', array($this, 'add_rewrite_rules'));
        add_filter('query_vars', array($this, 'add_query_vars'));
        add_action('template_redirect', array($this, 'template_redirect'));
        
        // Add custom post types
        $this->register_post_types();
    }
    
    public function activate() {
        $this->create_tables();
        $this->create_default_campaign();
        $this->add_rewrite_rules();
        flush_rewrite_rules();
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    private function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Campaigns table
        $campaigns_table = $wpdb->prefix . 'dpp_campaigns';
        $campaigns_sql = "CREATE TABLE $campaigns_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text,
            start_date datetime DEFAULT CURRENT_TIMESTAMP,
            end_date datetime,
            status enum('active', 'inactive', 'completed') DEFAULT 'active',
            max_submissions int DEFAULT 450,
            playlist_duration int DEFAULT 960,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        // Submissions table
        $submissions_table = $wpdb->prefix . 'dpp_submissions';
        $submissions_sql = "CREATE TABLE $submissions_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            campaign_id mediumint(9) NOT NULL,
            instagram_id varchar(100) NOT NULL,
            song_title varchar(255) NOT NULL,
            artist_name varchar(255) NOT NULL,
            spotify_link text,
            apple_music_link text,
            submission_type enum('link', 'manual') DEFAULT 'manual',
            status enum('pending', 'approved', 'rejected') DEFAULT 'pending',
            play_count int DEFAULT 0,
            last_played datetime,
            free_coffee_claimed int DEFAULT 0,
            badge_claimed tinyint(1) DEFAULT 0,
            submitted_at datetime DEFAULT CURRENT_TIMESTAMP,
            approved_at datetime,
            PRIMARY KEY (id),
            UNIQUE KEY unique_song_campaign (campaign_id, song_title, artist_name),
            UNIQUE KEY unique_user_campaign (campaign_id, instagram_id),
            KEY idx_status (status),
            KEY idx_campaign (campaign_id)
        ) $charset_collate;";
        
        // Playlist entries table
        $playlist_table = $wpdb->prefix . 'dpp_playlist';
        $playlist_sql = "CREATE TABLE $playlist_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            campaign_id mediumint(9) NOT NULL,
            submission_id mediumint(9),
            song_title varchar(255) NOT NULL,
            artist_name varchar(255) NOT NULL,
            duration_seconds int DEFAULT 180,
            bpm int,
            genre varchar(100),
            time_slot enum('morning', 'afternoon', 'evening', 'night', 'any') DEFAULT 'any',
            is_house_track tinyint(1) DEFAULT 0,
            play_order int,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_campaign (campaign_id),
            KEY idx_time_slot (time_slot),
            KEY idx_bpm (bpm)
        ) $charset_collate;";
        
        // Play history table
        $play_history_table = $wpdb->prefix . 'dpp_play_history';
        $play_history_sql = "CREATE TABLE $play_history_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            playlist_id mediumint(9) NOT NULL,
            submission_id mediumint(9),
            played_at datetime DEFAULT CURRENT_TIMESTAMP,
            shift enum('morning', 'afternoon', 'evening') NOT NULL,
            staff_member varchar(100),
            customer_present tinyint(1) DEFAULT 0,
            coffee_given tinyint(1) DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_played_at (played_at),
            KEY idx_submission (submission_id)
        ) $charset_collate;";
        
        // Presence verification table
        $presence_table = $wpdb->prefix . 'dpp_presence_verification';
        $presence_sql = "CREATE TABLE $presence_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            submission_id mediumint(9) NOT NULL,
            instagram_id varchar(100) NOT NULL,
            verification_code varchar(10) NOT NULL,
            verified_at datetime DEFAULT CURRENT_TIMESTAMP,
            staff_verified_by varchar(100),
            coffee_claimed tinyint(1) DEFAULT 0,
            badge_claimed tinyint(1) DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_verification_code (verification_code),
            KEY idx_instagram_id (instagram_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($campaigns_sql);
        dbDelta($submissions_sql);
        dbDelta($playlist_sql);
        dbDelta($play_history_sql);
        dbDelta($presence_sql);
    }
    
    private function create_default_campaign() {
        global $wpdb;
        
        $campaigns_table = $wpdb->prefix . 'dpp_campaigns';
        
        // Check if default campaign exists
        $existing = $wpdb->get_var("SELECT id FROM $campaigns_table WHERE name = 'D Playlist - January 2025'");
        
        if (!$existing) {
            $wpdb->insert(
                $campaigns_table,
                array(
                    'name' => 'D Playlist - January 2025',
                    'description' => 'First monthly music submission campaign for D Project Cafe Shahrak Gharb',
                    'start_date' => current_time('mysql'),
                    'end_date' => date('Y-m-d H:i:s', strtotime('+1 month')),
                    'status' => 'active',
                    'max_submissions' => 450,
                    'playlist_duration' => 960 // 16 hours in minutes
                )
            );
        }
    }
    
    public function add_rewrite_rules() {
        // Add rewrite rules for public pages
        add_rewrite_rule('^submit-song/?$', 'index.php?dpp_page=submit-song', 'top');
        add_rewrite_rule('^claim-coffee/?$', 'index.php?dpp_page=claim-coffee', 'top');
        add_rewrite_rule('^d-playlist/?$', 'index.php?dpp_page=d-playlist', 'top');
        add_rewrite_rule('^current-playlist/?$', 'index.php?dpp_page=current-playlist', 'top');
    }
    
    public function add_query_vars($vars) {
        $vars[] = 'dpp_page';
        return $vars;
    }
    
    public function template_redirect() {
        global $wp_query;
        
        $dpp_page = get_query_var('dpp_page');
        
        if (!$dpp_page) {
            return;
        }
        
        // Set page title
        switch ($dpp_page) {
            case 'submit-song':
                $this->display_page('Submit Your Song - D Project Playlist', 'templates/submission-form.php');
                break;
            case 'claim-coffee':
                $this->display_page('Claim Your Coffee - D Project Playlist', 'templates/presence-verification.php');
                break;
            case 'd-playlist':
            case 'current-playlist':
                $this->display_page('Current Playlist - D Project Playlist', 'templates/current-playlist.php');
                break;
            default:
                return;
        }
        
        exit;
    }
    
    private function display_page($title, $template_file) {
        $campaign_id = $this->get_active_campaign_id();
        
        // Set up variables for templates
        $atts = array('campaign_id' => $campaign_id);
        
        // Start output buffering
        ob_start();
        
        // Include the template
        include DPP_PLUGIN_PATH . $template_file;
        
        $content = ob_get_clean();
        
        // Display complete HTML page
        ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html($title); ?></title>
    <?php wp_head(); ?>
    <style>
        body {
            margin: 0;
            padding: 20px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
        }
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 20px;
            text-align: center;
            margin: -20px -20px 40px -20px;
        }
        .page-header h1 {
            margin: 0;
            font-size: 2.5rem;
        }
        .page-header p {
            margin: 10px 0 0 0;
            font-size: 1.1rem;
            opacity: 0.9;
        }
        .back-to-home {
            display: inline-block;
            margin: 20px 0;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
        }
        .back-to-home:hover {
            background: #5a6fd8;
            color: white;
        }
    </style>
</head>
<body>
    <div class="page-header">
        <h1><?php echo esc_html($title); ?></h1>
        <p>D Project Cafe - Shahrak Gharb</p>
    </div>
    
    <a href="<?php echo home_url(); ?>" class="back-to-home">← Back to Home</a>
    
    <div class="page-content">
        <?php echo $content; ?>
    </div>
    
    <?php wp_footer(); ?>
</body>
</html><?php
    }

    public function register_post_types() {
        // Register custom post type for campaign management if needed
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_enqueue_script('dpp-main', DPP_PLUGIN_URL . 'assets/js/main.js', array('jquery'), '1.0.0', true);
        wp_enqueue_style('dpp-style', DPP_PLUGIN_URL . 'assets/css/style.css', array(), '1.0.0');
        
        wp_localize_script('dpp-main', 'dpp_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dpp_nonce')
        ));
    }
    
    public function admin_menu() {
        add_menu_page(
            'D Project Playlist',
            'D Playlist',
            'manage_options',
            'd-project-playlist',
            array($this, 'admin_dashboard'),
            'dashicons-playlist-audio',
            30
        );
        
        add_submenu_page(
            'd-project-playlist',
            'Campaigns',
            'Campaigns',
            'manage_options',
            'd-playlist-campaigns',
            array($this, 'admin_campaigns')
        );
        
        add_submenu_page(
            'd-project-playlist',
            'Submissions',
            'Submissions',
            'manage_options',
            'd-playlist-submissions',
            array($this, 'admin_submissions')
        );
        
        add_submenu_page(
            'd-project-playlist',
            'Playlist Management',
            'Playlist',
            'manage_options',
            'd-playlist-management',
            array($this, 'admin_playlist')
        );
        
        add_submenu_page(
            'd-project-playlist',
            'Analytics',
            'Analytics',
            'manage_options',
            'd-playlist-analytics',
            array($this, 'admin_analytics')
        );
        
        add_submenu_page(
            'd-project-playlist',
            'Settings',
            'Settings',
            'manage_options',
            'd-playlist-settings',
            array($this, 'admin_settings')
        );
        
        add_submenu_page(
            'd-project-playlist',
            'Fix URLs',
            'Fix URLs',
            'manage_options',
            'd-playlist-flush-rules',
            array($this, 'admin_flush_rules')
        );
    }
    
    public function submission_form_shortcode($atts) {
        $atts = shortcode_atts(array(
            'campaign_id' => $this->get_active_campaign_id()
        ), $atts);
        
        ob_start();
        include DPP_PLUGIN_PATH . 'templates/submission-form.php';
        return ob_get_clean();
    }
    
    public function current_playlist_shortcode($atts) {
        $atts = shortcode_atts(array(
            'campaign_id' => $this->get_active_campaign_id(),
            'limit' => 10
        ), $atts);
        
        ob_start();
        include DPP_PLUGIN_PATH . 'templates/current-playlist.php';
        return ob_get_clean();
    }
    
    public function handle_song_submission() {
        check_ajax_referer('dpp_nonce', 'nonce');
        
        $instagram_id = sanitize_text_field($_POST['instagram_id']);
        $song_title = sanitize_text_field($_POST['song_title']);
        $artist_name = sanitize_text_field($_POST['artist_name']);
        $spotify_link = esc_url_raw($_POST['spotify_link']);
        $apple_music_link = esc_url_raw($_POST['apple_music_link']);
        $campaign_id = intval($_POST['campaign_id']);
        
        // Validation
        if (empty($instagram_id) || empty($song_title) || empty($artist_name)) {
            wp_send_json_error('All required fields must be filled.');
        }
        
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'dpp_submissions';
        
        // Check if user already submitted for this campaign
        $existing_user = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $submissions_table WHERE campaign_id = %d AND instagram_id = %s",
            $campaign_id, $instagram_id
        ));
        
        if ($existing_user) {
            wp_send_json_error('You have already submitted a song for this campaign. Each Instagram ID can only submit one song per campaign.');
        }
        
        // Check if song already exists
        $existing_song = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $submissions_table WHERE campaign_id = %d AND song_title = %s AND artist_name = %s",
            $campaign_id, $song_title, $artist_name
        ));
        
        if ($existing_song) {
            wp_send_json_error('This song has already been submitted. Please choose a different song.');
        }
        
        // Determine submission type
        $submission_type = (!empty($spotify_link) || !empty($apple_music_link)) ? 'link' : 'manual';
        
        // Insert submission
        $result = $wpdb->insert(
            $submissions_table,
            array(
                'campaign_id' => $campaign_id,
                'instagram_id' => $instagram_id,
                'song_title' => $song_title,
                'artist_name' => $artist_name,
                'spotify_link' => $spotify_link,
                'apple_music_link' => $apple_music_link,
                'submission_type' => $submission_type,
                'status' => 'pending'
            )
        );
        
        if ($result) {
            wp_send_json_success('Your song has been submitted successfully! We will review it and add it to the playlist if approved.');
        } else {
            wp_send_json_error('There was an error submitting your song. Please try again.');
        }
    }
    
    public function handle_presence_verification() {
        check_ajax_referer('dpp_nonce', 'nonce');
        
        $instagram_id = sanitize_text_field($_POST['instagram_id']);
        $verification_code = sanitize_text_field($_POST['verification_code']);
        
        global $wpdb;
        $submissions_table = $wpdb->prefix . 'dpp_submissions';
        $presence_table = $wpdb->prefix . 'dpp_presence_verification';
        
        // Find the submission
        $submission = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $submissions_table WHERE instagram_id = %s AND status = 'approved' ORDER BY id DESC LIMIT 1",
            $instagram_id
        ));
        
        if (!$submission) {
            wp_send_json_error('No approved submission found for this Instagram ID.');
        }
        
        // Generate verification code if not provided
        if (empty($verification_code)) {
            $verification_code = strtoupper(substr(md5(uniqid()), 0, 6));
        }
        
        // Insert verification record
        $result = $wpdb->insert(
            $presence_table,
            array(
                'submission_id' => $submission->id,
                'instagram_id' => $instagram_id,
                'verification_code' => $verification_code,
                'staff_verified_by' => 'system'
            )
        );
        
        if ($result) {
            wp_send_json_success(array(
                'verification_code' => $verification_code,
                'message' => 'Show this code to staff when your song plays to claim your free coffee!'
            ));
        } else {
            wp_send_json_error('Error generating verification code.');
        }
    }
    
    private function get_active_campaign_id() {
        global $wpdb;
        $campaigns_table = $wpdb->prefix . 'dpp_campaigns';
        
        return $wpdb->get_var("SELECT id FROM $campaigns_table WHERE status = 'active' ORDER BY id DESC LIMIT 1");
    }
    
    public function admin_dashboard() {
        include DPP_PLUGIN_PATH . 'admin/dashboard.php';
    }
    
    public function admin_campaigns() {
        include DPP_PLUGIN_PATH . 'admin/campaigns.php';
    }
    
    public function admin_submissions() {
        include DPP_PLUGIN_PATH . 'admin/submissions.php';
    }
    
    public function admin_playlist() {
        include DPP_PLUGIN_PATH . 'admin/playlist.php';
    }
    
    public function admin_analytics() {
        include DPP_PLUGIN_PATH . 'admin/analytics.php';
    }
    
    public function admin_settings() {
        include DPP_PLUGIN_PATH . 'admin/settings.php';
    }
    
    public function admin_flush_rules() {
        include DPP_PLUGIN_PATH . 'admin/flush-rewrite-rules.php';
    }
    
    public function handle_get_spotify_track() {
        check_ajax_referer('dpp_nonce', 'nonce');
        
        $spotify_url = esc_url_raw($_POST['spotify_url']);
        
        if (empty($spotify_url)) {
            wp_send_json_error('No Spotify URL provided.');
        }
        
        // Extract track ID from Spotify URL
        $track_id = $this->extract_spotify_track_id($spotify_url);
        
        if (!$track_id) {
            wp_send_json_error('Invalid Spotify URL format.');
        }
        
        // Get track info from Spotify API
        $track_info = $this->get_spotify_track_info($track_id);
        
        if ($track_info) {
            wp_send_json_success($track_info);
        } else {
            wp_send_json_error('Could not retrieve track information from Spotify.');
        }
    }
    
    public function handle_test_spotify_connection() {
        check_ajax_referer('test_spotify', '_wpnonce');
        
        $access_token = get_option('dpp_spotify_access_token');
        
        if (!$access_token) {
            wp_send_json_error('No access token available. Please connect to Spotify first.');
        }
        
        // Test API call to get user profile
        $response = wp_remote_get('https://api.spotify.com/v1/me', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token
            )
        ));
        
        if (is_wp_error($response)) {
            wp_send_json_error($response->get_error_message());
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            // Try to refresh token
            $this->refresh_spotify_token();
            wp_send_json_error('Token expired. Please try again.');
        } else {
            wp_send_json_success($body);
        }
    }
    
    public function handle_get_current_track() {
        check_ajax_referer('get_current_track', '_wpnonce');
        
        $access_token = get_option('dpp_spotify_access_token');
        
        if (!$access_token) {
            wp_send_json_error('No access token available.');
        }
        
        $response = wp_remote_get('https://api.spotify.com/v1/me/player/currently-playing', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token
            )
        ));
        
        if (is_wp_error($response)) {
            wp_send_json_error($response->get_error_message());
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        
        if ($status_code === 204) {
            wp_send_json_success(array('message' => 'No track currently playing'));
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            wp_send_json_error($body['error']['message']);
        } else {
            wp_send_json_success($body);
        }
    }
    
    private function extract_spotify_track_id($url) {
        // Handle different Spotify URL formats
        $patterns = array(
            '/spotify:track:([a-zA-Z0-9]+)/',
            '/open\.spotify\.com\/track\/([a-zA-Z0-9]+)/',
            '/spotify\.com\/track\/([a-zA-Z0-9]+)/'
        );
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return $matches[1];
            }
        }
        
        return false;
    }
    
    private function get_spotify_track_info($track_id) {
        $access_token = $this->get_spotify_access_token();
        
        if (!$access_token) {
            return false;
        }
        
        $response = wp_remote_get("https://api.spotify.com/v1/tracks/{$track_id}", array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token
            )
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            return false;
        }
        
        return array(
            'id' => $body['id'],
            'name' => $body['name'],
            'artist' => $body['artists'][0]['name'],
            'album' => $body['album']['name'],
            'duration' => $body['duration_ms'],
            'preview_url' => $body['preview_url'],
            'external_urls' => $body['external_urls'],
            'image' => isset($body['album']['images'][0]) ? $body['album']['images'][0]['url'] : null
        );
    }
    
    private function get_spotify_access_token() {
        $access_token = get_option('dpp_spotify_access_token');
        $token_expires = get_option('dpp_spotify_token_expires');
        
        // Check if token is expired
        if ($token_expires && $token_expires <= time()) {
            $access_token = $this->refresh_spotify_token();
        }
        
        return $access_token;
    }
    
    private function refresh_spotify_token() {
        $refresh_token = get_option('dpp_spotify_refresh_token');
        $client_id = get_option('dpp_spotify_client_id');
        $client_secret = get_option('dpp_spotify_client_secret');
        
        if (!$refresh_token || !$client_id || !$client_secret) {
            return false;
        }
        
        $response = wp_remote_post('https://accounts.spotify.com/api/token', array(
            'body' => array(
                'grant_type' => 'refresh_token',
                'refresh_token' => $refresh_token
            ),
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode($client_id . ':' . $client_secret),
                'Content-Type' => 'application/x-www-form-urlencoded'
            )
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['access_token'])) {
            update_option('dpp_spotify_access_token', $body['access_token']);
            update_option('dpp_spotify_token_expires', time() + $body['expires_in']);
            
            if (isset($body['refresh_token'])) {
                update_option('dpp_spotify_refresh_token', $body['refresh_token']);
            }
            
            return $body['access_token'];
        }
        
        return false;
    }
}

// Initialize the plugin
new DProjectPlaylist();
