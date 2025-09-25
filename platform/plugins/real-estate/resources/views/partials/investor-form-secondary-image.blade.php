<style type="text/css">
    .custom-image-box input.label{
        position: absolute;
    top: 38px;
    border: none;
    background: none;
}
</style>


<div class="object-images-wrapper">
    <a href="#" class="add-new-object-image js-btn-trigger-add-image"
       data-name="secondary_section_image">Add Secondary Section Image
    </a>
    @php $object_images = old('secondary_section_image', !empty($object) ? $object->secondary_section_image : null);
    @endphp
 
    <div class="images-wrapper">
        <div data-name="secondary_section_image" class="text-center cursor-pointer js-btn-trigger-add-image default-placeholder-object-image @if ( !empty($object_images)) hidden @endif">
            <img src="{{ url('vendor/core/images/placeholder.png') }}" alt="{{ __('Image') }}" width="120">
            <br>
            <p style="color:#c3cfd8"> <strong></strong></p>
        </div>
        <ul class="list-unstyled list-gallery-media-images clearfix @if (!is_array($object_images) || empty($object_images)) hidden @endif" style="padding-top: 20px;">
            @if (!empty($object_images))
                    <li class="object-image-item-handler">
                        @include('plugins/real-estate::partials.components.image', [
                            'name' => 'secondary_section_image',
                            'value' => $object_images
                        ])
                    </li>
            @endif
        </ul>
    </div>
</div>

<script id="object_select_image_template" type="text/x-custom-template">
    @include('plugins/real-estate::partials.components.document', [
        'name' => '__name__',
        'value' => null
    ])
</script>
