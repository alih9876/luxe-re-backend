<!-- resources/views/plugins/real-estate/partials/investor-form-json.blade.php -->

<style type="text/css">
.custom-feature-icon-input {
    position: relative;
    overflow: hidden;
}
.custom-feature-icon-input input[type="file"] {
    opacity: 0;
    width: 100%;
    height: 100%;
    position: absolute;
    left: 0;
    top: 0;
    cursor: pointer;
}
.custom-feature-icon-preview {
    width: 30px;
    height: 30px;
    border: 1px solid #ccc;
    display: inline-block;
    vertical-align: middle;
    margin-right: 10px;
    object-fit: cover;
}
</style>

<div class="json-content-wrapper">
    <div id="features-container">
        @php
            $items = old('json_content', ($object && $object->json_content) ? json_decode($object->json_content, true) : []);
            if (!is_array($items)) {
                $items = [];
            }
        @endphp

        @if(count($items) > 0)
            {{-- @foreach($items as $index => $item)
                <div class="form-row feature-row" id="feature-row-{{ $index + 1 }}">
                    <!-- Image Upload -->
                    <div class="col-md-2 custom-feature-icon-input">
                        <img src="{{ $item['image'] ? get_image_url($item['image']): asset('images/placeholder-icon.jpg') }}"
                             class="custom-feature-icon-preview"
                             id="feature-icon-preview-{{ $index + 1 }}">
                        <input type="file"
                               name="json_content[image][]"
                               onchange="previewFeatureIcon(this, {{ $index + 1 }})">
                        @if(!empty($item['image']))
                            <input type="hidden"
                                   name="json_content[existing_image][]"
                                   value="{{ \Illuminate\Support\Str::after($item['image'], '/storage/') }}">
                        @endif
                    </div>

                    <!-- Title -->
                    <div class="col-md-4">
                        <input type="text"
                               name="json_content[title][]"
                               class="form-control"
                               placeholder="Title"
                               value="{{ $item['title'] ?? '' }}">
                    </div>

                    <!-- Description - Now Textarea -->
                    <div class="col-md-4">
                        <textarea name="json_content[description][]"
                                  class="form-control"
                                  rows="2"
                                  placeholder="Enter description">{{ $item['description'] ?? '' }}</textarea>
                    </div>

                    <!-- Add/Remove Button -->
                    <div class="col-md-2 text-right">
                        @if($index === 0)
                            <button type="button" class="btn btn-sm btn-primary add-feature" data-row="{{ $index + 1 }}">+</button>
                        @else
                            <button type="button" class="btn btn-sm btn-danger remove-feature" data-row="{{ $index + 1 }}">-</button>
                        @endif
                    </div>
                </div>
            @endforeach --}}
            @foreach(array_values($items) as $i => $item)
                <div class="form-row feature-row" id="feature-row-{{ $i + 1 }}">
                    <!-- Image Upload -->
                    <div class="col-md-2 custom-feature-icon-input">
                        <img src="{{ !empty($item['image']) ? get_image_url($item['image']) : asset('images/placeholder-icon.jpg') }}"
                             class="custom-feature-icon-preview"
                             id="feature-icon-preview-{{ $i + 1 }}">
                        <input type="file"
                               name="json_content[image][]"
                               onchange="previewFeatureIcon(this, {{ $i + 1 }})">
                        @if(!empty($item['image']))
                            <input type="hidden"
                                   name="json_content[existing_image][]"
                                   value="{{ \Illuminate\Support\Str::after($item['image'], '/storage/') }}">
                        @endif
                    </div>
                
                    <!-- Title -->
                    <div class="col-md-4">
                        <input type="text"
                               name="json_content[title][]"
                               class="form-control"
                               placeholder="Title"
                               value="{{ $item['title'] ?? '' }}">
                    </div>
                
                    <!-- Description -->
                    <div class="col-md-4">
                        <textarea name="json_content[description][]"
                                  class="form-control"
                                  rows="2"
                                  placeholder="Enter description">{{ $item['description'] ?? '' }}</textarea>
                    </div>
                
                    <!-- Buttons -->
                    <div class="col-md-2 text-right">
                        @if($i === 0)
                            <button type="button" class="btn btn-sm btn-primary add-feature" data-row="{{ $i + 1 }}">+</button>
                        @else
                            <button type="button" class="btn btn-sm btn-danger remove-feature" data-row="{{ $i + 1 }}">-</button>
                        @endif
                    </div>
                </div>
            @endforeach
        @else
            <!-- Default empty row -->
            <div class="form-row feature-row" id="feature-row-1">
                <div class="col-md-2 custom-feature-icon-input">
                    <img src="{{ asset('images/placeholder-icon.jpg') }}"
                         class="custom-feature-icon-preview"
                         id="feature-icon-preview-1">
                    <input type="file"
                           name="json_content[image][]"
                           onchange="previewFeatureIcon(this, 1)">
                </div>
                <div class="col-md-4">
                    <input type="text"
                           name="json_content[title][]"
                           class="form-control"
                           placeholder="Title">
                </div>
                <div class="col-md-4">
                    <textarea name="json_content[description][]"
                              class="form-control"
                              rows="2"
                              placeholder="Enter description"></textarea>
                </div>
                <div class="col-md-2 text-right">
                    <button type="button" class="btn btn-sm btn-primary add-feature" data-row="1">+</button>
                </div>
            </div>
        @endif
    </div>
