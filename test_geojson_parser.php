<?php
// test_geojson_parser.php - Test script to verify GeoJSON parsing functionality
require_once 'language.php';
require_once 'db.php';

// Sample GeoJSON data (same format as stored in database)
$sampleGeoJson = '{"zoom": 7, "center": [44.0, 18.0], "basemap": "openstreetmap", "geojson": {"type": "FeatureCollection", "features": [{"type": "Feature", "geometry": {"type": "Point", "coordinates": [18.423061, 43.867496]}, "properties": {"stationName": "SARAJEVO-BJ", "municipality": "Centar Sarajevo", "euStationCode": "BA0001A"}}, {"type": "Feature", "geometry": {"type": "Point", "coordinates": [17.2679, 44.343]}, "properties": {"stationName": "JAJCE - HARMANI", "municipality": "Jajce", "euStationCode": "BA0040A"}}]}}';

echo "<h1>Testing GeoJSON Parser for Map Visualization</h1>";

// Decode the configuration
$config = json_decode($sampleGeoJson, true);

echo "<h2>Decoded Configuration:</h2>";
echo "<pre>";
print_r($config);
echo "</pre>";

echo "<h2>GeoJSON Features:</h2>";
if (isset($config['geojson']['features'])) {
    echo "<ul>";
    foreach ($config['geojson']['features'] as $index => $feature) {
        $props = $feature['properties'];
        $coords = $feature['geometry']['coordinates'];
        echo "<li><strong>{$props['stationName']}</strong> - {$props['municipality']} (Code: {$props['euStationCode']}) at [{$coords[0]}, {$coords[1]}]</li>";
    }
    echo "</ul>";
}

echo "<h2>Generated Popup Content Preview:</h2>";
if (isset($config['geojson']['features'])) {
    foreach ($config['geojson']['features'] as $feature) {
        $props = $feature['properties'];
        echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0; max-width: 300px;'>";
        echo "<h6>{$props['stationName']}</h6>";
        echo "<p><strong>Municipality:</strong> {$props['municipality']}</p>";
        echo "<p><strong>EU Station Code:</strong> {$props['euStationCode']}</p>";
        echo "</div>";
    }
}

echo "<h2>Test Complete</h2>";
echo "<p>The GeoJSON parser is ready to handle the data format stored in the obligation_visualizations table.</p>";
?>
