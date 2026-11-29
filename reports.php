<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$isAdmin = $_SESSION['user']['role'] === 'admin';
?>
<!DOCTYPE html>
<html>
<head>
  <title>Reports - EGOTECHWORLD POS</title>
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
    <h1>Sales Reports</h1>

    <div class="card">
      <input type="date" id="reportDate">
      <button onclick="loadReport()">Load Report</button>
    </div>

    <h2>Summary</h2>
    <p id="summary" class="card"></p>

    <h2>Best Sellers</h2>
    <div id="bestSellers"></div>

    <h2>Transactions</h2>
    <div id="salesList"></div>
  </div>

  <footer>EGOTECHWORLD POS v1.0 &nbsp;|&nbsp; © 2026 <strong>EGOTECHWORLD (PVT) LTD</strong></footer>

  <script>
    const isAdmin = <?php echo $isAdmin ? 'true' : 'false'; ?>;

    function esc(s) {
      return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
    }

    document.getElementById('reportDate').valueAsDate = new Date();

    function loadReport() {
      const date = document.getElementById('reportDate').value;
      fetch('api/sales_report.php?date=' + date)
        .then(res => res.json())
        .then(data => {
          document.getElementById('summary').textContent =
            `Total Revenue: Rs. ${parseFloat(data.total_revenue).toFixed(2)} | Transactions: ${data.total_transactions} | Voided: ${data.voided_count}`;

          document.getElementById('bestSellers').innerHTML = data.best_sellers.map(b => `
            <div>${esc(b.name)} — Sold: ${b.total_qty} | Revenue: Rs.${parseFloat(b.total_revenue).toFixed(2)}</div>
          `).join('') || '<p>No sales yet.</p>';

          document.getElementById('salesList').innerHTML = data.sales.map(s => {
            const voided = s.status === 'voided';
            return `
              <div class="product-row" style="${voided ? 'opacity:0.65;' : ''}">
                <div>
                  Sale #${s.id} — ${esc(s.cashier_name)} — Rs.${s.total_amount} (${s.payment_method}) — ${s.created_at}
                  ${voided ? `<br><strong style="color:#c0392b;">VOIDED</strong> — ${esc(s.void_reason)}` : ''}
                </div>
                <div class="actions">
                  <button onclick="window.open('receipt.php?sale_id=${s.id}', '_blank')">Receipt</button>
                  ${isAdmin && !voided ? `<button onclick="voidSale(${s.id})">Void</button>` : ''}
                </div>
              </div>`;
          }).join('') || '<p>No transactions for this date.</p>';
        });
    }

    function voidSale(id) {
      const reason = prompt('Reason for voiding Sale #' + id + ':');
      if (reason === null) return;
      if (reason.trim() === '') {
        alert('A reason is required.');
        return;
      }
      if (!confirm('Void Sale #' + id + '? The stock will be returned.')) return;

      fetch('api/sale_void.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ sale_id: id, reason: reason })
      })
      .then(res => res.json())
      .then(data => {
        if (!data.success) {
          alert(data.error);
          return;
        }
        loadReport();
      });
    }

    loadReport();
  </script>
</body>
</html>