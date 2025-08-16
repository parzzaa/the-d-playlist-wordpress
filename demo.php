<?php
/**
 * Demo page for D Project Playlist
 * This page demonstrates the complete campaign system functionality
 */

// This would normally be accessed through WordPress admin
require_once(dirname(__FILE__) . '/../../../wp-config.php');

if (!current_user_can('manage_options')) {
    wp_die('Access denied');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>D Project Playlist - Demo</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .demo-container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .demo-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        .demo-header h1 {
            margin: 0 0 20px 0;
            font-size: 36px;
            font-weight: 700;
        }
        .demo-content {
            padding: 40px;
        }
        .feature-section {
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid #eee;
        }
        .feature-section:last-child {
            border-bottom: none;
        }
        .feature-section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 24px;
        }
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .feature-card {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        .feature-card h3 {
            margin: 0 0 15px 0;
            color: #333;
            font-size: 18px;
        }
        .feature-card p {
            color: #666;
            margin: 0 0 15px 0;
        }
        .feature-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .feature-list li {
            padding: 8px 0;
            color: #555;
            position: relative;
            padding-left: 20px;
        }
        .feature-list li:before {
            content: '✓';
            position: absolute;
            left: 0;
            color: #28a745;
            font-weight: bold;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 8px;
            text-align: center;
        }
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 8px;
        }
        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }
        .demo-links {
            background: #e3f2fd;
            padding: 30px;
            border-radius: 8px;
            margin-top: 30px;
        }
        .demo-links h3 {
            margin: 0 0 20px 0;
            color: #1976d2;
        }
        .demo-links a {
            display: inline-block;
            background: #1976d2;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 6px;
            margin: 0 10px 10px 0;
            font-weight: 500;
            transition: background 0.3s;
        }
        .demo-links a:hover {
            background: #1565c0;
        }
        .workflow-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .workflow-step {
            background: white;
            border: 2px solid #e1e5e9;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            position: relative;
        }
        .step-number {
            background: #667eea;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin: 0 auto 15px auto;
        }
        .technical-specs {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            margin-top: 30px;
        }
        .technical-specs h4 {
            margin: 0 0 15px 0;
            color: #333;
        }
        .tech-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .tech-item {
            padding: 10px;
            background: white;
            border-radius: 4px;
            border-left: 3px solid #667eea;
        }
        @media (max-width: 768px) {
            .demo-header {
                padding: 30px 20px;
            }
            .demo-content {
                padding: 30px 20px;
            }
            .feature-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="demo-container">
        <div class="demo-header">
            <h1>🎵 D Project Playlist</h1>
            <p>Interactive Music Campaign System for D Project Cafe - Shahrak Gharb Branch</p>
            <p><strong>Campaign Goal:</strong> Transform customers into playlist curators while driving engagement and loyalty</p>
        </div>
        
        <div class="demo-content">
            <!-- Campaign Overview -->
            <div class="feature-section">
                <h2>📊 Campaign Overview</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number">350-450</div>
                        <div class="stat-label">Daily Customers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">16 hrs</div>
                        <div class="stat-label">Operating Hours (8:00-24:00)</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">1-2 months</div>
                        <div class="stat-label">Campaign Duration</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">1 song</div>
                        <div class="stat-label">Per Instagram ID</div>
                    </div>
                </div>
                
                <p><strong>The Concept:</strong> "D Playlist" - Every month or two, customers can submit their favorite songs to create a collaborative cafe playlist. When their song plays and they're present, they get a free coffee and a special cassette-themed badge for first-time winners.</p>
            </div>

            <!-- Customer Journey -->
            <div class="feature-section">
                <h2>🎯 Customer Journey Workflow</h2>
                <div class="workflow-steps">
                    <div class="workflow-step">
                        <div class="step-number">1</div>
                        <h4>Song Submission</h4>
                        <p>Customer visits website, submits song via Spotify/Apple Music link or manual entry with Instagram ID</p>
                    </div>
                    <div class="workflow-step">
                        <div class="step-number">2</div>
                        <h4>Validation & Review</h4>
                        <p>System checks for duplicates, staff reviews and approves submissions for playlist inclusion</p>
                    </div>
                    <div class="workflow-step">
                        <div class="step-number">3</div>
                        <h4>Playlist Integration</h4>
                        <p>Approved songs added to 16-hour playlist with time-slot optimization and BPM balancing</p>
                    </div>
                    <div class="workflow-step">
                        <div class="step-number">4</div>
                        <h4>In-Cafe Experience</h4>
                        <p>Customer hears their song, shows Instagram to staff, gets free coffee + badge (first win)</p>
                    </div>
                </div>
            </div>

            <!-- System Features -->
            <div class="feature-section">
                <h2>⚡ System Features</h2>
                <div class="feature-grid">
                    <div class="feature-card">
                        <h3>🎵 Smart Submission System</h3>
                        <ul class="feature-list">
                            <li>Spotify & Apple Music link integration</li>
                            <li>Manual song entry option</li>
                            <li>Instagram ID verification</li>
                            <li>Duplicate prevention</li>
                            <li>One song per Instagram account</li>
                        </ul>
                    </div>
                    
                    <div class="feature-card">
                        <h3>👨‍💼 Staff Management Interface</h3>
                        <ul class="feature-list">
                            <li>Real-time playlist management</li>
                            <li>Easy song play logging</li>
                            <li>Customer verification system</li>
                            <li>Shift-based tracking</li>
                            <li>Coffee redemption tracking</li>
                        </ul>
                    </div>
                    
                    <div class="feature-card">
                        <h3>📈 Analytics & Insights</h3>
                        <ul class="feature-list">
                            <li>Daily/hourly play statistics</li>
                            <li>Customer engagement metrics</li>
                            <li>Staff performance tracking</li>
                            <li>Coffee cost analysis</li>
                            <li>Export functionality</li>
                        </ul>
                    </div>
                    
                    <div class="feature-card">
                        <h3>🎛️ Advanced Playlist Control</h3>
                        <ul class="feature-list">
                            <li>Time-slot based organization</li>
                            <li>BPM-based sequencing</li>
                            <li>House music integration</li>
                            <li>Shift-optimized playlists</li>
                            <li>Genre balancing</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Gamification Strategy -->
            <div class="feature-section">
                <h2>🏆 Gamification & Engagement</h2>
                <div class="feature-grid">
                    <div class="feature-card">
                        <h3>🎖️ Reward System</h3>
                        <p><strong>First-time Winners:</strong> Custom cassette-style badge with their photo and song cover</p>
                        <p><strong>Repeat Winners:</strong> Free coffee only</p>
                        <p><strong>Special Feature:</strong> #DPlaylistRewind mural with QR codes linking to songs</p>
                    </div>
                    
                    <div class="feature-card">
                        <h3>⚖️ Fairness Mechanisms</h3>
                        <ul class="feature-list">
                            <li>House music mixed in to reduce win frequency</li>
                            <li>Time-slot distribution</li>
                            <li>Shift rotation system</li>
                            <li>Daily coffee limits per customer</li>
                            <li>Verification code system</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Technical Implementation -->
            <div class="feature-section">
                <h2>🔧 Technical Implementation</h2>
                <div class="technical-specs">
                    <h4>WordPress Plugin Architecture</h4>
                    <div class="tech-grid">
                        <div class="tech-item"><strong>Frontend:</strong> Custom submission forms with AJAX</div>
                        <div class="tech-item"><strong>Backend:</strong> WordPress admin interface</div>
                        <div class="tech-item"><strong>Database:</strong> Custom tables for campaigns, submissions, playlists</div>
                        <div class="tech-item"><strong>API Integration:</strong> Spotify & Apple Music support</div>
                        <div class="tech-item"><strong>Security:</strong> Nonce protection, data validation</div>
                        <div class="tech-item"><strong>Analytics:</strong> Comprehensive reporting system</div>
                    </div>
                </div>
            </div>

            <!-- Competitive Advantage -->
            <div class="feature-section">
                <h2>🚀 Competitive Advantage</h2>
                <p><strong>Against Kai Coffee Roasters & Saedinia Coffee:</strong></p>
                <div class="feature-grid">
                    <div class="feature-card">
                        <h3>🎵 Unique Music Experience</h3>
                        <p>First cafe in Shahrak Gharb with customer-curated playlists, creating personal connection to the space</p>
                    </div>
                    
                    <div class="feature-card">
                        <h3>📱 Social Media Integration</h3>
                        <p>Built-in Instagram engagement drives organic social media presence and user-generated content</p>
                    </div>
                    
                    <div class="feature-card">
                        <h3>🏅 Collectible Rewards</h3>
                        <p>Unique cassette-style badges create memorable experiences and encourage repeat visits</p>
                    </div>
                    
                    <div class="feature-card">
                        <h3>💡 Innovation Leadership</h3>
                        <p>Positions D Project as tech-forward and customer-centric, differentiating from traditional cafes</p>
                    </div>
                </div>
            </div>

            <!-- Access Links -->
            <div class="demo-links">
                <h3>🔗 System Access</h3>
                <a href="<?php echo admin_url('admin.php?page=d-playlist-dashboard'); ?>">📊 Admin Dashboard</a>
                <a href="<?php echo admin_url('admin.php?page=d-playlist-submissions'); ?>">📝 Manage Submissions</a>
                <a href="<?php echo admin_url('admin.php?page=d-playlist-management'); ?>">🎵 Playlist Management</a>
                <a href="<?php echo admin_url('admin.php?page=d-playlist-analytics'); ?>">📈 Analytics</a>
                <a href="<?php echo site_url('/?dpp_demo=1'); ?>" target="_blank">🎧 Customer Submission Form</a>
            </div>

            <!-- Implementation Notes -->
            <div class="feature-section">
                <h2>📋 Implementation Checklist</h2>
                <div class="feature-grid">
                    <div class="feature-card">
                        <h3>✅ Completed Features</h3>
                        <ul class="feature-list">
                            <li>WordPress plugin infrastructure</li>
                            <li>Database schema and tables</li>
                            <li>Customer submission system</li>
                            <li>Staff management interface</li>
                            <li>Analytics dashboard</li>
                            <li>Verification system</li>
                            <li>Responsive design</li>
                        </ul>
                    </div>
                    
                    <div class="feature-card">
                        <h3>🔄 Deployment Steps</h3>
                        <ul class="feature-list">
                            <li>Activate plugin in WordPress</li>
                            <li>Create first campaign</li>
                            <li>Add submission form to website</li>
                            <li>Train staff on interface</li>
                            <li>Launch marketing campaign</li>
                            <li>Monitor and optimize</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div style="text-align: center; margin-top: 40px; padding: 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 8px;">
                <h3>Ready to Transform Your Cafe Experience? 🚀</h3>
                <p>The D Project Playlist system is ready for deployment. Launch your first campaign and start building deeper connections with your customers through music.</p>
            </div>
        </div>
    </div>
</body>
</html>
