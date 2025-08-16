# D Project Playlist - Customer-Curated Music Campaign System

A comprehensive WordPress plugin system for D Project Cafe's customer-driven playlist campaigns, featuring Spotify integration, reward management, and advanced analytics.

## 🎵 Campaign Concept

**"D Playlist"** - A monthly rotating campaign where customers submit their favorite songs via Instagram ID, get rewards when their tracks play in the cafe, and collect unique cassette badges.

### Campaign Flow
1. **Monthly Theme**: Each month features a new campaign (e.g., "D Playlist", "D Summer Vibes", etc.)
2. **Customer Submission**: Customers submit songs via Spotify/Apple Music links or artist/song names
3. **Unique Submissions**: One song per Instagram ID, no duplicates allowed across all submissions
4. **Staff Approval**: Submitted songs are reviewed and approved by cafe staff
5. **Playlist Integration**: Approved tracks are added to the 16-hour daily playlist
6. **Real-time Rewards**: When their song plays, customers show verification codes for free coffee
7. **Badge Collection**: First-time winners receive collectible cassette badges with their photo

## 🏗️ System Architecture

### Core Components

#### 1. **Database Schema**
- `dpp_campaigns` - Campaign management (monthly themes)
- `dpp_submissions` - Customer song submissions
- `dpp_playlist` - Final playlist with play order and metadata
- `dpp_presence_verification` - Daily verification codes for rewards
- `dpp_play_history` - Track playing history and analytics

#### 2. **Admin Dashboard**
- **Campaign Management**: Create/manage monthly campaigns
- **Submission Review**: Approve/reject customer submissions
- **Advanced Playlist**: Drag-and-drop playlist management with BPM optimization
- **Spotify Integration**: Real-time playback control and sync
- **Analytics**: Track popularity, plays, rewards claimed
- **Settings**: Configure cafe operations and Spotify connection

#### 3. **Public Interface**
- **Submission Form**: Customer-facing song submission portal
- **Current Playlist**: Display what's currently playing
- **Presence Verification**: Check submissions and generate verification codes
- **Badge Gallery**: Display collected cassette badges

### 🎛️ Advanced Features

#### **Smart Playlist Management**
- **Time Slot Organization**: Morning, Afternoon, Evening, Night playlists
- **BPM Optimization**: Smooth transitions between tracks
- **Genre Balancing**: Distribute different music genres evenly
- **Drag & Drop Interface**: Easy reordering with visual feedback
- **House Track Integration**: Mix customer submissions with cafe's curated tracks

#### **Spotify Integration**
- **OAuth Authentication**: Secure Spotify account connection
- **Real-time Playback**: Control currently playing music
- **Automatic Sync**: Keep Spotify playlist updated with approved tracks
- **Device Management**: Switch between different audio devices
- **Track Analytics**: Monitor play counts and engagement

#### **Gamification System**
- **Verification Codes**: Daily unique codes for reward claiming
- **Cassette Badges**: Collectible digital badges with customer photos
- **Play Tracking**: Monitor when and how often tracks play
- **Leaderboards**: Most popular submissions and active participants

#### **Analytics Dashboard**
- **Daily Metrics**: Customer count, submissions, approvals
- **Track Performance**: Play counts, coffee claims, popularity
- **Genre Distribution**: Music taste insights
- **Engagement Stats**: Repeat customers, badge collections
- **Revenue Impact**: Free coffee distribution tracking

## 🔧 Installation & Setup

### Prerequisites
- WordPress 5.0+
- PHP 7.4+
- MySQL 5.7+
- Spotify Developer Account (for music integration)

### Quick Setup
1. **Upload Plugin**: Place plugin folder in `/wp-content/plugins/`
2. **Activate Plugin**: Enable through WordPress admin
3. **Configure Settings**: Set up cafe hours, customer limits, etc.
4. **Spotify Integration**: Connect Spotify Developer App
5. **Create Campaign**: Launch your first monthly campaign

