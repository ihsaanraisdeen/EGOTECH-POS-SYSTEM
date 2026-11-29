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
  <title>Users - EGOTECHWORLD POS</title>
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
    <h1>User Management</h1>

    <h2>Add User</h2>
    <div class="card">
      <input id="name" placeholder="Full name">
      <input id="username" placeholder="Username">
      <input id="password" type="password" placeholder="Password (min 6 chars)">
      <select id="role">
        <option value="cashier">Cashier</option>
        <option value="admin">Admin</option>
      </select>
      <br>
      <button onclick="addUser()">Add User</button>
      <p id="error" style="color:#c0392b;"></p>
    </div>

    <h2>Users List</h2>
    <div id="usersList"></div>
  </div>

  <footer>EGOTECHWORLD POS v1.0 &nbsp;|&nbsp; © 2026 <strong>EGOTECHWORLD (PVT) LTD</strong></footer>

  <script>
    const currentUserId = <?php echo (int)$_SESSION['user']['id']; ?>;
    let editingId = null;

    function esc(s) {
      return String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    function loadUsers() {
      fetch('api/users_get.php')
        .then(res => res.json())
        .then(users => {
          document.getElementById('usersList').innerHTML = users.map(u => {
            if (editingId === Number(u.id)) {
              return `
                <div class="product-row">
                  <div>
                    <input id="editName-${u.id}" value="${esc(u.name)}" placeholder="Full name">
                    <select id="editRole-${u.id}">
                      <option value="cashier" ${u.role === 'cashier' ? 'selected' : ''}>Cashier</option>
                      <option value="admin" ${u.role === 'admin' ? 'selected' : ''}>Admin</option>
                    </select>
                    <input id="editPass-${u.id}" type="password" placeholder="New password (leave blank to keep)">
                  </div>
                  <div class="actions">
                    <button onclick="saveUser(${u.id})">Save</button>
                    <button onclick="cancelEdit()">Cancel</button>
                  </div>
                </div>`;
            }
            const isMe = Number(u.id) === currentUserId;
            return `
              <div class="product-row">
                <div><strong>${esc(u.name)}</strong> (${esc(u.username)}) — ${u.role}${isMe ? ' <em>(you)</em>' : ''}</div>
                <div class="actions">
                  <button onclick="startEdit(${u.id})">Edit</button>
                  ${isMe ? '' : `<button onclick="deleteUser(${u.id})">Delete</button>`}
                </div>
              </div>`;
          }).join('');
        });
    }

    function startEdit(id) { editingId = Number(id); loadUsers(); }
    function cancelEdit() { editingId = null; loadUsers(); }

    function saveUser(id) {
      const payload = {
        id: id,
        name: document.getElementById(`editName-${id}`).value,
        role: document.getElementById(`editRole-${id}`).value,
        password: document.getElementById(`editPass-${id}`).value
      };
      fetch('api/users_update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
      .then(res => res.json())
      .then(data => {
        if (!data.success) { alert(data.error); return; }
        editingId = null;
        loadUsers();
      });
    }

    function deleteUser(id) {
      if (!confirm('Delete this user?')) return;
      fetch('api/users_delete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
      })
      .then(res => res.json())
      .then(data => {
        if (!data.success) { alert(data.error); return; }
        loadUsers();
      });
    }

    function addUser() {
      const payload = {
        name: document.getElementById('name').value,
        username: document.getElementById('username').value,
        password: document.getElementById('password').value,
        role: document.getElementById('role').value
      };
      fetch('api/users_save.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          document.getElementById('name').value = '';
          document.getElementById('username').value = '';
          document.getElementById('password').value = '';
          document.getElementById('error').textContent = '';
          loadUsers();
        } else {
          document.getElementById('error').textContent = data.error;
        }
      });
    }

    loadUsers();
  </script>
</body>
</html>