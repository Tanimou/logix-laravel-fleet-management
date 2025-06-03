<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Filament\Support\Facades\FilamentView;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register custom head content for Google Maps radius circles
        FilamentView::registerRenderHook(
            'panels::head.end',
            fn (): string => Blade::render('
                <style>
                    /* Custom styling for Google Maps radius circles */
                    .filament-google-maps-field {
                        border-radius: 8px;
                        overflow: hidden;
                        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
                        position: relative;
                    }
                    
                    .parking-zone-map .radius-circle {
                        stroke: #10b981;
                        fill: rgba(16, 185, 129, 0.15);
                    }
                    
                    .working-zone-map .radius-circle {
                        stroke: #f59e0b;
                        fill: rgba(245, 158, 11, 0.15);
                    }
                </style>
            ')
        );

        FilamentView::registerRenderHook(
            'panels::body.end',
            fn (): string => Blade::render('
                <script>
                    (function() {
                        let initialized = false;
                        
                        function initRadiusCircles() {
                            if (initialized) return;
                            
                            // Wait for Google Maps to be available
                            if (!window.google || !window.google.maps) {
                                setTimeout(initRadiusCircles, 500);
                                return;
                            }
                            
                            initialized = true;
                            console.log("Initializing radius circles...");
                            
                            function setupRadiusCircle(mapElement) {
                                if (mapElement.dataset.radiusInitialized) return;
                                mapElement.dataset.radiusInitialized = "true";
                                
                                console.log("Setting up radius circle for:", mapElement);
                                
                                let map = null;
                                let radiusCircle = null;
                                let checkInterval;
                                
                                // Function to find the map instance
                                function findMapInstance() {
                                    // Check Alpine.js data
                                    if (mapElement._x_dataStack && mapElement._x_dataStack[0]) {
                                        const alpineData = mapElement._x_dataStack[0];
                                        if (alpineData.map) {
                                            return alpineData.map;
                                        }
                                    }
                                    
                                    // Check for map in the DOM
                                    const mapDiv = mapElement.querySelector(".gm-style");
                                    if (mapDiv && mapDiv.parentElement && mapDiv.parentElement._map) {
                                        return mapDiv.parentElement._map;
                                    }
                                    
                                    return null;
                                }
                                
                                function initializeCircle() {
                                    map = findMapInstance();
                                    if (!map) {
                                        if (checkInterval) clearInterval(checkInterval);
                                        checkInterval = setInterval(() => {
                                            map = findMapInstance();
                                            if (map) {
                                                clearInterval(checkInterval);
                                                setupCircleLogic();
                                            }
                                        }, 500);
                                        return;
                                    }
                                    setupCircleLogic();
                                }
                                
                                function setupCircleLogic() {
                                    console.log("Map found, setting up circle logic");
                                    
                                    const form = mapElement.closest("form");
                                    if (!form) {
                                        console.error("Form not found");
                                        return;
                                    }
                                    
                                    function getFieldValue(fieldName) {
                                        const field = form.querySelector(`input[name="${fieldName}"]`);
                                        return field ? parseFloat(field.value) || 0 : 0;
                                    }
                                    
                                    function updateCircle() {
                                        const latitude = getFieldValue("latitude");
                                        const longitude = getFieldValue("longitude");
                                        const radius = getFieldValue("radius");
                                        
                                        console.log("Updating circle:", { latitude, longitude, radius });
                                        
                                        if (latitude && longitude && radius > 0) {
                                            const center = new google.maps.LatLng(latitude, longitude);
                                            
                                            // Remove existing circle
                                            if (radiusCircle) {
                                                radiusCircle.setMap(null);
                                            }
                                            
                                            // Determine colors based on zone type
                                            const isWorkingZone = mapElement.classList.contains("working-zone-map");
                                            const strokeColor = isWorkingZone ? "#F59E0B" : "#10B981";
                                            const fillColor = isWorkingZone ? "#F59E0B" : "#10B981";
                                            
                                            // Create new circle
                                            radiusCircle = new google.maps.Circle({
                                                strokeColor: strokeColor,
                                                strokeOpacity: 0.8,
                                                strokeWeight: 2,
                                                fillColor: fillColor,
                                                fillOpacity: 0.15,
                                                map: map,
                                                center: center,
                                                radius: radius,
                                                clickable: false,
                                                editable: false
                                            });
                                            
                                            console.log("Circle created successfully");
                                            
                                            // Fit map to show circle
                                            const bounds = radiusCircle.getBounds();
                                            if (bounds) {
                                                map.fitBounds(bounds);
                                                setTimeout(() => {
                                                    if (map.getZoom() > 16) {
                                                        map.setZoom(16);
                                                    }
                                                }, 100);
                                            }
                                        } else if (radiusCircle) {
                                            radiusCircle.setMap(null);
                                            radiusCircle = null;
                                        }
                                    }
                                    
                                    // Add event listeners
                                    ["latitude", "longitude", "radius"].forEach(fieldName => {
                                        const field = form.querySelector(`input[name="${fieldName}"]`);
                                        if (field) {
                                            field.addEventListener("input", updateCircle);
                                            field.addEventListener("change", updateCircle);
                                            console.log("Added listener to:", fieldName);
                                        }
                                    });
                                    
                                    // Initial update after a delay
                                    setTimeout(updateCircle, 1000);
                                    
                                    // Map click handler
                                    map.addListener("click", function(event) {
                                        const latField = form.querySelector("input[name=\\"latitude\\"]");
                                        const lngField = form.querySelector("input[name=\\"longitude\\"]");
                                        
                                        if (latField && lngField) {
                                            latField.value = event.latLng.lat().toFixed(8);
                                            lngField.value = event.latLng.lng().toFixed(8);
                                            
                                            // Trigger events
                                            latField.dispatchEvent(new Event("input", { bubbles: true }));
                                            lngField.dispatchEvent(new Event("input", { bubbles: true }));
                                            
                                            setTimeout(updateCircle, 100);
                                        }
                                    });
                                }
                                
                                // Start initialization
                                setTimeout(initializeCircle, 1000);
                            }
                            
                            function scanForMaps() {
                                const mapElements = document.querySelectorAll(".parking-zone-map, .working-zone-map");
                                console.log("Found map elements:", mapElements.length);
                                mapElements.forEach(setupRadiusCircle);
                            }
                            
                            // Initial scan
                            scanForMaps();
                            
                            // Observe DOM changes for new maps
                            const observer = new MutationObserver(function(mutations) {
                                mutations.forEach(function(mutation) {
                                    if (mutation.addedNodes.length > 0) {
                                        setTimeout(scanForMaps, 500);
                                    }
                                });
                            });
                            
                            observer.observe(document.body, {
                                childList: true,
                                subtree: true
                            });
                            
                            // Livewire integration
                            if (window.Livewire) {
                                Livewire.hook("message.processed", () => {
                                    setTimeout(scanForMaps, 500);
                                });
                            }
                        }
                        
                        // Initialize when DOM is ready
                        if (document.readyState === "loading") {
                            document.addEventListener("DOMContentLoaded", initRadiusCircles);
                        } else {
                            initRadiusCircles();
                        }
                    })();
                </script>
            ')
        );
    }
}
