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
  <title>Stock - EGOTECHWORLD POS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <nav>
    <strong>EGOTECHWORLD POS</strong>
    <a href="dashboard.php">Dashboard</a>
    <a href="index.php">Back to POS</a>
  </nav>

  <div class="container">
    <h1>Stock Adjustment</h1>

    <div class="card">
      <select id="product" style="min-width:240px;"></select>
      <select id="direction">
        <option value="add">Add stock (+)</option>
        <option value="remove">Remove stock (-)</option>
      </select>
      <input id="quantity" type="number" min="1" placeholder="Quantity" style="width:110px;">
      <select id="reason" onchange="toggleNote()">
        <option>New delivery</option>
        <option>Damaged</option>
        <option>Expired</option>
        <option>Stock count correction</option>
        <option>Returned to supplier</option>
        <option>Other</option>
      </select>
      <input id="note" placeholder="Note (required for Other)" style="min-width:220px;">
      <br>
      <button onclick="saveAdjustment()">Save Adjustment</button>
      <p id="msg" style="margin-top:8px;"></p>
    </div>

    <h2>Adjustment Log (latest 100)</h2>
    <div id="logList"></div>
  </div>

  <footer>EGOTECHWORLD POS v1.0 &nbsp;|&nbsp; © 2026 <strong>EGOTECHWORLD (PVT) LTD</strong></footer>

  <script>
    function esc(s) {
      return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
    }

    function loadProducts() {
      return fetch('api/products_get.php')
        .then(res => res.json())
        .then(products => {
          const select = document.getElementById('product');
          const keep = select.value;
          select.innerHTML = '<option value="">Select product</option>' + products.map(p =>
            `<option value="${p.id}">${esc(p.name)} (stock: ${p.stock_qty})</option>`
          ).join('');
          select.value = keep;
        });
    }

    function loadLog() {
      fetch('api/stock_log_get.php')
        .then(res => res.json())
        .then(rows => {
          document.getElementById('logList').innerHTML = rows.length
            ? rows.map(r => {
                const up = Number(r.change_qty) > 0;
                const sign = up ? '+' : '';
                return `
                  <div class="product-row">
                    <div>
                      <strong>${esc(r.product_name)}</strong> —
                      <span style="color:${up ? '#0f9d78' : '#c0392b'}; font-weight:700;">${sign}${r.change_qty}</span>
                      (${r.qty_before} → ${r.qty_after})<br>
                      ${esc(r.reason)}${r.note ? ' — ' + esc(r.note) : ''}<br>
                      <small>${esc(r.user_name)} · ${r.created_at}</small>
                    </div>
                  </div>`;
              }).join('')
            : '<p>No adjustments yet.</p>';
        });
    }

    function toggleNote() {
      document.getElementById('note').placeholder =
        document.getElementById('reason').value === 'Other' ? 'Note (required)' : 'Note (optional)';
    }

    function saveAdjustment() {
      const msg = document.getElementById('msg');
      const payload = {
        product_id: document.getElementById('product').value,
        direction: document.getElementById('direction').value,
        quantity: document.getElementById('quantity').value,
        reason: document.getElementById('reason').value,
        note: document.getElementById('note').value
      };

      fetch('api/stock_adjust.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
      .then(res => res.json())
      .then(data => {
        if (!data.success) {
          msg.style.color = '#c0392b';
          msg.textContent = data.error;
          return;
        }
        msg.style.color = '#0f9d78';
        msg.textContent = 'Saved. New stock: ' + data.qty_after;
        document.getElementById('quantity').value = '';
        document.getElementById('note').value = '';
        loadProducts();
        loadLog();
      });
    }

    loadProducts();
    loadLog();
  </script>
</body>
</html>