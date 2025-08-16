<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>D Project Playlist Campaign - Complete Demo</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .demo-header {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            text-align: center;
            border-bottom: 1px solid #e1e5e9;
            backdrop-filter: blur(10px);
        }
        
        .demo-header h1 {
            margin: 0 0 10px 0;
            color: #333;
            font-size: 2.5rem;
        }
        
        .demo-header .subtitle {
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 20px;
        }
        
        .demo-nav {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .demo-nav a {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .demo-nav a:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }
        
        .demo-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .feature-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .feature-card h3 {
            margin: 0 0 15px 0;
            color: #333;
            font-size: 1.3rem;
        }
        
        .feature-card p {
            color: #666;
            line-height: 1.6;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 40px 0;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            backdrop-filter: blur(10px);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            display: block;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }
        
        .workflow-section {
            background: white;
            border-radius: 15px;
            padding: 40px;
            margin: 40px 0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .workflow-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }
        
        .workflow-step {
            text-align: center;
            position: relative;
        }
        
        .workflow-step::after {
            content: '';
            position: absolute;
            top: 30px;
            right: -15px;
            width: 30px;
            height: 2px;
            background: #667eea;
            opacity: 0.3;
        }
        
        .workflow-step:last-child::after {
            display: none;
        }
        
        .workflow-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            margin: 0 auto 15px auto;
        }
        
        .campaign-preview {
            background: linear-gradient(135deg, #1DB954 0%, #1ed760 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin: 40px 0;
            text-align: center;
        }
        
        .campaign-preview h3 {
            margin: 0 0 20px 0;
            font-size: 1.8rem;
        }
        
        .demo-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 30px;
        }
        
        .demo-btn {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }
        
        .demo-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            color: white;
        }
        
        @media (max-width: 768px) {
            .demo-header h1 {
                font-size: 2rem;
            }
            
            .demo-nav {
                gap: 10px;
            }
            
            .demo-nav a {
                padding: 10px 16px;
                font-size: 14px;
            }
            
            .feature-grid {
                grid-template-columns: 1fr;
            }
            
            .workflow-step::after {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="demo-header">
        <h1>🎵 D Project Playlist Campaign</h1>
        <p class="subtitle">Complete Music Submission & Reward System for D Project Cafe - Shahrak Gharb</p>
        
        <div class="demo-nav">
            <a href="demo.php">🎵 Submit Song Form</a>
            <a href="demo-playlist.php">📋 Current Playlist</a>
            <a href="demo-admin.php">⚙️ Admin Dashboard</a>
            <a href="demo-analytics.php">📊 Analytics</a>
            <a href="demo-complete.php">🚀 Full Overview</a>
        </div>
    </div>

    <div class="demo-content">
        <!-- Campaign Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-number">450</span>
                <div class="stat-label">Max Submissions per Campaign</div>
            </div>
            <div class="stat-card">
                <span class="stat-number">16</span>
                <div class="stat-label">Hours of Playlist Duration</div>
            </div>
            <div class="stat-card">
                <span class="stat-number">350-450</span>
                <div class="stat-label">Daily Customers</div>
            </div>
            <div class="stat-card">
                <span class="stat-number">8AM-12AM</span>
                <div class="stat-label">Operating Hours</div>
            </div>
        </div>

        <!-- Campaign Overview -->
        <div class="campaign-preview">
            <h3>🎧 Current Campaign: D Playlist - January 2025</h3>
            <p>Submit your favorite songs and get free coffee when they play in our cafe!</p>
            
            <div class="demo-buttons">
                <a href="#" class="demo-btn">📱 Check Instagram Integration</a>
                <a href="#" class="demo-btn">🎵 View Spotify Integration</a>
                <a href="#" class="demo-btn">☕ Coffee Reward System</a>
                <a href="#" class="demo-btn">🏆 Badge Collection</a>
            </div>
        </div>

        <!-- System Features -->
        <div class="feature-grid">
            <div class="feature-card">
                <h3>🎵 Smart Music Submission</h3>
                <p><strong>Multi-Platform Support:</strong> Accept Spotify links, Apple Music links, or manual song/artist entry</p>
                <p><strong>Duplicate Prevention:</strong> Automatic checking for previously submitted songs</p>
                <p><strong>User Restrictions:</strong> One song per Instagram ID per campaign</p>
                <p><strong>Real-time Validation:</strong> Instant feedback on submission status</p>
            </div>

            <div class="feature-card">
                <h3>🔄 Intelligent Playlist Management</h3>
                <p><strong>Time-based Slots:</strong> Morning, afternoon, evening, night rotations</p>
                <p><strong>BPM Organization:</strong> Songs organized by tempo for smooth transitions</p>
                <p><strong>House Track Integration:</strong> Mix customer submissions with cafe's music</p>
                <p><strong>16-Hour Coverage:</strong> Continuous music throughout operating hours</p>
            </div>

            <div class="feature-card">
                <h3>☕ Reward & Gamification System</h3>
                <p><strong>Presence Verification:</strong> Instagram ID verification for authenticity</p>
                <p><strong>Free Coffee Rewards:</strong> Claim when your song plays</p>
                <p><strong>Collectible Badges:</strong> Cassette tape design with user photo</p>
                <p><strong>Play History:</strong> Track how often your songs are played</p>
            </div>

            <div class="feature-card">
                <h3>🎧 Spotify Integration</h3>
                <p><strong>Live Track Info:</strong> Real-time display of currently playing music</p>
                <p><strong>Track Previews:</strong> 30-second previews for submissions</p>
                <p><strong>Automatic Metadata:</strong> Extract song info from Spotify links</p>
                <p><strong>Playlist Synchronization:</strong> Connect with Spotify playlists</p>
            </div>

            <div class="feature-card">
                <h3>📊 Analytics & Insights</h3>
                <p><strong>Submission Analytics:</strong> Track popular songs and artists</p>
                <p><strong>User Engagement:</strong> Monitor Instagram user participation</p>
                <p><strong>Coffee Claims:</strong> Reward redemption tracking</p>
                <p><strong>Time-based Reports:</strong> Peak submission and play times</p>
            </div>

            <div class="feature-card">
                <h3>⚙️ Admin Management</h3>
                <p><strong>Campaign Creation:</strong> Set up monthly/bi-monthly campaigns</p>
                <p><strong>Submission Review:</strong> Approve or reject song submissions</p>
                <p><strong>Playlist Curation:</strong> Manual playlist management and ordering</p>
                <p><strong>Settings Control:</strong> Configure system parameters and limits</p>
            </div>
        </div>

        <!-- Workflow Process -->
        <div class="workflow-section">
            <h3 style="text-align: center; color: #333; font-size: 1.8rem; margin-bottom: 10px;">
                📋 Campaign Workflow
            </h3>
            <p style="text-align: center; color: #666; margin-bottom: 30px;">
                Complete process from song submission to reward redemption
            </p>

            <div class="workflow-steps">
                <div class="workflow-step">
                    <div class="workflow-icon">📝</div>
                    <h4>Customer Submission</h4>
                    <p>Users visit website, enter Instagram ID and song details with Spotify/Apple Music links</p>
                </div>

                <div class="workflow-step">
                    <div class="workflow-icon">🔍</div>
                    <h4>System Validation</h4>
                    <p>Automatic duplicate checking, user verification, and submission queue management</p>
                </div>

                <div class="workflow-step">
                    <div class="workflow-icon">✅</div>
                    <h4>Admin Review</h4>
                    <p>Staff reviews submissions, approves appropriate songs, and adds to playlist rotation</p>
                </div>

                <div class="workflow-step">
                    <div class="workflow-icon">🎵</div>
                    <h4>Playlist Integration</h4>
                    <p>Approved songs added to time-based playlists, mixed with house tracks</p>
                </div>

                <div class="workflow-step">
                    <div class="workflow-icon">📍</div>
                    <h4>In-Cafe Playing</h4>
                    <p>Songs play during appropriate time slots, customers visit and listen</p>
                </div>

                <div class="workflow-step">
                    <div class="workflow-icon">☕</div>
                    <h4>Reward Redemption</h4>
                    <p>Customers show Instagram ID when their song plays to claim free coffee and badge</p>
                </div>
            </div>
        </div>

        <!-- Technical Specifications -->
        <div class="feature-grid">
            <div class="feature-card">
                <h3>🔧 Technical Features</h3>
                <p><strong>WordPress Integration:</strong> Native plugin with custom database tables</p>
                <p><strong>AJAX-Powered:</strong> Real-time form submissions and updates</p>
                <p><strong>Mobile Responsive:</strong> Works perfectly on all device sizes</p>
                <p><strong>Security:</strong> Nonce verification and SQL injection protection</p>
            </div>

            <div class="feature-card">
                <h3>📱 User Experience</h3>
                <p><strong>Intuitive Interface:</strong> Simple, clean submission forms</p>
                <p><strong>Real-time Feedback:</strong> Instant validation and confirmation</p>
                <p><strong>Social Integration:</strong> Instagram ID-based authentication</p>
                <p><strong>Progressive Enhancement:</strong> Works with and without JavaScript</p>
            </div>

            <div class="feature-card">
                <h3>🎯 Business Benefits</h3>
                <p><strong>Customer Engagement:</strong> Interactive music experience</p>
                <p><strong>Social Media Buzz:</strong> Instagram integration drives sharing</p>
                <p><strong>Competitive Edge:</strong> Unique offering vs Kai Coffee & Saedinia</p>
                <p><strong>Data Collection:</strong> Customer preferences and behavior insights</p>
            </div>

            <div class="feature-card">
                <h3>🚀 Scalability</h3>
                <p><strong>Multi-Campaign:</strong> Handle multiple concurrent campaigns</p>
                <p><strong>High Volume:</strong> Support for 350-450 daily customers</p>
                <p><strong>Performance Optimized:</strong> Efficient database queries and caching</p>
                <p><strong>Extensible:</strong> Easy to add new features and integrations</p>
            </div>
        </div>

        <!-- Call to Action -->
        <div style="background: white; padding: 40px; border-radius: 15px; text-align: center; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);">
            <h3 style="color: #333; margin-bottom: 20px;">Ready to Launch Your Music Campaign? 🚀</h3>
            <p style="color: #666; margin-bottom: 30px; font-size: 1.1rem;">
                The D Project Playlist Campaign system is complete and ready for deployment.
                Your customers can start submitting their favorite songs today!
            </p>
            
            <div style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
                <a href="demo.php" style="background: linear-gradient(135deg, #1DB954 0%, #1ed760 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 1.1rem;">
                    🎵 Try Song Submission
                </a>
                <a href="demo-admin.php" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 1.1rem;">
                    ⚙️ View Admin Panel
                </a>
            </div>
        </div>
    </div>

    <script>
        // Add some interactive elements
        document.addEventListener('DOMContentLoaded', function() {
            // Animate stats on scroll
            const stats = document.querySelectorAll('.stat-number');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.transform = 'scale(1.1)';
                        entry.target.style.transition = 'transform 0.3s ease';
                        setTimeout(() => {
                            entry.target.style.transform = 'scale(1)';
                        }, 300);
                    }
                });
            });
            
            stats.forEach(stat => observer.observe(stat));
        });
    </script>
</body>
</html>
