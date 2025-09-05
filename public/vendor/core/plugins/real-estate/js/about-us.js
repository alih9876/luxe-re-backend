console.log('About Us custom script loaded!');

$(document).ready(function () {
    const $mediaTypeSelect = $('.media-type-selector');
    const $videoFields = $('#about-us-video-fields');
    const $imageFields = $('#about-us-image-fields');

    function toggleMediaFields() {
        const selected = $mediaTypeSelect.val();
          
        if (selected === 'video') {
            $videoFields.show();
            $imageFields.hide();
        } else if (selected === 'image') {
            $videoFields.hide();
            $imageFields.show();
        } else {
            $videoFields.hide();
            $imageFields.hide();
        }
    }

    // Run on page load
    toggleMediaFields();

    // Run on change
    $mediaTypeSelect.on('change', function () {
        toggleMediaFields();
    });
});