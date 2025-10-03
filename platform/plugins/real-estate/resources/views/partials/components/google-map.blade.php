<script>
"use strict";

function initMap() {
    // Get the location input by ID (assumed to be 'location')
    var input = document.getElementById('location');
    if (!input) {
        console.warn("Location input #location not found.");
        return;
    }

    // Find associated lat and long fields by NAME (not ID!)
    var latInput = document.querySelector("input[name='lat']");
    var longInput = document.querySelector("input[name='long']");

    if (!latInput || !longInput) {
        console.error("Required hidden inputs not found: <input name='lat'> or <input name='long'>");
        // You can add fallbacks or throw UI warning here
        return;
    }

    // Initialize map
    var map = new google.maps.Map(document.getElementById('map'), {
        center: { lat: 25.2048, lng: 55.2708 }, // Default to Dubai
        zoom: 10,
        mapTypeId: 'roadmap'
    });

    var searchBox = new google.maps.places.SearchBox(input);

    // Bias search results to current map bounds
    map.addListener('bounds_changed', function () {
        searchBox.setBounds(map.getBounds());
    });

    var markers = [];

    searchBox.addListener('places_changed', function () {
        var places = searchBox.getPlaces();

        if (places.length === 0) return;

        // Clear old markers
        markers.forEach(function (marker) {
            marker.setMap(null);
        });
        markers = [];

        var bounds = new google.maps.LatLngBounds();

        places.forEach(function (place) {
            if (!place.geometry) {
                console.log("No geometry for place:", place);
                return;
            }

            // Add marker
            var marker = new google.maps.Marker({
                map: map,
                title: place.name,
                position: place.geometry.location
            });
            markers.push(marker);

            // Expand map bounds
            if (place.geometry.viewport) {
                bounds.union(place.geometry.viewport);
            } else {
                bounds.extend(place.geometry.location);
            }

            // ✅ SET LAT AND LONG VALUES
            latInput.value = place.geometry.location.lat();
            longInput.value = place.geometry.location.lng();

            // Optional: debug
            console.log("📍 Location set:", {
                address: input.value,
                lat: latInput.value,
                long: longInput.value
            });
        });

        map.fitBounds(bounds);
    });

    // Optional: If editing, show saved location pin
    if (latInput.value && longInput.value) {
        var lat = parseFloat(latInput.value);
        var lng = parseFloat(longInput.value);

        if (!isNaN(lat) && !isNaN(lng)) {
            var position = new google.maps.LatLng(lat, lng);
            map.setCenter(position);
            map.setZoom(15);
            new google.maps.Marker({
                map: map,
                position: position
            });
        }
    }
}
</script>

<script async defer
    src="https://maps.googleapis.com/maps/api/js?key={{ urlencode(setting('google_map_api_key')) }}&libraries=places&callback=initMap">
</script>