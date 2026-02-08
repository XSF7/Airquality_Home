<?php
// Air Quality Data Provider (DHT + MQ135)
header('Content-Type: application/json');
error_reporting(E_ALL);

// Read from symlinked CSV file
$csv = 'office_climate.csv';
$esp32_user = 'admin';
$esp32_pass = 'esp32secure';
$dht_url = 'http://10.1.1.61/data.json';
$mq135_url = 'http://10.1.1.60/data.json';

// Initialize arrays
$ts = $temp = $humid = $air_index = $gas_alerts = $status = [];

// Helper for timestamp filtering
function ts($s) { return strtotime($s); }
$now = time();
$day = $now - (24*3600);
$week = $now - (7*24*3600);
$month = $now - (30*24*3600);

// Read CSV log
if (file_exists($csv) && is_readable($csv)) {
    if (($f = fopen($csv, "r")) !== false) {
        $header = fgetcsv($f); // Skip header
        while (($row = fgetcsv($f)) !== false) {
            if (count($row) >= 5) {
                $ts[] = $row[0];
                $temp[] = $row[2] !== 'null' ? floatval($row[2]) : null;
                $humid[] = $row[3] !== 'null' ? floatval($row[3]) : null;
                $air_index[] = $row[4] !== 'null' ? floatval($row[4]) : null;
                $gas_alerts[] = $row[5] !== 'null' ? ($row[5] === 'true') : false;
                $status[] = $row[6] ?? 'Unknown';
            }
        }
        fclose($f);
    }
}

// Fetch current data from DHT sensor
$current_dht = null;
$ch = curl_init($dht_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, "$esp32_user:$esp32_pass");
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$response = curl_exec($ch);
curl_close($ch);
if ($response) {
    $current_dht = json_decode($response, true);
}

// Fetch current data from MQ135 sensor WITH AUTH
$current_mq135 = null;
$ch = curl_init($mq135_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, "$esp32_user:$esp32_pass");  // Added auth
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$response = curl_exec($ch);
curl_close($ch);
if ($response) {
    $current_mq135 = json_decode($response, true);
}

// Combine current readings
$current = [
    'dht' => $current_dht,
    'mq135' => $current_mq135,
    'temperature' => $current_dht['temperature'] ?? null,
    'humidity' => $current_dht['humidity'] ?? null,
    'air_index' => $current_mq135['air_index'] ?? null,
    'gas_alert' => $current_mq135['gas_alert'] ?? false,
    'status' => $current_mq135['status'] ?? 'Unknown',
    'timestamp' => $current_mq135['timestamp'] ?? ($current_dht['timestamp'] ?? null)
];

// Safety check
if (empty($ts)) {
    echo json_encode([
        "24h" => ["ts" => [], "temp" => [], "humid" => [], "air_index" => [], "gas_alerts" => []],
        "7d" => ["ts" => [], "temp" => [], "humid" => [], "air_index" => [], "gas_alerts" => []],
        "30d" => ["ts" => [], "temp" => [], "humid" => [], "air_index" => [], "gas_alerts" => []],
        "current" => $current,
        "error" => "No historical data available"
    ], JSON_PRETTY_PRINT);
    exit;
}

// Filtering function
function range_filter($minTS, $tsArr, ...$dataSets){
    $out = [];
    foreach ($tsArr as $k=>$t){
        if (ts($t) >= $minTS){
            $out[0][] = $t;
            foreach ($dataSets as $i => $arr) {
                $out[$i+1][] = $arr[$k] ?? null;
            }
        }
    }
    return $out;
}

// 24 Hours
list($ts24, $temp24, $humid24, $air24, $alerts24) = range_filter($day, $ts, $temp, $humid, $air_index, $gas_alerts);

// 7 Days
list($ts7, $temp7, $humid7, $air7, $alerts7) = range_filter($week, $ts, $temp, $humid, $air_index, $gas_alerts);

// 30 Days
list($ts30, $temp30, $humid30, $air30, $alerts30) = range_filter($month, $ts, $temp, $humid, $air_index, $gas_alerts);

// Output JSON
echo json_encode([
    "24h" => [
        "ts" => $ts24, "temp" => $temp24, "humid" => $humid24, 
        "air_index" => $air24, "gas_alerts" => $alerts24
    ],
    "7d" => [
        "ts" => $ts7, "temp" => $temp7, "humid" => $humid7, 
        "air_index" => $air7, "gas_alerts" => $alerts7
    ],
    "30d" => [
        "ts" => $ts30, "temp" => $temp30, "humid" => $humid30, 
        "air_index" => $air30, "gas_alerts" => $alerts30
    ],
    "current" => $current
], JSON_PRETTY_PRINT);