</div>

@once
<script>
    function previewFeatureIcon(input, index) {
        const file = input.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('feature-icon-preview-' + index).src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
    }

    // Extract storage path for existing images
    function extractStoragePath(fullUrl) {
        if (!fullUrl) return '';
        try {
            const url = new URL(fullUrl, window.location.origin);
            const path = url.pathname;
            return path.startsWith('/storage/') ? path.slice(9) : path.startsWith('/') ? path.slice(1) : path;
        } catch (e) {
            return fullUrl;
        }
    }

    // Update rows dynamically via JS
    function updateJsonContentRows(items) {
        const container = $('#features-container');
        container.empty();

        const placeholder = "{{ asset('images/placeholder-icon.jpg') }}";

        if (!Array.isArray(items) || items.length === 0) {
            items = [{ image: '', title: '', description: '' }];
        }

        items.forEach((item, idx) => {
            const rowId = idx + 1;
            const imageUrl = item.image || placeholder;

            let html = `
            <div class="form-row feature-row" id="feature-row-${rowId}">
                <div class="col-md-2 custom-feature-icon-input">
                    <img src="${imageUrl}" class="custom-feature-icon-preview" id="feature-icon-preview-${rowId}">
                    <input type="file" name="json_content[image][]" onchange="previewFeatureIcon(this, ${rowId})">`;

            if (item.image) {
                const storagePath = extractStoragePath(item.image);
                html += `<input type="hidden" name="json_content[existing_image][]" value="${storagePath}">`;
            }

            html += `
                </div>
                <div class="col-md-4">
                    <input type="text" name="json_content[title][]" class="form-control" placeholder="Title" value="${_.escape(item.title || '')}">
                </div>
                <div class="col-md-4">
                    <textarea name="json_content[description][]" class="form-control" rows="2" placeholder="Enter description">${_.escape(item.description || '')}</textarea>
                </div>
                <div class="col-md-2 text-right">
                    ${idx === 0 
                        ? '<button type="button" class="btn btn-sm btn-primary add-feature" data-row="' + rowId + '">+</button>' 
                        : '<button type="button" class="btn btn-sm btn-danger remove-feature" data-row="' + rowId + '">-</button>'
                    }
                </div>
            </div>`;

            container.append(html);
        });
    }

    // Add new row
    $(document).off('click', '.add-feature').on('click', '.add-feature', function(e) {
        e.preventDefault();
        const rowCount = $('.feature-row').length;
        const newRowId = rowCount + 1;

        const html = `
        <div class="form-row feature-row" id="feature-row-${newRowId}">
            <div class="col-md-2 custom-feature-icon-input">
                <img src="{{ asset('images/placeholder-icon.jpg') }}" class="custom-feature-icon-preview" id="feature-icon-preview-${newRowId}">
                <input type="file" name="json_content[image][]" onchange="previewFeatureIcon(this, ${newRowId})">
            </div>
            <div class="col-md-4">
                <input type="text" name="json_content[title][]" class="form-control" placeholder="Title">
            </div>
            <div class="col-md-4">
                <textarea name="json_content[description][]"
                          class="form-control"
                          rows="2"
                          placeholder="Enter description"></textarea>
            </div>
            <div class="col-md-2 text-right">
                <button type="button" class="btn btn-sm btn-danger remove-feature" data-row="${newRowId}">-</button>
            </div>
        </div>`;

        $('#features-container').append(html);
    });

    // Remove row
    $(document).off('click', '.remove-feature').on('click', '.remove-feature', function(e) {
        e.preventDefault();
        const rowId = $(this).data('row');
        $('#feature-row-' + rowId).remove();
    });

    // Make available globally
    window.updateJsonContentRows = updateJsonContentRows;
</script>
@endonce