### Spotify Developer Setup
1. Go to [Spotify Developer Dashboard](https://developer.spotify.com/dashboard)
2. Create new app with these settings:
   - **Redirect URI**: `{your-site}/wp-admin/admin.php?page=dpp-spotify`
   - **Scopes**: `playlist-modify-public`, `user-read-playback-state`, `user-modify-playback-state`
3. Copy Client ID and Secret to plugin settings
4. Authorize the connection

## 📊 Operational Considerations

### Daily Operations (350-450 customers)
- **Submission Processing**: ~50-100 daily submissions to review
- **Playlist Duration**: 16 hours of unique content daily
- **Reward Management**: Verification code generation and validation
- **Quality Control**: Duplicate detection and content moderation

### Scalability Features
- **Efficient Database**: Optimized queries for high-volume operations
- **Caching System**: Reduce server load during peak hours  
- **Batch Processing**: Handle multiple approvals simultaneously
- **Rate Limiting**: Prevent spam and abuse

### Staff Workflow
1. **Morning Setup**: Review overnight submissions, approve quality tracks
2. **Daily Monitoring**: Check current playlist, handle customer verifications
3. **Real-time Adjustments**: Skip inappropriate tracks, adjust volume/devices
4. **Evening Analytics**: Review daily performance, prepare next day's playlist

## 🎨 User Experience

### Customer Journey
1. **Discovery**: Learn about campaign through Instagram/in-store promotion
2. **Submission**: Easy form with Spotify link or manual entry
3. **Anticipation**: Check if their song was approved and added
4. **Presence**: Visit cafe and listen for their track to play
5. **Reward**: Show verification code to staff for free coffee
6. **Collection**: Receive unique cassette badge on first win
7. **Engagement**: Return to submit more songs in future campaigns

### Staff Experience
- **Intuitive Interface**: Easy-to-use admin dashboard
- **Quick Actions**: One-click approval, playlist reordering
- **Real-time Control**: Immediate playlist and playback management  
- **Clear Verification**: Simple process to validate customer rewards
- **Comprehensive Analytics**: Understand campaign performance

## 🔒 Security & Compliance

### Data Protection
- **Instagram Privacy**: Only store public Instagram usernames
- **Secure Storage**: Encrypted sensitive data (Spotify tokens)
- **GDPR Compliance**: Data export/deletion capabilities
- **Rate Limiting**: Prevent automated abuse

### Content Moderation
- **Manual Approval**: All submissions reviewed before playlist addition
- **Duplicate Detection**: Prevent same song from multiple users
- **Content Filtering**: Block inappropriate or copyrighted material
- **Quality Control**: Ensure audio quality and completeness

## 📈 Success Metrics

### Customer Engagement
- **Submission Rate**: % of daily customers who submit songs
- **Return Visitors**: Customers who submit multiple times
- **Reward Claims**: % of playing songs that generate coffee claims
- **Social Sharing**: Instagram posts about badges and rewards

### Business Impact
- **Increased Dwell Time**: Customers staying longer to hear their songs
- **Word-of-Mouth Marketing**: Unique campaign generates social buzz
- **Customer Loyalty**: Repeat visits to collect badges and hear music
- **Differentiation**: Stand out from competitors with innovative approach

## 🚀 Future Enhancements

### Planned Features
- **Mobile App**: Dedicated iOS/Android app for submissions
- **Apple Music Integration**: Support for Apple Music alongside Spotify
- **Advanced Analytics**: Machine learning for music recommendations
- **Social Features**: Customer playlists and collaborative campaigns
- **Multi-Location**: Expand to other D Project Cafe branches

### Integration Possibilities
- **Instagram API**: Automatic photo fetching for badges
- **Payment Integration**: Paid premium submissions or merchandise
- **CRM Integration**: Customer loyalty program connection
- **Marketing Automation**: Email campaigns for inactive users

## 🛠️ Technical Stack

### Backend
- **WordPress Framework**: Leverages WordPress hooks and architecture
- **Custom PHP Classes**: Object-oriented plugin development
- **MySQL Database**: Optimized schema for playlist operations
- **WordPress REST API**: AJAX endpoints for dynamic interactions

### Frontend
- **Modern JavaScript**: ES6+ with async/await patterns
- **CSS Grid/Flexbox**: Responsive admin interface design
- **Sortable.js**: Drag-and-drop playlist management
- **Chart.js**: Analytics visualization (planned)

### External APIs
- **Spotify Web API**: Music streaming and playlist management
- **Instagram Basic Display**: Profile photo fetching (planned)
- **WordPress Cron**: Automated cleanup and maintenance tasks

## 📞 Support & Maintenance

### Regular Maintenance
- **Database Cleanup**: Remove old campaigns and expired verification codes
- **Token Refresh**: Maintain Spotify API connection
- **Performance Monitoring**: Track query performance and optimization
- **Backup Strategy**: Regular data backups and recovery procedures

### Troubleshooting
- **Common Issues**: Spotify disconnection, duplicate submissions, slow queries
- **Debug Mode**: Detailed logging for development and issues
- **Error Handling**: Graceful degradation when services are unavailable
- **Performance Optimization**: Query caching and database indexing

---

## 📄 License & Credits

**Developed for D Project Cafe - Shahrak Gharb Branch**

This plugin creates a unique music engagement experience that transforms passive listening into an interactive customer journey, building community around shared musical tastes while driving repeat business through gamified rewards.

**Campaign Concept**: Customer-curated playlist with physical rewards
**Target Audience**: 350-450 daily cafe customers  
**Unique Value**: Collectible cassette badges + free coffee rewards
**Competitive Advantage**: First-of-its-kind interactive music campaign in Tehran cafe scene

---

*Ready to revolutionize your cafe's music experience and create lasting customer engagement through the power of personalized playlists.*
