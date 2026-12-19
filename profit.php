<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Profit - EGOTECHWORLD POS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
</head>
<body>
  <nav>
    <strong>EGOTECHWORLD POS</strong>
    <a href="dashboard.php">Dashboard</a>
    <a href="index.php">Back to POS</a>
  </nav>

  <div class="container">
    <h1>Profit Report</h1>

    <div class="card">
      <button onclick="setRange('today')">Today</button>
      <button onclick="setRange('week')">Last 7 days</button>
      <button onclick="setRange('month')">This month</button>
      <br><br>
      From <input type="date" id="from"> To <input type="date" id="to">
      <button onclick="loadProfit()">Load</button>
      <p id="error" style="color:#c0392b; margin-top:8px;"></p>
    </div>

    <p id="warning" style="color:#b8860b; margin:10px 0;"></p>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Revenue</div>
        <div class="stat-value">Rs. <span id="revenue">0.00</span></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Cost of Goods</div>
        <div class="stat-value">Rs. <span id="cost">0.00</span></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Profit</div>
        <div class="stat-value">Rs. <span id="profit">0.00</span></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Margin</div>
        <div class="stat-value"><span id="margin">0</span>%</div>
      </div>
      <div class="stat-card warn">
        <div class="stat-label">Discounts Given</div>
        <div class="stat-value">Rs. <span id="discounts">0.00</span></div>
      </div>
    </div>

    <h2>Profit per Day</h2>
    <div class="card"><canvas id="profitChart" height="90"></canvas></div>

    <h2>Top Products by Profit</h2>
    <div id="productList"></div>
    <p style="font-size:12px; color:#6b6b60; margin-top:8px;">Product profit is calculated before bill-level discounts, so these rows can add up to slightly more than the Profit card.</p>
  </div>

  <footer>EGOTECHWORLD POS v1.0 &nbsp;|&nbsp; © 2026 <strong>EGOTECHWORLD (PVT) LTD</strong></footer>

  <script>
    let chart = null;

    function esc(s) {
      return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
    }

    function fmt(d) {
      const y = d.getFullYear();
      const m = String(d.getMonth() + 1).padStart(2, '0');
      const day = String(d.getDate()).padStart(2, '0');
      return `${y}-${m}-${day}`;
    }

    function setRange(type) {
      const today = new Date();
      let start = new Date(today);
      if (type === 'week') start.setDate(today.getDate() - 6);
      if (type === 'month') start = new Date(today.getFullYear(), today.getMonth(), 1);
      document.getElementById('from').value = fmt(start);
      document.getElementById('to').value = fmt(today);
      loadProfit();
    }

    function loadProfit() {
      const from = document.getElementById('from').value;
      const to = document.getElementById('to').value;
      const error = document.getElementById('error');

      fetch(`api/profit_report.php?from=${from}&to=${to}`)
        .then(res => res.json())
        .then(d => {
          if (d.error) {
            error.textContent = d.error;
            return;
          }
          error.textContent = '';

          document.getElementById('revenue').textContent = d.revenue.toFixed(2);
          document.getElementById('cost').textContent = d.cost.toFixed(2);
          document.getElementById('profit').textContent = d.profit.toFixed(2);
          document.getElementById('profit').style.color = d.profit < 0 ? '#c0392b' : '';
          document.getElementById('margin').textContent = d.margin;
          document.getElementById('discounts').textContent = d.discounts.toFixed(2);

          document.getElementById('warning').textContent = d.missing_cost > 0
            ? `Warning: ${d.missing_cost} sold product(s) have no cost price, so profit may look higher than it really is. Set cost prices on the Products page.`
            : '';

          const labels = d.days.map(x => x.day.slice(5));
          const values = d.days.map(x => x.profit);
          const colors = values.map(v => v < 0 ? '#c0392b' : '#0f9d78');

          if (chart) chart.destroy();
          chart = new Chart(document.getElementById('profitChart'), {
            type: 'bar',
            data: { labels, datasets: [{ label: 'Profit (Rs.)', data: values, backgroundColor: colors, borderRadius: 4 }] },
            options: { responsive: true, plugins: { legend: { display: false } } }
          });

          document.getElementById('productList').innerHTML = d.products.length
            ? d.products.map(p => `
                <div class="product-row">
                  <div><strong>${esc(p.name)}</strong> — Sold: ${p.qty} | Sales: Rs.${parseFloat(p.sales).toFixed(2)} | Cost: Rs.${parseFloat(p.cost).toFixed(2)}</div>
                  <div><strong style="color:${p.profit < 0 ? '#c0392b' : '#0f9d78'};">Rs.${parseFloat(p.profit).toFixed(2)}</strong></div>
                </div>`).join('')
            : '<p>No sales in this range.</p>';
        });
    }

    setRange('week');
  </script>
</body>
</html>