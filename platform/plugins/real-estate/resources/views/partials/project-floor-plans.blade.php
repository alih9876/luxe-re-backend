<div class="structured-floor-plans-wrapper">
    @php
        $floorPlans = [];
        if (old('floor_plans.type')) {
            $types = old('floor_plans.type', []);
            $areas = old('floor_plans.area', []);
            $prices = old('floor_plans.price', []);
            $prices_per_square = old('floor_plans.price_per_square', []);
            $bedrooms = old('floor_plans.no_of_bedrooms', []);
            $count = max(count($types), count($areas), count($prices), count($bedrooms));
            
            for ($i = 0; $i < $count; $i++) {
                $floorPlans[] = [
                    'type' => $types[$i] ?? '',
                    'area' => $areas[$i] ?? '',
                    'price' => $prices[$i] ?? '',
                    'price_per_square' => $prices_per_square[$i] ?? '',
                    'no_of_bedrooms' => $bedrooms[$i] ?? '',
                ];
            }
        } elseif (isset($floorPlansData) && $floorPlansData->count() > 0) {
            $floorPlans = $floorPlansData->map(function ($item) {
                return [
                    'type' => $item->type,
                    'area' => $item->area,
                    'price' => $item->price,
                    'price_per_square' => $item->price_per_square,
                    'no_of_bedrooms' => $item->no_of_bedrooms,
                ];
            })->toArray();
        }
      
    @endphp

    <div id="floor-plans-container">
        @if(count($floorPlans) > 0)
            @foreach($floorPlans as $index => $plan)
                <div class="form-row floor-plan-row mb-3" id="floor-plan-row-{{ $index+1 }}">
                    <div class="col-md-2">
                        <input type="text" class="form-control" name="floor_plans[type][]" 
                               placeholder="Type" value="{{ $plan['type'] ?? '' }}">
                    </div>
                    <div class="col-md-2">
                        <input type="text" class="form-control" name="floor_plans[area][]" 
                               placeholder="Area" value="{{ $plan['area'] ?? '' }}">
                    </div>
                    <div class="col-md-2">
                        <input type="text" class="form-control" name="floor_plans[price][]" 
                               placeholder="Price" value="{{ $plan['price'] ?? '' }}">
                    </div>
                    <div class="col-md-2">
                        <input type="number" step="0.01" class="form-control" name="floor_plans[price_per_square][]" 
                               placeholder="Price Per Square Ft" value="{{ $plan['price_per_square'] ?? '' }}">
                    </div>
                    <div class="col-md-2">
                        <input type="number" class="form-control" name="floor_plans[no_of_bedrooms][]" 
                               placeholder="Bedrooms" value="{{ $plan['no_of_bedrooms'] ?? '' }}">
                    </div>
                    <div class="col-md-1 text-right">
                        @if($index == 0)
                            <button type="button" class="btn btn-sm btn-primary add-floor-plan" data-row="1">+</button>
                        @else
                            <button type="button" class="btn btn-sm btn-danger remove-floor-plan" data-row="{{ $index+1 }}">-</button>
                        @endif
                    </div>
                </div>
            @endforeach
        @else
            <div class="form-row floor-plan-row mb-3" id="floor-plan-row-1">
                <div class="col-md-2">
                    <input type="text" class="form-control" name="floor_plans[type][]" 
                           placeholder="Type">
                </div>
                <div class="col-md-2">
                    <input type="text" class="form-control" name="floor_plans[area][]" 
                           placeholder="Area">
                </div>
                <div class="col-md-2">
                    <input type="text" class="form-control" name="floor_plans[price][]" 
                           placeholder="Price">
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" class="form-control" name="floor_plans[price_per_square][]" 
                           placeholder="Price Per Square Ft">
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" name="floor_plans[no_of_bedrooms][]" 
                           placeholder="Bedrooms">
                </div>
                <div class="col-md-1 text-right">
                    <button type="button" class="btn btn-sm btn-primary add-floor-plan" data-row="1">+</button>
                </div>
            </div>
        @endif
    </div>
</div>

@once
<script>
    $(document).ready(function() {
        // Handle adding new floor plan rows
        $(document).off('click', '.add-floor-plan').on('click', '.add-floor-plan', function(e) {
            e.preventDefault();
            var rows = $('.floor-plan-row').length;
            var next = rows + 1;
            
            var html = `
                <div class="form-row floor-plan-row mb-3" id="floor-plan-row-${next}">
                    <div class="col-md-2">
                        <input type="text" class="form-control" name="floor_plans[type][]" 
                               placeholder="Type">
                    </div>
                    <div class="col-md-2">
                        <input type="text" class="form-control" name="floor_plans[area][]" 
                               placeholder="Area">
                    </div>
                    <div class="col-md-2">
                        <input type="text" class="form-control" name="floor_plans[price][]" 
                               placeholder="Price">
                    </div>
                    <div class="col-md-2">
                        <input type="number" step="0.01" class="form-control" name="floor_plans[price_per_square][]" 
                               placeholder="Price Per Square Ft">
                    </div>
                    <div class="col-md-2">
                        <input type="number" class="form-control" name="floor_plans[no_of_bedrooms][]" 
                               placeholder="Bedrooms">
                    </div>
                    <div class="col-md-1 text-right">
                        <button type="button" class="btn btn-sm btn-danger remove-floor-plan" 
                                data-row="${next}">-</button>
                    </div>
                </div>
            `;
            
            $('#floor-plans-container').append(html);
        });

        // Handle removing floor plan rows
        $(document).off('click', '.remove-floor-plan').on('click', '.remove-floor-plan', function(e) {
            e.preventDefault();
            var row = $(this).data('row');
            $('#floor-plan-row-' + row).remove();
        });
    });
</script>
@endonce