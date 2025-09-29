<div class="attractions-wrapper">
    @php
        $propertyAttractions = [];
        if (old('property_attractions')) {
            $attraction_ids = old('property_attractions.attraction_id', []);
            $titles = old('property_attractions.title', []);
            $count = max(count($attraction_ids), count($titles));
            for ($i = 0; $i < $count; $i++) {
                $propertyAttractions[] = [
                    'attraction_id' => $attraction_ids[$i] ?? null,
                    'title' => $titles[$i] ?? null,
                ];
            }
        } else {
            $propertyAttractions = $selectedAttractions ?? [];
        }
    @endphp

    <div id="attractions-container">
        @if(count($propertyAttractions) > 0)
            @foreach($propertyAttractions as $index => $attraction)
                <div class="form-row attraction-row" id="attraction-row-{{ $index+1 }}">
                    <div class="col-md-5">
                        <select class="form-control" name="property_attractions[attraction_id][]">
                            <option value="">Select Attraction</option>
                            @foreach($attractions as $id => $title)
                                <option value="{{ $id }}" {{ $id == $attraction['attraction_id'] ? 'selected' : '' }}>{{ $title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <input type="text" class="form-control" name="property_attractions[title][]" 
                               placeholder="Custom Title" value="{{ $attraction['title'] ?? '' }}">
                    </div>
                    <div class="col-md-2 text-right">
                        @if($index == 0)
                            <button type="button" class="btn btn-sm btn-primary add-attraction" data-row="1">+</button>
                        @else
                            <button type="button" class="btn btn-sm btn-danger remove-attraction" data-row="{{ $index+1 }}">-</button>
                        @endif
                    </div>
                </div>
            @endforeach
        @else
            <div class="form-row attraction-row" id="attraction-row-1">
                <div class="col-md-5">
                    <select class="form-control" name="property_attractions[attraction_id][]">
                        <option value="">Select Attraction</option>
                        @foreach($attractions as $id => $title)
                            <option value="{{ $id }}">{{ $title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <input type="text" class="form-control" name="property_attractions[title][]" 
                           placeholder="Custom Title">
                </div>
                <div class="col-md-2 text-right">
                    <button type="button" class="btn btn-sm btn-primary add-attraction" data-row="1">+</button>
                </div>
            </div>
        @endif
    </div>
</div>

@once
<script>
    $(document).ready(function() {
        // Handle adding new attraction rows
        $(document).off('click', '.add-attraction').on('click', '.add-attraction', function(e) {
            e.preventDefault();
            var rows = $('.attraction-row').length;
            var next = rows + 1;
            
            // Build options from attractions array
            var options = '';
            @foreach($attractions as $id => $title)
                options += '<option value="{{ $id }}">' + "{{ $title }}" + '</option>';
            @endforeach

            var html = `
                <div class="form-row attraction-row" id="attraction-row-${next}">
                    <div class="col-md-5">
                        <select class="form-control" name="property_attractions[attraction_id][]">
                            <option value="">Select Attraction</option>
                            ${options}
                        </select>
                    </div>
                    <div class="col-md-5">
                        <input type="text" class="form-control" name="property_attractions[title][]" 
                               placeholder="Custom Title">
                    </div>
                    <div class="col-md-2 text-right">
                        <button type="button" class="btn btn-sm btn-danger remove-attraction" 
                                data-row="${next}">-</button>
                    </div>
                </div>
            `;
            
            $('#attractions-container').append(html);
        });

        // Handle removing attraction rows
        $(document).off('click', '.remove-attraction').on('click', '.remove-attraction', function(e) {
            e.preventDefault();
            var row = $(this).data('row');
            $('#attraction-row-' + row).remove();
        });
    });
</script>
@endonce