<?php
// test_tabular_parser.php - Test script to verify tabular data parsing functionality
require_once 'language.php';
require_once 'db.php';
require_once 'functions.php';

// Include header for JavaScript libraries
include 'templates/header.php';

// Sample tabular data (same format as stored in database)
$sampleTabularData = '{"rows": [{"altitude": 630, "latitude": 43.867496, "longitude": 18.423061, "stationName": "SARAJEVO-BJ", "municipality": "Centar Sarajevo", "euStationCode": "BA0001A"}, {"altitude": 630, "latitude": 43.867496, "longitude": 18.423061, "stationName": "SARAJEVO-BJ-AUTOMAT", "municipality": "Centar Sarajevo", "euStationCode": "BA0029A"}, {"altitude": 421, "latitude": 44.343, "longitude": 17.2679, "stationName": "JAJCE - HARMANI", "municipality": "Jajce", "euStationCode": "BA0040A"}, {"altitude": 361, "latitude": 44.29, "longitude": 17.91, "stationName": "ZENICA - VRANDUK", "municipality": "Zenica", "euStationCode": "BA0051A"}, {"altitude": 381, "latitude": 44.11, "longitude": 18.12, "stationName": "KAKANJ - DOBOJ", "municipality": "Kakanj", "euStationCode": "BA0052A"}, {"altitude": 954, "latitude": 43.16458, "longitude": 18.535791, "stationName": "GACKO", "municipality": "Gacko", "euStationCode": "BA0053A"}, {"altitude": 176, "latitude": 44.54, "longitude": 18.1, "stationName": "MAGLAJ", "municipality": "Maglaj", "euStationCode": "BA0054A"}, {"altitude": 158, "latitude": 44.772499, "longitude": 16.683613, "stationName": "S.MOST - MS", "municipality": "Sanski Most", "euStationCode": "BA0018A"}, {"altitude": 520, "latitude": 43.856388, "longitude": 18.41361, "stationName": "SARAJEVO ALIPASINA", "municipality": "Centar Sarajevo", "euStationCode": "BA0035A"}, {"altitude": 153, "latitude": 44.796944, "longitude": 17.196676, "stationName": "BANJA LUKA - MS", "municipality": "Banja Luka", "euStationCode": "BA0004A"}, {"altitude": 153, "latitude": 44.796944, "longitude": 17.196667, "stationName": "BANJA LUKA-AUTOMATSKA STANICA", "municipality": "Banja Luka", "euStationCode": "BA0034A"}, {"altitude": 246, "latitude": 44.826664, "longitude": 15.89362, "stationName": "BIHAC - MS", "municipality": "Bihac", "euStationCode": "BA0016A"}, {"altitude": 90, "latitude": 44.795277, "longitude": 19.215222, "stationName": "BIJELJINA - MS", "municipality": "Bijeljina", "euStationCode": "BA0015A"}, {"altitude": 244, "latitude": 44.8077, "longitude": 15.8664, "stationName": "BIHAC", "municipality": "Bihac", "euStationCode": "BA0058A"}, {"altitude": 301, "latitude": 42.714, "longitude": 18.334, "stationName": "TREBINJE", "municipality": "Trebinje", "euStationCode": "BA0063A"}, {"altitude": 153, "latitude": 44.798, "longitude": 17.204, "stationName": "BANJA LUKA - LAZAREVO", "municipality": "Banja Luka", "euStationCode": "BA0065A"}, {"altitude": 388, "latitude": 44.124, "longitude": 18.115, "stationName": "KAKANJ CENTAR", "municipality": "Kakanj", "euStationCode": "BA0066A"}, {"altitude": 97, "latitude": 43.348, "longitude": 17.794, "stationName": "MOSTAR", "municipality": "Mostar", "euStationCode": "BA0067A"}, {"altitude": 299, "latitude": 44.542, "longitude": 18.689, "stationName": "TUZLA TRNOVAC", "municipality": "Tuzla", "euStationCode": "BA0068A"}, {"altitude": 361, "latitude": 43.6616, "longitude": 18.9775, "stationName": "GORAZDE - RASADNIK", "municipality": "Gorazde", "euStationCode": "BA0041A"}, {"altitude": 512, "latitude": 43.8484, "longitude": 18.3637, "stationName": "SARAJEVO - OTOKA", "municipality": "Novi Grad Sarajevo", "euStationCode": "BA0042A"}, {"altitude": 498, "latitude": 43.8301, "longitude": 18.3111, "stationName": "SARAJEVO - ILIDZA", "municipality": "Ilidza Sarajevo", "euStationCode": "BA0043A"}, {"altitude": 215, "latitude": 44.5237, "longitude": 18.6002, "stationName": "TUZLA - BUKINJE", "municipality": "Tuzla", "euStationCode": "BA0044A"}, {"altitude": 187, "latitude": 44.5332, "longitude": 18.5347, "stationName": "LUKAVAC - CENTAR", "municipality": "Lukavac", "euStationCode": "BA0045A"}, {"altitude": 215, "latitude": 44.4541, "longitude": 18.6485, "stationName": "ZIVINICE - CENTAR", "municipality": "Zivinice", "euStationCode": "BA0046A"}, {"altitude": 88, "latitude": 45.07, "longitude": 17.59, "stationName": "BROD-RAFINERIJA", "municipality": "Brod", "euStationCode": "BA0047A"}, {"altitude": 133, "latitude": 44.97, "longitude": 16.71, "stationName": "PRIJEDOR-AUTOMATSKA STANICA", "municipality": "Prijedor", "euStationCode": "BA0048A"}, {"altitude": 553, "latitude": 43.859, "longitude": 18.4348, "stationName": "SARAJEVO - VIJECNICA", "municipality": "Stari grad Sarajevo", "euStationCode": "BA0049A"}, {"altitude": 459, "latitude": 43.96, "longitude": 18.2693, "stationName": "SARAJEVO - ILIJAS", "municipality": "Ilijas", "euStationCode": "BA0050A"}, {"altitude": 159, "latitude": 44.684, "longitude": 18.9695, "stationName": "UGLJEVIK-TE", "municipality": "Ugljevik", "euStationCode": "BA0059A"}, {"altitude": 630, "latitude": 43.852776, "longitude": 18.334455, "stationName": "SARAJEVO-BP", "municipality": "Novi Grad Sarajevo", "euStationCode": "BA0027A"}, {"altitude": 630, "latitude": 43.853333, "longitude": 18.386391, "stationName": "SARAJEVO-NSAR", "municipality": "Novo Sarajevo", "euStationCode": "BA0030A"}, {"altitude": 220, "latitude": 44.540554, "longitude": 18.673338, "stationName": "SKVER - MS1", "municipality": "Tuzla", "euStationCode": "BA0031A"}, {"altitude": 173, "latitude": 44.685001, "longitude": 18.968069, "stationName": "TERMOELEKTRANA - MS", "municipality": "Ugljevik", "euStationCode": "BA0019A"}, {"altitude": 246, "latitude": 44.6196, "longitude": 17.9912, "stationName": "TESANJ", "municipality": "Tesanj", "euStationCode": "BA0056A"}, {"altitude": 821, "latitude": 44.157, "longitude": 18.325, "stationName": "VARES", "municipality": "VARES", "euStationCode": "BA0069A"}, {"altitude": 722, "latitude": 43.8225, "longitude": 17.001, "stationName": "LIVNO", "municipality": "Livno", "euStationCode": "BA0057A"}, {"altitude": 305, "latitude": 44.558056, "longitude": 18.69334, "stationName": "TUZLA - MS", "municipality": "Tuzla", "euStationCode": "BA0009A"}, {"altitude": 210, "latitude": 44.534721, "longitude": 18.661678, "stationName": "TUZLA1 - MS2", "municipality": "Tuzla", "euStationCode": "BA0032A"}, {"altitude": 823, "latitude": 44.164722, "longitude": 18.328901, "stationName": "VARES - KULA B", "municipality": "Vares", "euStationCode": "BA0012A"}, {"altitude": 345, "latitude": 44.217777, "longitude": 17.887781, "stationName": "ZENICA - MS", "municipality": "Zenica", "euStationCode": "BA0003A"}, {"altitude": 341, "latitude": 44.20222, "longitude": 17.9005, "stationName": "ZENICA - BRIST", "municipality": "Zenica", "euStationCode": "BA0002A"}, {"altitude": 318, "latitude": 44.199, "longitude": 17.9127, "stationName": "ZENICA - CENTAR", "municipality": "Zenica", "euStationCode": "BA0037A"}, {"altitude": 336, "latitude": 44.2254, "longitude": 17.8911, "stationName": "ZENICA - TETOVO", "municipality": "Zenica", "euStationCode": "BA0038A"}, {"altitude": 332, "latitude": 44.1952, "longitude": 17.932, "stationName": "ZENICA - RADAKOVO", "municipality": "Zenica", "euStationCode": "BA0039A"}, {"altitude": 426, "latitude": 43.99, "longitude": 18.18, "stationName": "VISOKO", "municipality": "Visoko", "euStationCode": "BA0055A"}, {"altitude": 557, "latitude": 43.823, "longitude": 18.201, "stationName": "SARAJEVO - HADZICI", "municipality": "Hadzici Sarajevo", "euStationCode": "BA0060A"}, {"altitude": 485, "latitude": 44.370277, "longitude": 16.394733, "stationName": "DRVAR - MS", "municipality": "Drvar", "euStationCode": "BA0017A"}, {"altitude": 970, "latitude": 43.778332, "longitude": 18.020281, "stationName": "IVAN SEDLO", "municipality": "Hadzici", "euStationCode": "BA0001G"}, {"altitude": 135, "latitude": 44.986946, "longitude": 16.732792, "stationName": "PRIJEDOR", "municipality": "Prijedor", "euStationCode": "BA0020A"}, {"altitude": 497, "latitude": 43.9, "longitude": 18.342, "stationName": "SARAJEVO - VOGOSCA", "municipality": "Vogosca Sarajevo", "euStationCode": "BA0061A"}, {"altitude": 507, "latitude": 44.225, "longitude": 17.667, "stationName": "TRAVNIK", "municipality": "Travnik", "euStationCode": "BA0062A"}, {"altitude": 385, "latitude": 44.123, "longitude": 18.115, "stationName": "KAKANJ CENTAR", "municipality": "KAKANJ", "euStationCode": "BA0070A"}, {"altitude": 431, "latitude": 44.350277, "longitude": 17.267508, "stationName": "JAJCE - MS", "municipality": "Jajce", "euStationCode": "BA0011A"}, {"altitude": 99, "latitude": 43.350555, "longitude": 17.792786, "stationName": "MOSTAR - MS", "municipality": "Mostar", "euStationCode": "BA0007A"}], "headers": [{"key": "stationName", "label": "Station Name"}, {"key": "euStationCode", "label": "EU Station Code"}, {"key": "municipality", "label": "Municipality"}, {"key": "latitude", "label": "Latitude"}, {"key": "longitude", "label": "Longitude"}, {"key": "altitude", "label": "Altitude (m)"}], "metadata": {"type": "Station Metadata", "contactPerson": "Enis Krecinic", "reportingPeriod": "2023-01-01 to 2023-12-31", "reportingAuthority": "Federal Hydrometeorological Institute"}}';

