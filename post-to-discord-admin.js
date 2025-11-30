jQuery(document).ready(function($) {
    // Open WordPress Media Uploader when clicking the button
    $('#discord_default_image_button').on('click', function(e) {
        e.preventDefault();

        var frame = wp.media({
            title: 'Select Default Discord Image',
            button: {
                text: 'Use this image'
            },
            multiple: false
        });

        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();
            $('#discord_default_image_input').val(attachment.url); // Set hidden input
            $('#discord_default_image_preview').attr('src', attachment.url).show(); // Update preview

            // Autosave via AJAX
            $.post(ajaxurl, {
                action: 'save_default_discord_image',
                default_image: attachment.url,
                _wpnonce: postToDiscord.nonce
            }, function(response) {
                if(response.success) {
                    console.log('✅ Default image saved automatically.');
                } else {
                    console.log('❌ Error saving default image.');
                }
            });
        });

        frame.open();
    });
});