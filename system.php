<?php
/**
 * System Status Data Provider
 * Reads ESP32 system metrics from system_status.csv
 */

header('Content-Type: application/json');
error_reporting(E_ALL);

// Read from system status CSV
$csv = 'system_status.csv';

// API credentials
$esp32_user = 'admin';
$esp32_pass = 'esp32secure';

// ESP System endpoints
$dht_system_url = 'http://10.1.1.61/system.json';
$mq135_system_url = 'http://10.1.1.60/system.json';

// Initialize arrays for historical data
$ts = [];
$devices = [];
$uptime = [];
$free_heap = [];
$rssi = [];
$chip_revision = [];
$ip = [];
$active_sessions = [];
$last_reset = [];
$dht_failures = [];

// Helper for timestamp filtering
function ts($s) {
    return strtotime($s);
}

$now = time();
$day = $now - (24*3600);
$week = $now - (7*24*3600);

// Read CSV log
if (file_exists($csv) && is_readable($csv)) {
    if (($f = fopen($csv, 'r')) !== false) {
        $header = fgetcsv($f); // Skip header
        
        while (($row = fgetcsv($f)) !== false) {
            if (count($row) >= 7) {
                $ts[] = $row[0];
                $devices[] = $row[1];
                $uptime[] = $row[2] !== 'null' ? intval($row[2]) : null;
                $free_heap[] = $row[3] !== 'null' ? intval($row[3]) : null;
                $rssi[] = $row[4] !== 'null' ? intval($row[4]) : null;
                $chip_revision[] = $row[5] !== 'null' ? intval($row[5]) : null;
                $ip[] = $row[6] ?? null;
                $active_sessions[] = isset($row[7]) && $row[7] !== 'null' ? intval($row[7]) : null;
                $last_reset[] = $row[8] ?? 'Unknown';
                $dht_failures[] = isset($row[9]) && $row[9] !== 'null' ? intval($row[9]) : 0;
            }
        }
        fclose($f);
    }
}

// Fetch current system data from DHT ESP
$current_dht_system = null;
$ch = curl_init($dht_system_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, "$esp32_user:$esp32_pass");
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$response = curl_exec($ch);
curl_close($ch);
if ($response) {
    $current_dht_system = json_decode($response, true);
}

// Fetch current system data from MQ135 ESP
$current_mq135_system = null;
$ch = curl_init($mq135_system_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, "$esp32_user:$esp32_pass");
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$response = curl_exec($ch);
curl_close($ch);
if ($response) {
    $current_mq135_system = json_decode($response, true);
}

// Get latest readings for each device from CSV
$latest = [
    'dht' => null,
    'mq135' => null
];

// Parse backwards to get most recent
for ($i = count($devices) - 1; $i >= 0; $i--) {
    $device = strtolower($devices[$i]);
    if (strpos($device, 'dht') !== false && $latest['dht'] === null) {
        $latest['dht'] = [
            'timestamp' => $ts[$i],
            'device' => $devices[$i],
            'uptime_s' => $uptime[$i],
            'free_heap' => $free_heap[$i],
            'rssi' => $rssi[$i],
            'chip_revision' => $chip_revision[$i],
            'ip' => $ip[$i],
            'active_sessions' => $active_sessions[$i],
            'last_reset' => $last_reset[$i],
            'dht_failures' => $dht_failures[$i]
        ];
    }
    if (strpos($device, 'mq') !== false && $latest['mq135'] === null) {
        $latest['mq135'] = [
            'timestamp' => $ts[$i],
            'device' => $devices[$i],
            'uptime_s' => $uptime[$i],
            'free_heap' => $free_heap[$i],
            'rssi' => $rssi[$i],
            'chip_revision' => $chip_revision[$i],
            'ip' => $ip[$i],
            'active_sessions' => $active_sessions[$i],
            'last_reset' => $last_reset[$i],
            'dht_failures' => $dht_failures[$i]
        ];
    }
}

// Merge live data with latest CSV data (live data takes precedence)
if ($current_dht_system) {
    $latest['dht'] = array_merge($latest['dht'] ?? [], $current_dht_system);
}
if ($current_mq135_system) {
    $latest['mq135'] = array_merge($latest['mq135'] ?? [], $current_mq135_system);
}

// Filtering function for 24h data
function range_filter($minTS, $tsArr, ...$dataSets) {
    $out = [];
    foreach ($tsArr as $k => $t) {
        if (ts($t) >= $minTS) {
            $out[0][] = $t;
            foreach ($dataSets as $i => $arr) {
                $out[$i+1][] = $arr[$k] ?? null;
            }
        }
    }
    return $out;
}

// 24 Hours data grouped by device
$system_24h = [
    'dht' => ['ts' => [], 'uptime' => [], 'heap' => [], 'rssi' => []],
    'mq135' => ['ts' => [], 'uptime' => [], 'heap' => [], 'rssi' => []]
];

for ($i = 0; $i < count($devices); $i++) {
    if (ts($ts[$i]) >= $day) {
        $device_key = strpos(strtolower($devices[$i]), 'dht') !== false ? 'dht' : 'mq135';
        $system_24h[$device_key]['ts'][] = $ts[$i];
        $system_24h[$device_key]['uptime'][] = $uptime[$i];
        $system_24h[$device_key]['heap'][] = $free_heap[$i];
        $system_24h[$device_key]['rssi'][] = $rssi[$i];
    }
}

// Calculate statistics
$stats = [
    'dht' => [
        'avg_uptime' => !empty($system_24h['dht']['uptime']) ? round(array_sum(array_filter($system_24h['dht']['uptime'])) / count(array_filter($system_24h['dht']['uptime']))) : 0,
        'avg_heap' => !empty($system_24h['dht']['heap']) ? round(array_sum(array_filter($system_24h['dht']['heap'])) / count(array_filter($system_24h['dht']['heap']))) : 0,
        'avg_rssi' => !empty($system_24h['dht']['rssi']) ? round(array_sum(array_filter($system_24h['dht']['rssi'])) / count(array_filter($system_24h['dht']['rssi']))) : 0,
        'data_points' => count($system_24h['dht']['ts'])
    ],
    'mq135' => [
        'avg_uptime' => !empty($system_24h['mq135']['uptime']) ? round(array_sum(array_filter($system_24h['mq135']['uptime'])) / count(array_filter($system_24h['mq135']['uptime']))) : 0,
        'avg_heap' => !empty($system_24h['mq135']['heap']) ? round(array_sum(array_filter($system_24h['mq135']['heap'])) / count(array_filter($system_24h['mq135']['heap']))) : 0,
        'avg_rssi' => !empty($system_24h['mq135']['rssi']) ? round(array_sum(array_filter($system_24h['mq135']['rssi'])) / count(array_filter($system_24h['mq135']['rssi']))) : 0,
        'data_points' => count($system_24h['mq135']['ts'])
    ]
];

// Output JSON
echo json_encode([
    'current' => $latest,
    '24h' => $system_24h,
    'stats' => $stats,
    'error' => empty($ts) ? 'No system data available' : null
], JSON_PRETTY_PRINT);
?>
