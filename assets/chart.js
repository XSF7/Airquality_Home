document.addEventListener("DOMContentLoaded", () => {
    let charts = {}; // Store multiple chart instances
    let notificationsEnabled = false;
    
    // Thresholds
    const idealTempMin = 18, idealTempMax = 26;
    const idealHumidMin = 30, idealHumidMax = 60;
    // MQ135 Air Index thresholds
    const airQualityThresholds = {
        good: 600,
        moderate: 1000,
        unhealthy: 1500,
        veryUnhealthy: 2000
    };
    
    const themeBtn = document.getElementById("themeToggle");
    const notifyBtn = document.getElementById("notifyToggle");
    const lastUpdatedEl = document.getElementById("lastUpdated");
    const statusBadge = document.getElementById("statusBadge");
    const exportBtn = document.getElementById("exportBtn");
    
    // Load theme state
    if (localStorage.getItem("theme") === "light") {
        document.body.classList.add("light-mode");
    }
    updateThemeButton();
    
    // Load notification preference
    if (localStorage.getItem("notifications") === "enabled" && Notification.permission === "granted") {
        notificationsEnabled = true;
        updateNotifyButton();
    }
    
    // Theme toggle
    if (themeBtn) {
        themeBtn.addEventListener("click", () => {
            document.body.classList.toggle("light-mode");
            const isLight = document.body.classList.contains("light-mode");
            localStorage.setItem("theme", isLight ? "light" : "dark");
            updateThemeButton();
            renderUI();
        });
    }
    
    // Notification toggle
    if (notifyBtn) {
        notifyBtn.addEventListener("click", async () => {
            if (Notification.permission === "default") {
                const permission = await Notification.requestPermission();
                if (permission === "granted") {
                    notificationsEnabled = true;
                    localStorage.setItem("notifications", "enabled");
                    updateNotifyButton();
                    showNotification("Notifications enabled", "You'll be alerted about climate changes");
                }
            } else if (Notification.permission === "granted") {
                notificationsEnabled = !notificationsEnabled;
                localStorage.setItem("notifications", notificationsEnabled ? "enabled" : "disabled");
                updateNotifyButton();
            } else {
                alert("Notifications are blocked. Please enable them in your browser settings.");
            }
        });
    }
    
    // Export button
    if (exportBtn) {
        exportBtn.addEventListener("click", () => {
            const activeBtn = document.querySelector(".tab-btn.active");
            const range = activeBtn ? activeBtn.dataset.tab : "r24";
            exportCSV(range);
        });
    }
    
    function updateThemeButton() {
        if (!themeBtn) return;
        const isLight = document.body.classList.contains("light-mode");
        themeBtn.textContent = isLight ? "☀️ Light" : "🌙 Dark";
    }
    
    function updateNotifyButton() {
        if (!notifyBtn) return;
        notifyBtn.style.opacity = notificationsEnabled ? "1" : "0.5";
        notifyBtn.title = notificationsEnabled ? "Notifications enabled" : "Enable notifications";
    }
    
    // Tab buttons events
    document.querySelectorAll(".tab-btn").forEach(btn => {
        btn.addEventListener("click", () => {
            document.querySelectorAll(".tab-btn").forEach(b => b.classList.remove("active"));
            document.querySelectorAll(".tab-content").forEach(c => c.classList.remove("active"));
            btn.classList.add("active");
            document.getElementById(btn.dataset.tab).classList.add("active");
            renderUI();
        });
    });
    
    async function loadData() {
        const res = await fetch("data.php", { cache: "no-store" });
        if (!res.ok) {
            throw new Error("Failed to load data");
        }
        return await res.json();
    }
    
    async function renderUI() {
        try {
            const dt = await loadData();
            const activeBtn = document.querySelector(".tab-btn.active");
            const active = activeBtn ? activeBtn.dataset.tab : "r24";
            
            let d = dt["24h"];
            if (active === "r7") d = dt["7d"];
            if (active === "r30") d = dt["30d"];
            
            if (!d || !d.ts || d.ts.length === 0) {
                if (statusBadge) statusBadge.textContent = "⚠️ No Data";
                return;
            }
            
            const last = d.ts.length - 1;
            
            // Update data age status
            updateDataAge(d.ts[last]);
            
            // Update summary cards with current live data or last historical
            if (dt.current && dt.current.temperature !== null) {
                updateCard("cardTEMP", dt.current.temperature, idealTempMin, idealTempMax, "tempStatus");
            } else if (d.temp[last] !== null) {
                updateCard("cardTEMP", d.temp[last], idealTempMin, idealTempMax, "tempStatus");
            }
            
            if (dt.current && dt.current.humidity !== null) {
                updateCard("cardHUMID", dt.current.humidity, idealHumidMin, idealHumidMax, "humidStatus");
            } else if (d.humid[last] !== null) {
                updateCard("cardHUMID", d.humid[last], idealHumidMin, idealHumidMax, "humidStatus");
            }
            
            if (dt.current && dt.current.air_index !== null) {
                updateAQICard(dt.current.air_index);
            } else if (d.air_index && d.air_index[last] !== null) {
                updateAQICard(d.air_index[last]);
            }
            
            // Check for alerts with real data
            const alertTemp = dt.current?.temperature || d.temp[last];
            const alertHumid = dt.current?.humidity || d.humid[last];
            const alertAir = dt.current?.air_index || (d.air_index ? d.air_index[last] : null);
            checkAlerts(alertTemp, alertHumid, alertAir);
            
            // Last updated label
            if (lastUpdatedEl) {
                lastUpdatedEl.textContent = "Last update: " + formatTime(d.ts[last]);
            }
            
            // Calculate and display stats
            const stats = {
                temp: calculateStats(d.temp),
                humid: calculateStats(d.humid),
                air_index: calculateStats(d.air_index || [])
            };
            displayStats(active, stats);
            
            // Update info bar (24h only)
            if (active === "r24") {
                const dataPointsEl = document.getElementById("dataPoints24h");
                if (dataPointsEl) dataPointsEl.textContent = d.ts.length;
                
                if (dt.current) {
                    // Update DHT device ID
                    const dhtEl = document.getElementById("deviceIdDHT");
                    if (dhtEl) {
                        dhtEl.textContent = dt.current.dht?.device_id || "ESP32-DHT";
                    }
                    
                    // Update MQ135 device ID
                    const mq135El = document.getElementById("deviceIdMQ135");
                    if (mq135El) {
                        mq135El.textContent = dt.current.mq135?.device_id || "ESP32-MQ135";
                    }
                    
                    // Update gas alert status
                    const gasAlertEl = document.getElementById("gasAlert");
                    if (gasAlertEl) {
                        const hasAlert = dt.current.gas_alert === true;
                        gasAlertEl.textContent = hasAlert ? "🚨 ALERT" : "✅ Normal";
                        gasAlertEl.className = hasAlert ? "info-value bad" : "info-value good";
                    }
                }
            }
            
            // Render chart for active range
            renderChart(active, d);
            
        } catch (e) {
            console.error("Error rendering UI:", e);
            if (statusBadge) statusBadge.textContent = "🔴 Error";
        }
    }
    
    function updateDataAge(lastTimestamp) {
        if (!statusBadge) return;
        const lastTime = new Date(lastTimestamp).getTime();
        const now = Date.now();
        const ageSeconds = Math.floor((now - lastTime) / 1000);
        
        let status, className;
        if (ageSeconds < 120) {
            status = "🟢 Live";
            className = "status-live";
        } else if (ageSeconds < 600) {
            status = "🟡 Recent";
            className = "status-recent";
        } else {
            status = "🔴 Stale";
            className = "status-stale";
        }
        
        statusBadge.textContent = status;
        statusBadge.className = "status-badge " + className;
    }
    
    function updateCard(cardId, value, min, max, statusId) {
        const card = document.getElementById(cardId);
        if (!card || value === null || value === undefined) return;
        
        const valEl = card.querySelector(".val");
        const statusEl = document.getElementById(statusId);
        
        if (valEl) valEl.textContent = value.toFixed(1);
        
        if (statusEl) {
            if (value >= min && value <= max) {
                statusEl.textContent = "Optimal";
                statusEl.className = "badge badge-good";
            } else if (value < min - 5 || value > max + 5) {
                statusEl.textContent = "Warning";
                statusEl.className = "badge badge-bad";
            } else {
                statusEl.textContent = "Acceptable";
                statusEl.className = "badge badge-warn";
            }
        }
    }
    
    function updateAQICard(value) {
        const card = document.getElementById("cardAQI");
        if (!card || value === null || value === undefined) return;
        
        const valEl = card.querySelector(".val");
        const statusEl = document.getElementById("aqiStatus");
        
        if (valEl) valEl.textContent = Math.round(value);
        
        if (statusEl) {
            // MQ135 Air Index thresholds
            if (value < airQualityThresholds.good) {
                statusEl.textContent = "Good";
                statusEl.className = "badge badge-good";
            } else if (value < airQualityThresholds.moderate) {
                statusEl.textContent = "Moderate";
                statusEl.className = "badge badge-warn";
            } else if (value < airQualityThresholds.unhealthy) {
                statusEl.textContent = "Unhealthy";
                statusEl.className = "badge badge-warn";
            } else if (value < airQualityThresholds.veryUnhealthy) {
                statusEl.textContent = "Very Unhealthy";
                statusEl.className = "badge badge-bad";
            } else {
                statusEl.textContent = "Hazardous";
                statusEl.className = "badge badge-bad";
            }
        }
    }
    
    function calculateStats(data) {
        if (!data || data.length === 0) return { avg: 0, min: 0, max: 0 };
        
        // Filter out null values
        const validData = data.filter(v => v !== null && v !== undefined && !isNaN(v));
        if (validData.length === 0) return { avg: 0, min: 0, max: 0 };
        
        const sum = validData.reduce((a, b) => a + b, 0);
        const avg = sum / validData.length;
        const min = Math.min(...validData);
        const max = Math.max(...validData);
        return { avg, min, max };
    }
    
    function displayStats(range, stats) {
        const statsId = range === "r7" ? "stats_7d" : range === "r30" ? "stats_30d" : "stats_24h";
        const statsEl = document.getElementById(statsId);
        if (!statsEl) return;
        
        statsEl.innerHTML = `
            <div class="stat-grid">
                <div class="stat-item">
                    <h4>🌡️ Temperature</h4>
                    <div class="stat-row"><strong>${stats.temp.avg.toFixed(1)}°C</strong> Average</div>
                    <div class="stat-row">${stats.temp.min.toFixed(1)}°C - ${stats.temp.max.toFixed(1)}°C Range</div>
                </div>
                <div class="stat-item">
                    <h4>💧 Humidity</h4>
                    <div class="stat-row"><strong>${stats.humid.avg.toFixed(1)}%</strong> Average</div>
                    <div class="stat-row">${stats.humid.min.toFixed(1)}% - ${stats.humid.max.toFixed(1)}% Range</div>
                </div>
                <div class="stat-item">
                    <h4>🍃 Air Quality (MQ135)</h4>
                    <div class="stat-row"><strong>${stats.air_index.avg.toFixed(0)}</strong> Average Index</div>
                    <div class="stat-row">${stats.air_index.min.toFixed(0)} - ${stats.air_index.max.toFixed(0)} Range</div>
                </div>
            </div>
        `;
    }
    
    function renderChart(range, d) {
        // Get canvas based on range
        let canvasId = "climateChart";
        if (range === "r7") canvasId = "climateChart7";
        if (range === "r30") canvasId = "climateChart30";
        
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;
        
        // Destroy existing chart for this canvas
        if (charts[range]) {
            charts[range].destroy();
        }
        
        const isDark = !document.body.classList.contains("light-mode");
        const gridColor = isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.1)";
        const textColor = isDark ? "#9ca3af" : "#6b7280";
        
        // Build datasets
        const datasets = [
            {
                label: "Temperature (°C)",
                data: d.temp,
                borderColor: "#ef4444",
                backgroundColor: "rgba(239, 68, 68, 0.1)",
                yAxisID: "yTemp",
                tension: 0.3,
                pointRadius: 2,
                pointHoverRadius: 5
            },
            {
                label: "Humidity (%)",
                data: d.humid,
                borderColor: "#3b82f6",
                backgroundColor: "rgba(59, 130, 246, 0.1)",
                yAxisID: "yHumid",
                tension: 0.3,
                pointRadius: 2,
                pointHoverRadius: 5
            }
        ];
        
        // Add Air Quality if available
        if (d.air_index && d.air_index.length > 0) {
            datasets.push({
                label: "Air Quality Index",
                data: d.air_index,
                borderColor: "#10b981",
                backgroundColor: "rgba(16, 185, 129, 0.1)",
                yAxisID: "yAir",
                tension: 0.3,
                pointRadius: 2,
                pointHoverRadius: 5
            });
        }
        
        charts[range] = new Chart(canvas, {
            type: "line",
            data: {
                labels: d.ts.map(t => formatTime(t)),
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: "index", intersect: false },
                plugins: {
                    legend: { 
                        labels: { color: textColor },
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                return `${ctx.dataset.label}: ${ctx.parsed.y !== null ? ctx.parsed.y.toFixed(1) : 'N/A'}`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: { color: textColor, maxRotation: 45, minRotation: 0 },
                        grid: { color: gridColor }
                    },
                    yTemp: {
                        type: "linear",
                        position: "left",
                        title: { display: true, text: "Temperature (°C)", color: textColor },
                        ticks: { color: textColor },
                        grid: { color: gridColor }
                    },
                    yHumid: {
                        type: "linear",
                        position: "right",
                        title: { display: true, text: "Humidity (%)", color: textColor },
                        ticks: { color: textColor },
                        grid: { display: false }
                    },
                    yAir: {
                        type: "linear",
                        position: "right",
                        title: { display: true, text: "Air Quality", color: textColor },
                        ticks: { color: textColor },
                        grid: { display: false },
                        offset: true
                    }
                }
            }
        });
    }
    
    function checkAlerts(temp, humid, air_index) {
        if (!notificationsEnabled) return;
        
        if (temp && (temp < 16 || temp > 28)) {
            showNotification("🌡️ Temperature Alert", `Current: ${temp.toFixed(1)}°C`);
        }
        if (humid && (humid < 25 || humid > 70)) {
            showNotification("💧 Humidity Alert", `Current: ${humid.toFixed(1)}%`);
        }
        if (air_index && air_index > airQualityThresholds.unhealthy) {
            showNotification("🍃 Air Quality Alert", `Unhealthy: ${air_index.toFixed(0)}`);
        }
    }
    
    function showNotification(title, body) {
        if (Notification.permission === "granted") {
            new Notification(title, { body });
        }
    }
    
    function formatTime(ts) {
        const d = new Date(ts);
        return d.toLocaleString("en-US", { month: "short", day: "numeric", hour: "2-digit", minute: "2-digit" });
    }
    
    function exportCSV(range) {
        loadData().then(dt => {
            let d = dt["24h"];
            if (range === "r7") d = dt["7d"];
            if (range === "r30") d = dt["30d"];
            
            let csv = "Timestamp,Temperature,Humidity,Air_Index,Gas_Alert\n";
            for (let i = 0; i < d.ts.length; i++) {
                const temp = d.temp[i] !== null ? d.temp[i] : '';
                const humid = d.humid[i] !== null ? d.humid[i] : '';
                const air = d.air_index && d.air_index[i] !== null ? d.air_index[i] : '';
                const alert = d.gas_alerts && d.gas_alerts[i] !== null ? d.gas_alerts[i] : '';
                csv += `${d.ts[i]},${temp},${humid},${air},${alert}\n`;
            }
            
            const blob = new Blob([csv], { type: "text/csv" });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement("a");
            a.href = url;
            a.download = `climate_${range}_${new Date().toISOString().split('T')[0]}.csv`;
            a.click();
        });
    }
    
    // Initial render and auto-refresh every 5 minutes
    renderUI();
    setInterval(renderUI, 5 * 60 * 1000);
});
