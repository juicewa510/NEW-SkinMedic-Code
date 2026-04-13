<?php
session_start();
include 'config.php';
 
/* --- DELETE SERVICE --- */
if (isset($_POST['delete_service'])) {
    $id = intval($_POST['service_id']);
    $conn->query("DELETE FROM service_products WHERE service_id = $id");
    $conn->query("DELETE FROM services WHERE service_id = $id");
}
 
/* --- UPDATE SERVICE --- */
if (isset($_POST['update_service'])) {
    $service_id = intval($_POST['service_id']);
    $name       = $conn->real_escape_string($_POST['name']);
    $desc       = $conn->real_escape_string($_POST['description']);
    $price      = floatval($_POST['price']);
    $status     = $conn->real_escape_string($_POST['status']);
 
    if (!empty($_FILES['image']['name'])) {
        $imgName = time() . "_" . $_FILES['image']['name'];
        move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $imgName);
        $conn->query("UPDATE services SET name='$name', description='$desc', price='$price', image='$imgName', status='$status' WHERE service_id=$service_id");
    } else {
        $conn->query("UPDATE services SET name='$name', description='$desc', price='$price', status='$status' WHERE service_id=$service_id");
    }
}
 
/* --- ADD SERVICE --- */
if (isset($_POST['add_service'])) {
    $name   = $conn->real_escape_string($_POST['name']);
    $desc   = $conn->real_escape_string($_POST['description']);
    $price  = floatval($_POST['price']);
    $status = $conn->real_escape_string($_POST['status']);
 
    $imgName = "default.png";
    if (!empty($_FILES['image']['name'])) {
        $imgName = time() . "_" . $_FILES['image']['name'];
        move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $imgName);
    }
 
    $conn->query("INSERT INTO services (name, description, price, image, status)
                  VALUES ('$name', '$desc', '$price', '$imgName', '$status')");
 
    $service_id = $conn->insert_id;
 
    if (isset($_POST['products'])) {
        foreach ($_POST['products'] as $prod_id) {
            $prod_id = intval($prod_id);
            $qty     = intval($_POST['qty_' . $prod_id] ?? 1);
            $conn->query("INSERT INTO service_products (service_id, product_id, quantity_used) VALUES ($service_id, $prod_id, $qty)");
        }
    }
}
 
