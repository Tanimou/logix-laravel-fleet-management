/**
 * Google Maps Radius Circle for Parking and Working Zones
 * This script adds a reactive circle overlay to show the zone radius
 */

window.initRadiusCircle = function (mapElement) {
    if (!mapElement || !window.google || !window.google.maps) {
        console.log('Google Maps not ready, retrying...');
        setTimeout(() => window.initRadiusCircle(mapElement), 500);
        return;
    }

    console.log('Initializing radius circle for map element:', mapElement);

    let map = null;
    let radiusCircle = null;
    let mapMarker = null;

    // Wait for the map to be initialized
    function waitForMap() {
        const checkMap = () => {
            // Try to find the map instance in the global scope or Alpine data
            if (mapElement._x_dataStack && mapElement._x_dataStack[0]) {
                const alpineData = mapElement._x_dataStack[0];
                if (alpineData.map) {
                    map = alpineData.map;
                    console.log('Found map instance:', map);
                    initializeCircle();
                    return;
                }
            }

            // Fallback: try to find map in global variables
            if (window.filamentGoogleMapsInstances) {
                for (let instance of Object.values(window.filamentGoogleMapsInstances)) {
                    if (instance.map) {
                        map = instance.map;
                        console.log('Found map instance from global:', map);
                        initializeCircle();
                        return;
                    }
                }
            }

            setTimeout(checkMap, 100);
        };
        checkMap();
    }

    function initializeCircle() {
        if (!map) return;

        console.log('Initializing circle on map');

        // Get form data
        const form = mapElement.closest('form');
        if (!form) {
            console.error('Could not find form element');
            return;
        }

        // Function to get field values
        function getFieldValue(fieldName) {
            const field = form.querySelector(`[name="${fieldName}"]`);
            return field ? parseFloat(field.value) || 0 : 0;
        }

        // Function to update circle
        function updateCircle() {
            const latitude = getFieldValue('latitude');
            const longitude = getFieldValue('longitude');
            const radius = getFieldValue('radius');

            console.log('Updating circle:', { latitude, longitude, radius });

            if (latitude && longitude && radius > 0) {
                const center = new google.maps.LatLng(latitude, longitude);

                // Remove existing circle
                if (radiusCircle) {
                    radiusCircle.setMap(null);
                }

                // Determine colors based on zone type
                const isWorkingZone = mapElement.classList.contains('working-zone-map');
                const strokeColor = isWorkingZone ? '#F59E0B' : '#10B981'; // Orange for working, green for parking
                const fillColor = isWorkingZone ? '#F59E0B' : '#10B981';

                // Create new circle
                radiusCircle = new google.maps.Circle({
                    strokeColor: strokeColor,
                    strokeOpacity: 0.8,
                    strokeWeight: 2,
                    fillColor: fillColor,
                    fillOpacity: 0.15,
                    map: map,
                    center: center,
                    radius: radius, // radius in meters
                    clickable: false,
                    editable: false
                });

                console.log('Circle created with radius:', radius, 'and color:', strokeColor);

                // Update map marker if exists
                if (mapMarker) {
                    mapMarker.setPosition(center);
                } else {
                    // Try to find existing marker
                    if (map.markers && map.markers.length > 0) {
                        mapMarker = map.markers[0];
                        mapMarker.setPosition(center);
                    }
                }

                // Adjust map bounds to show the circle
                const bounds = radiusCircle.getBounds();
                if (bounds) {
                    map.fitBounds(bounds);
                    // Add some padding to the bounds
                    const currentZoom = map.getZoom();
                    if (currentZoom > 16) {
                        map.setZoom(16); // Limit maximum zoom
                    }
                }
            } else if (radiusCircle) {
                // Remove circle if no valid data
                radiusCircle.setMap(null);
                radiusCircle = null;
            }
        }

        // Set up event listeners for reactive updates
        function setupFieldListeners() {
            ['latitude', 'longitude', 'radius'].forEach(fieldName => {
                const field = form.querySelector(`[name="${fieldName}"]`);
                if (field) {
                    field.addEventListener('input', updateCircle);
                    field.addEventListener('change', updateCircle);

                    // Also listen for Livewire updates
                    if (window.Livewire) {
                        Livewire.hook('message.processed', updateCircle);
                    }
                }
            });
        }

        // Initial setup
        setupFieldListeners();

        // Initial circle creation with a small delay
        setTimeout(updateCircle, 500);

        // Listen for map clicks to update center
        map.addListener('click', function (event) {
            const latField = form.querySelector('[name="latitude"]');
            const lngField = form.querySelector('[name="longitude"]');

            if (latField && lngField) {
                latField.value = event.latLng.lat().toFixed(8);
                lngField.value = event.latLng.lng().toFixed(8);

                // Trigger input events to update other fields
                latField.dispatchEvent(new Event('input', { bubbles: true }));
                lngField.dispatchEvent(new Event('input', { bubbles: true }));

                updateCircle();
            }
        });
    }

    // Start the initialization
    setTimeout(waitForMap, 100);
};

// Auto-initialize on DOM content loaded
document.addEventListener('DOMContentLoaded', function () {
    // Wait for maps to be ready
    function initializeMapsWithCircles() {
        const mapElements = document.querySelectorAll('.parking-zone-map, .working-zone-map');
        mapElements.forEach(mapElement => {
            if (!mapElement.dataset.circleInitialized) {
                mapElement.dataset.circleInitialized = 'true';
                window.initRadiusCircle(mapElement);
            }
        });
    }

    // Initialize immediately
    initializeMapsWithCircles();

    // Also initialize when Livewire updates the page
    if (window.Livewire) {
        Livewire.hook('message.processed', () => {
            setTimeout(initializeMapsWithCircles, 100);
        });
    }
});
