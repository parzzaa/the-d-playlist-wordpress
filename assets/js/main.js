jQuery(document).ready(function($) {
    
    // Song submission form handler
    $('#dpp-submission-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $submitBtn = $form.find('.dpp-submit-btn');
        var $btnText = $submitBtn.find('.dpp-btn-text');
        var $btnLoading = $submitBtn.find('.dpp-btn-loading');
        var $message = $('#dpp-message');
        
        // Disable submit button and show loading
        $submitBtn.prop('disabled', true);
        $btnText.hide();
        $btnLoading.show();
        $message.hide();
        
        // Clean Instagram username (remove @ if present)
        var instagramId = $('#instagram_id').val().replace('@', '');
        $('#instagram_id').val(instagramId);
        
        // Prepare form data
        var formData = {
            action: 'submit_song',
            nonce: dpp_ajax.nonce,
            instagram_id: instagramId,
            song_title: $('#song_title').val().trim(),
            artist_name: $('#artist_name').val().trim(),
            spotify_link: $('#spotify_link').val().trim(),
            apple_music_link: $('#apple_music_link').val().trim(),
            campaign_id: $form.find('input[name="campaign_id"]').val()
        };
        
        
        // Validate Instagram username format
        if (!/^[a-zA-Z0-9._]+$/.test(formData.instagram_id)) {
            showMessage('Please enter a valid Instagram username (letters, numbers, dots, and underscores only).', 'error');
            resetSubmitButton();
            return;
        }
        
        // Submit via AJAX
        $.ajax({
            url: dpp_ajax.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    showMessage(response.data, 'success');
                    $form[0].reset();
                    
                    // Refresh the page after 3 seconds to show updated stats
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                } else {
                    showMessage(response.data, 'error');
                }
                resetSubmitButton();
            },
            error: function() {
                showMessage('There was an error submitting your song. Please try again.', 'error');
                resetSubmitButton();
            }
        });
        
        function resetSubmitButton() {
            $submitBtn.prop('disabled', false);
            $btnText.show();
            $btnLoading.hide();
        }
        
        function showMessage(message, type) {
            $message.removeClass('success error').addClass(type);
            $message.text(message).show();
            
            // Scroll to message
            $('html, body').animate({
                scrollTop: $message.offset().top - 100
            }, 500);
        }
    });
    
    // Verification form handler
    $('#dpp-verification-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $submitBtn = $form.find('.dpp-verify-btn');
        var $result = $('#dpp-verification-result');
        
        // Disable submit button
        $submitBtn.prop('disabled', true).text('Generating...');
        $result.hide();
        
        // Clean Instagram username
        var instagramId = $('#verify_instagram_id').val().replace('@', '').trim();
        
        if (!instagramId) {
            showVerificationMessage('Please enter your Instagram username.', 'error');
            resetVerifyButton();
            return;
        }
        
        // Validate Instagram username format
        if (!/^[a-zA-Z0-9._]+$/.test(instagramId)) {
            showVerificationMessage('Please enter a valid Instagram username.', 'error');
            resetVerifyButton();
            return;
        }
        
        var formData = {
            action: 'verify_presence',
            nonce: dpp_ajax.nonce,
            instagram_id: instagramId
        };
        
        $.ajax({
            url: dpp_ajax.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    var code = response.data.verification_code;
                    var message = response.data.message;
                    
                    showVerificationMessage(
                        '<strong>Your Verification Code: ' + code + '</strong><br>' + message,
                        'success'
                    );
                    
                    // Copy code to clipboard if supported
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(code).then(function() {
                            showVerificationMessage(
                                '<strong>Your Verification Code: ' + code + '</strong><br>' + 
                                message + '<br><em>Code copied to clipboard!</em>',
                                'success'
                            );
                        });
                    }
                } else {
                    showVerificationMessage(response.data, 'error');
                }
                resetVerifyButton();
            },
            error: function() {
                showVerificationMessage('There was an error generating your verification code. Please try again.', 'error');
                resetVerifyButton();
            }
        });
        
        function resetVerifyButton() {
            $submitBtn.prop('disabled', false).text('Get Verification Code');
        }
        
        function showVerificationMessage(message, type) {
            $result.removeClass('success error').addClass(type);
            $result.html(message).show();
            
            // Scroll to result
            $('html, body').animate({
                scrollTop: $result.offset().top - 100
            }, 500);
        }
    });
    
    // Real-time validation for Instagram username
    $('#instagram_id, #verify_instagram_id').on('input', function() {
        var $input = $(this);
        var value = $input.val().replace('@', '');
        
        // Remove @ symbol if user types it
        if ($input.val() !== value) {
            $input.val(value);
        }
        
        // Add visual feedback for valid/invalid usernames
        if (value && !/^[a-zA-Z0-9._]+$/.test(value)) {
            $input.addClass('invalid');
        } else {
            $input.removeClass('invalid');
        }
    });
    
    // Auto-capitalize song and artist names
    $('#song_title, #artist_name').on('blur', function() {
        var $input = $(this);
        var value = $input.val();
        
        if (value) {
            // Capitalize first letter of each word
            var capitalized = value.replace(/\w\S*/g, function(txt) {
                return txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase();
            });
            $input.val(capitalized);
        }
    });
    
    // Spotify/Apple Music link validation
    $('#spotify_link').on('blur', function() {
        var $input = $(this);
        var value = $input.val().trim();
        
        if (value && !value.includes('spotify.com')) {
            $input.addClass('invalid');
            showTooltip($input, 'Please enter a valid Spotify link');
        } else {
            $input.removeClass('invalid');
            hideTooltip($input);
        }
    });
    
    $('#apple_music_link').on('blur', function() {
        var $input = $(this);
        var value = $input.val().trim();
        
        if (value && !value.includes('music.apple.com')) {
            $input.addClass('invalid');
            showTooltip($input, 'Please enter a valid Apple Music link');
        } else {
            $input.removeClass('invalid');
            hideTooltip($input);
        }
    });
    
    // Tooltip functions
    function showTooltip($element, message) {
        hideTooltip($element); // Remove existing tooltip
        
        var $tooltip = $('<div class="dpp-tooltip">' + message + '</div>');
        $tooltip.css({
            position: 'absolute',
            background: '#333',
            color: 'white',
            padding: '8px 12px',
            borderRadius: '4px',
            fontSize: '12px',
            zIndex: 1000,
            whiteSpace: 'nowrap'
        });
        
        $element.after($tooltip);
        
        var offset = $element.offset();
        $tooltip.css({
            top: offset.top + $element.outerHeight() + 5,
            left: offset.left
        });
        
        setTimeout(function() {
            $tooltip.fadeOut(function() {
                $tooltip.remove();
            });
        }, 3000);
    }
    
    function hideTooltip($element) {
        $element.siblings('.dpp-tooltip').remove();
    }
    
    // Progress bar for campaign
    function updateProgressBar() {
        var $stats = $('.dpp-campaign-stats');
        var submissionText = $stats.find('.dpp-stat').first().text();
        var matches = submissionText.match(/(\d+)\s*\/\s*(\d+)/);
        
        if (matches) {
            var current = parseInt(matches[1]);
            var total = parseInt(matches[2]);
            var percentage = (current / total) * 100;
            
            if (!$('.dpp-progress-bar').length) {
                var $progressContainer = $('<div class="dpp-progress-container"><div class="dpp-progress-bar"><div class="dpp-progress-fill"></div></div></div>');
                $stats.after($progressContainer);
            }
            
            $('.dpp-progress-fill').css('width', percentage + '%');
        }
    }
    
    updateProgressBar();
    
    // Add some CSS for validation states and progress bar
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .dpp-input.invalid {
                border-color: #dc3545 !important;
                box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1) !important;
            }
            
            .dpp-progress-container {
                margin-top: 15px;
                text-align: center;
            }
            
            .dpp-progress-bar {
                width: 100%;
                height: 8px;
                background: rgba(255, 255, 255, 0.3);
                border-radius: 4px;
                overflow: hidden;
            }
            
            .dpp-progress-fill {
                height: 100%;
                background: rgba(255, 255, 255, 0.8);
                border-radius: 4px;
                transition: width 0.3s ease;
                width: 0%;
            }
            
            .dpp-tooltip {
                animation: fadeIn 0.3s ease;
            }
            
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(-10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            
            .dpp-winner-item {
                animation: slideIn 0.5s ease;
            }
            
            @keyframes slideIn {
                from { opacity: 0; transform: translateX(-20px); }
                to { opacity: 1; transform: translateX(0); }
            }
        `)
        .appendTo('head');
});
