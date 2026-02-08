<?php require_once 'session.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Office Climate Monitor</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="icon" type="image/png" href="assets/icon.png">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="page">
    <!-- Top Bar -->
    <div class="topbar">
        <div class="brand">
            <img class="brand-icon" src="assets/logo.png" alt="Brand Icon" onerror="this.style.display='none'">
            <div>
                <h1>Office Climate Monitor</h1>
                <p class="subtitle">ESP32-DHT + MQ135 Real-time Monitoring</p>
            </div>
        </div>
        <div class="topbar-right">
            <!-- User info and logout -->
            <div class="status-indicator">
                <span id="statusBadge" class="status-badge">Loading...</span>
                <span id="lastUpdated" class="last-updated">--</span>
            </div>
            <button id="themeToggle" class="theme-btn">🌓 Theme</button>
            <button id="notifyToggle" class="notify-btn" title="Enable notifications">🔔</button>
        </div>
    </div>

    <div class="container">
        <!-- Summary Cards -->
        <div class="summary">
            <div class="stat" id="cardTEMP">
                <h3>🌡 Temperature</h3>
                <div class="val">--</div>
                <div class="unit">°C</div>
                <span id="tempStatus" class="badge badge-good">OK</span>
            </div>
            <div class="stat" id="cardHUMID">
                <h3>💧 Humidity</h3>
                <div class="val">--</div>
                <div class="unit">%</div>
                <span id="humidStatus" class="badge badge-good">OK</span>
            </div>
            <div class="stat" id="cardAQI">
                <h3>💨 Air Quality (MQ135)</h3>
                <div class="val">--</div>
                <div class="unit">Index</div>
                <span id="aqiStatus" class="badge badge-good">Good</span>
            </div>
        </div>

        <!-- Info Bar -->
        <div class="info-bar">
            <div class="info-item">
                <span class="info-label">Data Points (24h)</span>
                <span id="dataPoints24h" class="info-value">--</span>
            </div>
            <div class="info-item">
                <span class="info-label">DHT Sensor</span>
                <span id="deviceIdDHT" class="info-value">--</span>
            </div>
            <div class="info-item">
                <span class="info-label">MQ135 Sensor</span>
                <span id="deviceIdMQ135" class="info-value">--</span>
            </div>
            <div class="info-item">
                <span class="info-label">Gas Alert</span>
                <span id="gasAlert" class="info-value">--</span>
            </div>
        </div>

        <!-- NEW: System Status Section -->
        <div class="card" id="systemStatusCard">
            <div class="card-header">
                <div>
                    <h2>⚙️ System Status</h2>
                    <p class="card-subtitle">ESP32 device health and connectivity</p>
                </div>
            </div>
            
            <div class="system-grid">
                <!-- DHT ESP32 -->
                <div class="system-device">
                    <div class="device-header">
                        <h3>📡 DHT ESP32</h3>
                        <span id="dhtDeviceName" class="device-name">--</span>
                    </div>
                    <div class="system-metrics">
                        <div class="metric">
                            <span class="metric-label">Uptime</span>
                            <span id="dhtUptime" class="metric-value">--</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">Free Heap</span>
                            <span id="dhtHeap" class="metric-value">--</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">WiFi RSSI</span>
                            <span id="dhtRSSI" class="metric-value">--</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">IP Address</span>
                            <span id="dhtIP" class="metric-value">--</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">Last Reset</span>
                            <span id="dhtReset" class="metric-value">--</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">DHT Failures</span>
                            <span id="dhtFailures" class="metric-value">--</span>
                        </div>
                    </div>
                </div>

                <!-- MQ135 ESP32 -->
                <div class="system-device">
                    <div class="device-header">
                        <h3>📡 MQ135 ESP32</h3>
                        <span id="mq135DeviceName" class="device-name">--</span>
                    </div>
                    <div class="system-metrics">
                        <div class="metric">
                            <span class="metric-label">Uptime</span>
                            <span id="mq135Uptime" class="metric-value">--</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">Free Heap</span>
                            <span id="mq135Heap" class="metric-value">--</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">WiFi RSSI</span>
                            <span id="mq135RSSI" class="metric-value">--</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">IP Address</span>
                            <span id="mq135IP" class="metric-value">--</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">Last Reset</span>
                            <span id="mq135Reset" class="metric-value">--</span>
                        </div>
                        <div class="metric">
                            <span class="metric-label">Chip Revision</span>
                            <span id="mq135Chip" class="metric-value">--</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart Card -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h2>📊 Climate History</h2>
                    <p class="card-subtitle">Temperature, humidity & air quality trends</p>
                </div>
                <button id="exportBtn" class="export-btn">📥 Export CSV</button>
            </div>
            
            <div class="tabs">
                <button class="tab-btn active" data-tab="r24">📅 24 Hours</button>
                <button class="tab-btn" data-tab="r7">📊 7 Days</button>
                <button class="tab-btn" data-tab="r30">📈 30 Days</button>
            </div>

            <div class="tab-content active" id="r24">
                <div class="chart-container">
                    <canvas id="climateChart"></canvas>
                </div>
                <div class="stats-summary" id="stats24h"></div>
            </div>
            
            <div class="tab-content" id="r7">
                <div class="chart-container">
                    <canvas id="climateChart7"></canvas>
                </div>
                <div class="stats-summary" id="stats7d"></div>
            </div>
            
            <div class="tab-content" id="r30">
                <div class="chart-container">
                    <canvas id="climateChart30"></canvas>
                </div>
                <div class="stats-summary" id="stats30d"></div>
            </div>
        </div>

        <!-- Air Quality Alert Card -->
        <div class="card" id="alertCard" style="display: none;">
            <div class="card-header">
                <h2>⚠️ Air Quality Alerts</h2>
            </div>
            <div id="alertContent" class="alert-content"></div>
        </div>
    </div>

    <div class="footer">
        🌡️ ESP32 Climate Monitor v1.2 | DHT22 + MQ135 Sensors | Data refreshes every 5 minutes
    </div>
</div>

<script src="assets/chart.js"></script>
<script src="assets/system.js"></script>
</body>
</html>