/* --- FETCH SERVICES --- */
$result = $conn->query("SELECT * FROM services ORDER BY name ASC");
?>
 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Service Management - SkinMedic</title>
    <link rel="stylesheet" href="users_style.css">
    <style>
        .content { padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .date-box { text-align: right; }
        .add-service-btn {
            background-color: #80a833; color: #fff; border: none;
            padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 1rem; transition: 0.2s;
        }
        .add-service-btn:hover { background-color: #829b53; }
        .service-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; }
        .service-card { border-radius: 15px; background: #fff; box-shadow: 0 3px 8px rgba(0,0,0,0.1); padding: 15px; text-align: center; }
        .service-card img { width: 100%; height: 150px; object-fit: cover; border-radius: 12px; margin-bottom: 10px; }
        .service-card h3 { color: #333; margin-bottom: 5px; }
        .service-card p  { font-size: 0.9rem; color: #666; margin-bottom: 10px; }
        .service-card .status     { font-weight: bold; color: #829b53; }
        .service-card .status.off { color: red; }
        .action-buttons { display: flex; justify-content: center; gap: 8px; margin-top: 10px; }
        .edit-btn, .delete-btn { border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.9rem; transition: background 0.2s; }
        .edit-btn       { background-color: #80a833; color: #fff; }
        .edit-btn:hover { background-color: #829b53; }
        .delete-btn         { background-color: #dc2626; color: #fff; }
        .delete-btn:hover   { background-color: #b91c1c; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4); justify-content: center; align-items: center; }
        .modal-content {
            background-color: #fff; border-radius: 15px;
            width: 90%; max-width: 600px; max-height: 90vh;
            display: flex; flex-direction: column; overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3); animation: fadeIn 0.3s ease-in-out;
        }
        .modal-header { display: flex; justify-content: space-between; align-items: center; padding: 15px 25px; border-bottom: 1px solid #eee; background: #f9f9f9; }
        .modal-header h2 { margin: 0; }
        .close-btn { font-size: 22px; color: #666; cursor: pointer; transition: 0.2s; }
        .close-btn:hover { color: #000; }
        .modal-body { padding: 20px 25px; overflow-y: auto; flex-grow: 1; }
        .modal-body form { display: flex; flex-direction: column; gap: 15px; }
        .modal-body input, .modal-body textarea, .modal-body select { padding: 10px; border: 1px solid #ccc; border-radius: 8px; }
        .modal-body button { background-color: #80a833; color: #fff; border: none; border-radius: 8px; padding: 12px; cursor: pointer; transition: background 0.2s; }
        .modal-body button:hover { background-color: #829b53; }
        @keyframes fadeIn { from {opacity:0;transform:translateY(-10px);} to {opacity:1;transform:translateY(0);} }
        .product-check { display: flex; align-items: center; gap: 8px; }
    </style>
</head>
 
<body style="background: #f8f8f8;">
 
<?php
if (isset($_SESSION['role']) && $_SESSION['role'] === 'staff') {
    include 'sidebar_staff.php';
} else {
    include 'sidebar_admin.php';
}
?>
 
<main class="content">
    <header class="header">
        <h2>Staff Service Management</h2>
        <div class="date-box">
            <p>Today's Date</p>
            <strong><?= date("Y-m-d"); ?></strong><br>
            <button class="add-service-btn" onclick="openModal()">+ Add New Service</button>
        </div>
    </header>
 
    <div class="service-list">
        <?php
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $statusClass = $row['status'] === 'available' ? 'on' : 'off';
                // Fixed: was 'image/' — now correctly 'uploads/'
                $imgSrc = "uploads/" . htmlspecialchars($row['image']);
                echo "
                <div class='service-card'>
                    <img src='{$imgSrc}' alt='" . htmlspecialchars($row['name']) . "' onerror=\"this.src='uploads/default.png'\">
                    <h3>" . htmlspecialchars($row['name']) . "</h3>
                    <p>" . htmlspecialchars($row['description']) . "</p>
                    <p><strong>₱{$row['price']}</strong></p>
                    <p class='status {$statusClass}'>Status: {$row['status']}</p>
                    <div class='action-buttons'>
                        <button class='edit-btn' onclick=\"openEditModal(
                            '{$row['service_id']}',
                            '" . htmlspecialchars($row['name'],        ENT_QUOTES) . "',
                            '" . htmlspecialchars($row['description'], ENT_QUOTES) . "',
                            '{$row['price']}',
                            '{$row['status']}'
                        )\">✏ Edit</button>
                        <form method='POST' style='display:inline;' onsubmit=\"return confirm('Delete this service?');\">
                            <input type='hidden' name='service_id' value='{$row['service_id']}'>
                            <button type='submit' name='delete_service' class='delete-btn'>🗑 Delete</button>
                        </form>
                    </div>
                </div>";
            }
        } else {
            echo "<p style='text-align:center;color:#666;'>No services added yet.</p>";
        }
        ?>
    </div>
</main>
 
<!-- ADD SERVICE MODAL -->
<div id="addServiceModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2>Add New Service</h2>
      <span class="close-btn" onclick="closeModal()">&times;</span>
    </div>
    <div class="modal-body">
      <form method="POST" enctype="multipart/form-data">
        <label>Service Name</label>
        <input type="text" name="name" required>
        <label>Description</label>
        <textarea name="description" rows="4" required></textarea>
        <label>Price</label>
        <input type="number" name="price" step="0.01" required>
        <label>Upload Image</label>
        <input type="file" name="image" accept="image/*">
        <label>Status</label>
        <select name="status">
          <option value="available">Available</option>
          <option value="not available">Not Available</option>
        </select>
        <label>Products Used in This Service</label>
        <?php
        $products = $conn->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC");
        while ($p = $products->fetch_assoc()):
        ?>
        <div class="product-check">
            <input type="checkbox" name="products[]" value="<?= $p['product_id'] ?>" id="p_<?= $p['product_id'] ?>">
            <label for="p_<?= $p['product_id'] ?>"><?= htmlspecialchars($p['product_name']) ?></label>
            Qty: <input type="number" name="qty_<?= $p['product_id'] ?>" min="1" value="1" style="width:60px;">
        </div>
        <?php endwhile; ?>
        <button type="submit" name="add_service">Add Service</button>
      </form>
    </div>
  </div>
</div>
 
<!-- EDIT SERVICE MODAL -->
<div id="editServiceModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2>Edit Service</h2>
      <span class="close-btn" onclick="closeEditModal()">&times;</span>
    </div>
    <div class="modal-body">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="service_id" id="edit_id">
        <label>Service Name</label>
        <input type="text" name="name" id="edit_name" required>
        <label>Description</label>
        <textarea name="description" id="edit_description" rows="4" required></textarea>
        <label>Price</label>
        <input type="number" name="price" id="edit_price" step="0.01" required>
        <label>Change Image (optional)</label>
        <input type="file" name="image" accept="image/*">
        <label>Status</label>
        <select name="status" id="edit_status">
          <option value="available">Available</option>
          <option value="not available">Not Available</option>
        </select>
        <button type="submit" name="update_service">Save Changes</button>
      </form>
    </div>
  </div>
</div>
 
<script>
  const modal     = document.getElementById('addServiceModal');
  const editModal = document.getElementById('editServiceModal');
  function openModal()      { modal.style.display     = 'flex'; }
  function closeModal()     { modal.style.display     = 'none'; }
  function closeEditModal() { editModal.style.display = 'none'; }
  function openEditModal(id, name, desc, price, status) {
    document.getElementById('edit_id').value          = id;
    document.getElementById('edit_name').value        = name;
    document.getElementById('edit_description').value = desc;
    document.getElementById('edit_price').value       = price;
    document.getElementById('edit_status').value      = status;
    editModal.style.display = 'flex';
  }
  window.onclick = function(e) {
    if (e.target === modal)     closeModal();
    if (e.target === editModal) closeEditModal();
  };
</script>
 
</body>
</html>