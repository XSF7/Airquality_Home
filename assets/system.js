// system.js - ESP32 System Status Handler

let systemData = null;

// Format uptime in human-readable format
function formatUptime(seconds) {
    if (!seconds || seconds === 'null') return 'N/A';
    
    const days = Math.floor(seconds / 86400);
    const hours = Math.floor((seconds % 86400) / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    
    if (days > 0) {
        return `${days}d ${hours}h ${minutes}m`;
    } else if (hours > 0) {
        return `${hours}h ${minutes}m`;
    } else {
        return `${minutes}m`;
    }
}

// Format bytes to KB
function formatBytes(bytes) {
    if (!bytes || bytes === 'null') return 'N/A';
    return `${(bytes / 1024).toFixed(1)} KB`;
}

// Get WiFi signal quality
function getRSSIQuality(rssi) {
    if (!rssi || rssi === 'null') return { text: 'N/A', class: '' };
    
    if (rssi >= -50) return { text: `${rssi} dBm (Excellent)`, class: 'good' };
    if (rssi >= -60) return { text: `${rssi} dBm (Good)`, class: 'good' };
    if (rssi >= -70) return { text: `${rssi} dBm (Fair)`, class: 'warn' };
    return { text: `${rssi} dBm (Weak)`, class: 'bad' };
}

// Update system status display
function updateSystemStatus(data) {
    if (!data || !data.current) return;
    
    systemData = data;
    const { dht, mq135 } = data.current;
    
    // Update DHT ESP32
    if (dht) {
        document.getElementById('dhtDeviceName').textContent = dht.device || 'ESP32-DHT';
        document.getElementById('dhtUptime').textContent = formatUptime(dht.uptime_s);
        document.getElementById('dhtHeap').textContent = formatBytes(dht.free_heap);
        
        const rssiInfo = getRSSIQuality(dht.rssi);
        const rssiEl = document.getElementById('dhtRSSI');
        rssiEl.textContent = rssiInfo.text;
        rssiEl.className = 'metric-value ' + rssiInfo.class;
        
        document.getElementById('dhtIP').textContent = dht.ip || 'N/A';
        document.getElementById('dhtReset').textContent = dht.last_reset || 'Unknown';
        
        const failures = dht.dht_failures || 0;
        const failEl = document.getElementById('dhtFailures');
        failEl.textContent = failures;
        failEl.className = 'metric-value ' + (failures > 0 ? 'warn' : 'good');
    }
    
    // Update MQ135 ESP32
    if (mq135) {
        document.getElementById('mq135DeviceName').textContent = mq135.device || 'ESP32-MQ135';
        document.getElementById('mq135Uptime').textContent = formatUptime(mq135.uptime_s);
        document.getElementById('mq135Heap').textContent = formatBytes(mq135.free_heap);
        
        const rssiInfo = getRSSIQuality(mq135.rssi);
        const rssiEl = document.getElementById('mq135RSSI');
        rssiEl.textContent = rssiInfo.text;
        rssiEl.className = 'metric-value ' + rssiInfo.class;
        
        document.getElementById('mq135IP').textContent = mq135.ip || 'N/A';
        document.getElementById('mq135Reset').textContent = mq135.last_reset || 'Unknown';
        document.getElementById('mq135Chip').textContent = mq135.chip_revision 
            ? `Rev ${mq135.chip_revision}` 
            : 'N/A';
    }
}

// Fetch system status from PHP endpoint
async function fetchSystemStatus() {
    try {
        const response = await fetch('system.php');
        if (!response.ok) {
            throw new Error('System data fetch failed');
        }
        
        const data = await response.json();
        
        if (data.error) {
            console.warn('System data error:', data.error);
            return;
        }
        
        updateSystemStatus(data);
    } catch (error) {
        console.error('Error fetching system status:', error);
    }
}

// Initialize system status monitoring
function initSystemStatus() {
    // Fetch immediately
    fetchSystemStatus();
    
    // Refresh every 30 seconds
    setInterval(fetchSystemStatus, 30000);
}

// Auto-init when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSystemStatus);
} else {
    initSystemStatus();
}
