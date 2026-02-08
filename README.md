<!-- README.md (HTML for GitHub) -->
<h1>🌫️ Airquality_Home</h1>

<p>
  <strong>Airquality_Home</strong> is a lightweight, self-hosted PHP dashboard designed to monitor, display, and manage home air quality data with a simple authentication system.
</p>

<p>
  Minimal setup. Fast execution. Fully under your control.
</p>

<hr/>

<h2>✨ Features</h2>
<ul>
  <li>📊 <strong>Air quality dashboard</strong></li>
  <li>🔐 <strong>Authentication system</strong>
    <ul>
      <li>Login / Logout</li>
      <li>Session handling</li>
    </ul>
  </li>
  <li>⚡ <strong>Lightweight PHP backend</strong></li>
  <li>🗂 <strong>Structured data processing</strong></li>
  <li>🎨 <strong>Customizable UI assets</strong></li>
  <li>🏠 Designed for <strong>home monitoring setups</strong></li>
</ul>

<hr/>

<h2>📂 Project Structure</h2>

<pre><code>Airquality_Home/
│
├── assets/              # Frontend assets (CSS, JS, images)
├── assets-auth/         # Authentication-related assets
│
├── index.php            # Main dashboard
├── data.php             # Air quality data processing
│
├── auth.php             # Authentication logic
├── session.php          # Session management
├── system.php           # System / config logic
├── login.php            # Login page
├── logout.php           # Logout handler
│
└── README.md            # Documentation
</code></pre>

<hr/>

<h2>🛠 Requirements</h2>
<ul>
  <li>PHP <strong>7.4+</strong> (PHP 8.x recommended)</li>
  <li>Web server (Apache / Nginx)</li>
  <li>Air quality data source (sensor, API, or local system)</li>
</ul>

<hr/>

<h2>⚙️ Installation</h2>

<ol>
  <li>
    <strong>Clone the repository</strong>
    <pre><code>git clone https://github.com/yourusername/Airquality_Home.git</code></pre>
  </li>
  <li>
    <strong>Move to your web directory</strong>
    <pre><code>/var/www/html/Airquality_Home</code></pre>
  </li>
  <li>
    <strong>Set permissions</strong>
    <pre><code>chmod -R 755 .
</code></pre>
  </li>
  <li>
    <strong>Configure system settings</strong>
    <p>Edit <code>system.php</code> to match your environment.</p>
  </li>
  <li>
    <strong>Open in browser</strong>
    <pre><code>http://localhost/Airquality_Home</code></pre>
  </li>
</ol>

<hr/>

<h2>🔐 Authentication</h2>
<ul>
  <li>Session-based authentication</li>
  <li>Protected dashboard access</li>
  <li>Expandable to support:
    <ul>
      <li>Multiple users</li>
      <li>User roles</li>
      <li>External auth providers</li>
    </ul>
  </li>
</ul>

<hr/>

<h2>📈 Data Handling</h2>
<ul>
  <li>Air quality data is processed via <code>data.php</code></li>
  <li>Logic and configuration are centralized in <code>system.php</code></li>
  <li>Easily adaptable for:
    <ul>
      <li>PM2.5 / PM10</li>
      <li>CO₂</li>
      <li>VOC</li>
      <li>Temperature &amp; Humidity</li>
    </ul>
  </li>
</ul>

<hr/>

<h2>🎨 Customization</h2>
<ul>
  <li>Edit UI styles in <code>assets/</code></li>
  <li>Customize auth pages via <code>assets-auth/</code></li>
  <li>Add charts, alerts, or historical views</li>
  <li>Integrate cron jobs for scheduled data refresh</li>
</ul>

<hr/>

<h2>🚧 Roadmap (Ideas)</h2>
<ul>
  <li>📊 Historical air quality charts</li>
  <li>🚨 Threshold alerts (email / Telegram)</li>
  <li>📱 Mobile-friendly UI</li>
  <li>🌍 Outdoor vs indoor comparison</li>
  <li>📤 Data export (CSV / JSON)</li>
</ul>

<hr/>

<h2>🤝 Contributing</h2>
<p>
  Contributions are welcome! Feel free to open an issue or submit a pull request.
</p>

<hr/>

<h2>📜 License</h2>
<p>
  MIT License – free to use, modify, and distribute.
</p>

<hr/>

<h2>⭐ Support</h2>
<p>
  If you find this project useful:
</p>
<ul>
  <li>⭐ Star the repository</li>
  <li>🍴 Fork it</li>
  <li>📢 Share it</li>
</ul>