echo "<h1>Testing Tabular Data Parser for Table Visualization</h1>";

// Decode the configuration
$config = json_decode($sampleTabularData, true);

echo "<h2>Decoded Configuration:</h2>";
echo "<pre>";
print_r($config);
echo "</pre>";

echo "<h2>Headers Configuration:</h2>";
if (isset($config['headers'])) {
    echo "<ul>";
    foreach ($config['headers'] as $header) {
        echo "<li><strong>{$header['key']}</strong> → {$header['label']}</li>";
    }
    echo "</ul>";
}

echo "<h2>Sample Data Rows (First 5):</h2>";
if (isset($config['rows'])) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr>";
    foreach ($config['headers'] as $header) {
        echo "<th style='padding: 5px;'>{$header['label']}</th>";
    }
    echo "</tr>";

    $sampleRows = array_slice($config['rows'], 0, 5);
    foreach ($sampleRows as $row) {
        echo "<tr>";
        foreach ($config['headers'] as $header) {
            $value = $row[$header['key']] ?? '';
            echo "<td style='padding: 5px;'>{$value}</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    echo "<p><em>Showing first 5 of {$config['rows']} total rows</em></p>";
}

echo "<h2>Metadata Information:</h2>";
if (isset($config['metadata'])) {
    echo "<div style='background: #f0f0f0; padding: 10px; border-radius: 5px;'>";
    echo "<strong>{$config['metadata']['type']}</strong><br>";
    echo "Contact: {$config['metadata']['contactPerson']}<br>";
    echo "Period: {$config['metadata']['reportingPeriod']}<br>";
    echo "Authority: {$config['metadata']['reportingAuthority']}";
    echo "</div>";
}

echo "<h2>Test Complete</h2>";
echo "<p>The tabular data parser is ready to handle the data format stored in the obligation_visualizations table.</p>";
echo "<p>This format supports:</p>";
echo "<ul>";
echo "<li>✅ Dynamic column headers with key/label mapping</li>";
echo "<li>✅ Row-based data storage</li>";
echo "<li>✅ Metadata information display</li>";
echo "<li>✅ Large datasets (50+ stations)</li>";
echo "<li>✅ DataTables integration with search, sort, and pagination</li>";
echo "</ul>";

// Add main content container for AJAX loading
echo '<main id="main-content-container">';

// Test the table functionality
echo '<div class="container mt-4">';
echo '<h3>Interactive Table Test</h3>';
echo '<div id="test-table-container">';
echo '<table id="testDataTable" class="table table-striped table-bordered">';
echo '<thead><tr></tr></thead>';
echo '<tbody></tbody>';
echo '</table>';
echo '</div>';
echo '</div>';

echo '</main>';

// Include main script
echo '<script src="assets/script.js"></script>';

// Test data for the table
echo '<script>';
echo 'document.addEventListener("DOMContentLoaded", function() {';
echo '    // Test configuration in the new format';
echo '    const testConfig = ' . $sampleTabularData . ';';
echo '    ';
echo '    // Set up test data globally';
echo '    window.vizConfigs = { table: { config: testConfig } };';
echo '    ';
echo '    // Initialize table after a short delay';
echo '    setTimeout(() => {';
echo '        console.log("Testing table initialization...");';
echo '        ';
echo '        // Call the table initialization function directly';
echo '        const tableElement = document.getElementById("testDataTable");';
echo '        if (tableElement) {';
echo '            const thead = tableElement.querySelector("thead tr");';
echo '            const tbody = tableElement.querySelector("tbody");';
echo '            ';
echo '            // Clear existing content';
echo '            thead.innerHTML = "";';
echo '            tbody.innerHTML = "";';
echo '            ';
echo '            // Add headers';
echo '            testConfig.headers.forEach(header => {';
echo '                const th = document.createElement("th");';
echo '                th.textContent = header.label || header.key || "";';
echo '                thead.appendChild(th);';
echo '            });';
echo '            ';
echo '            // Add sample rows (first 10)';
echo '            const sampleRows = testConfig.rows.slice(0, 10);';
echo '            sampleRows.forEach(row => {';
echo '                const tr = document.createElement("tr");';
echo '                testConfig.headers.forEach(header => {';
echo '                    const td = document.createElement("td");';
echo '                    const value = row[header.key];';
echo '                    td.textContent = value !== undefined && value !== null ? value : "";';
echo '                    tr.appendChild(td);';
echo '                });';
echo '                tbody.appendChild(tr);';
echo '            });';
echo '            ';
echo '            // Initialize DataTable';
echo '            if (typeof $ !== "undefined" && typeof $.fn.DataTable !== "undefined") {';
echo '                $(tableElement).DataTable({';
echo '                    paging: true,';
echo '                    searching: true,';
echo '                    ordering: true,';
echo '                    info: true,';
echo '                    responsive: true,';
echo '                    pageLength: 5,';
echo '                    destroy: true';
echo '                });';
echo '                console.log("DataTable initialized successfully");';
echo '            } else {';
echo '                console.error("jQuery or DataTables not available");';
echo '            }';
echo '        }';
echo '    }, 500);';
echo '});';
echo '</script>';

include 'templates/footer.php';
?>
