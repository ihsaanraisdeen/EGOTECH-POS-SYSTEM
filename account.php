<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>My Account - EGOTECHWORLD POS</title>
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

  <div class="container" style="max-width:480px;">
    <h1>My Account</h1>
    <p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['user']['name']); ?></strong> (<?php echo $_SESSION['user']['role']; ?>)</p>

    <h2>Change Password</h2>
    <div class="card">
      <input id="currentPassword" type="password" placeholder="Current password" style="width:100%;"><br>
      <input id="newPassword" type="password" placeholder="New password (min 6 chars)" style="width:100%;"><br>
      <input id="confirmPassword" type="password" placeholder="Confirm new password" style="width:100%;"><br>
      <button onclick="changePassword()" style="margin-top:8px;">Update Password</button>
      <p id="msg" style="margin-top:8px;"></p>
    </div>
  </div>

  <footer>EGOTECHWORLD POS v1.0 &nbsp;|&nbsp; © 2026 <strong>EGOTECHWORLD (PVT) LTD</strong></footer>

  <script>
    function changePassword() {
      const msg = document.getElementById('msg');
      const current_password = document.getElementById('currentPassword').value;
      const new_password = document.getElementById('newPassword').value;
      const confirm = document.getElementById('confirmPassword').value;

      if (new_password !== confirm) {
        msg.style.color = '#c0392b';
        msg.textContent = 'New passwords do not match.';
        return;
      }

      fetch('api/change_password.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ current_password, new_password })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          msg.style.color = '#0f9d78';
          msg.textContent = 'Password updated successfully.';
          document.getElementById('currentPassword').value = '';
          document.getElementById('newPassword').value = '';
          document.getElementById('confirmPassword').value = '';
        } else {
          msg.style.color = '#c0392b';
          msg.textContent = data.error;
        }
      });
    }
  </script>
</body>
</html>