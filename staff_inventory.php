<?php
session_start();
include 'config.php';
 
if (!isset($_SESSION['role']) ||
    ($_SESSION['role'] !== 'staff' && $_SESSION['role'] !== 'admin')) {
    header('Location:index.php');
    exit();
}
 
/* =====================
AUTO REMOVE EXPIRED STOCK
===================== */
$conn->query("
    UPDATE inventory_logs
    SET quantity = 0
    WHERE type = 'IN'
    AND expiry_date IS NOT NULL
    AND expiry_date < CURDATE()
    AND quantity > 0
");
 
/* =====================
SYNC PRODUCTS QUANTITY
Sum remaining IN batches (OUT deductions already subtracted from IN batch quantities directly)
===================== */
$conn->query("
    UPDATE products p
    SET quantity = (
        SELECT IFNULL(SUM(quantity), 0)
        FROM inventory_logs
        WHERE product_id = p.product_id
        AND type = 'IN'
        AND quantity > 0
    )
");
 
/* =====================
ADD STOCK
===================== */
if (isset($_POST['add_stock'])) {
    $id     = intval($_POST['product_id']);
    $qty    = intval($_POST['quantity']);
    $expiry = $conn->real_escape_string($_POST['expiry_date']);
 
    $conn->query("
        INSERT INTO inventory_logs (product_id, quantity, type, expiry_date, created_at)
        VALUES ($id, $qty, 'IN', '$expiry', NOW())
    ");
 
    // Re-sync after insert
    $conn->query("
        UPDATE products SET quantity = (
            SELECT IFNULL(SUM(quantity), 0)
            FROM inventory_logs
            WHERE product_id = $id AND type = 'IN' AND quantity > 0
        ) WHERE product_id = $id
    ");
 
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
 
/* =====================
GET PRODUCTS
current_expiry  = oldest active batch (auto-advances when old batch hits 0)
next_expiry     = second-oldest active batch
===================== */
$products = $conn->query("
    SELECT
        p.*,
        (SELECT MAX(created_at) FROM inventory_logs
         WHERE product_id = p.product_id AND type='IN') AS last_added,
 
        -- Current expiry: oldest batch still with stock > 0
        (SELECT MIN(expiry_date) FROM inventory_logs
         WHERE product_id = p.product_id AND type='IN'
         AND quantity > 0 AND expiry_date IS NOT NULL) AS current_expiry,
 
        -- Remaining qty in that current batch
        (SELECT SUM(quantity) FROM inventory_logs
         WHERE product_id = p.product_id AND type='IN' AND quantity > 0
         AND expiry_date = (
             SELECT MIN(expiry_date) FROM inventory_logs
             WHERE product_id = p.product_id AND type='IN'
             AND quantity > 0 AND expiry_date IS NOT NULL
         )) AS current_batch_qty,
 
        -- Next expiry: second-oldest active batch
        (SELECT MIN(expiry_date) FROM inventory_logs
         WHERE product_id = p.product_id AND type='IN'
         AND quantity > 0 AND expiry_date IS NOT NULL
         AND expiry_date > (
             SELECT MIN(expiry_date) FROM inventory_logs
             WHERE product_id = p.product_id AND type='IN'
             AND quantity > 0 AND expiry_date IS NOT NULL
         )) AS next_expiry
 
    FROM products p
    ORDER BY p.product_name ASC
");
?>
 
<!DOCTYPE html>
<html>
<head>
<title>Inventory - SkinMedic</title>
<link rel="stylesheet" href="users_style.css">
<style>
table { width:100%; border-collapse:collapse; }
th,td { padding:10px; border:1px solid #ddd; text-align:center; }
th { background:#80a833; color:white; }
tr:nth-child(even) { background:#fafafa; }
.low   { color:red; font-weight:bold; }
.add-btn { padding:5px 10px; background:#80a833; color:white; border:none; border-radius:4px; cursor:pointer; }
.add-btn:hover { background:#629b2a; }
.exp-ok      { color:#333; font-weight:bold; }
.exp-warning { color:orange; font-weight:bold; }
.exp-danger  { color:red; font-weight:bold; }
.exp-next    { color:#999; font-size:0.85em; }
</style>
</head>
 
<body>
 
<?php include 'sidebar_staff.php'; ?>
 
<div class="main">
 <div class="topbar">
        <h2>Inventory System</h2>
        <div class="date-box">
            <p>Today's Date</p>
            <strong><?= date("Y-m-d"); ?></strong>
        </div>
    </div>

 
<?php
/* LOW STOCK ALERT */
$low  = $conn->query("SELECT * FROM products WHERE quantity > 0 AND quantity <= reorder_level");
$zero = $conn->query("SELECT * FROM products WHERE quantity = 0");
if (($low && $low->num_rows > 0) || ($zero && $zero->num_rows > 0)) {
    echo "<div style='background:#ffe6e6;padding:12px;margin-bottom:10px;border-left:5px solid red;border-radius:6px;'>";
    echo "<b>⚠ Low / Out-of-Stock Alert</b><br>";
    if ($low)  while ($l = $low->fetch_assoc())  echo "• " . htmlspecialchars($l['product_name']) . " — only <b>{$l['quantity']}</b> left<br>";
    if ($zero) while ($z = $zero->fetch_assoc()) echo "• " . htmlspecialchars($z['product_name']) . " — <b>OUT OF STOCK</b><br>";
    echo "</div>";
}
 
/* NEAR EXPIRY ALERT */
$nearExpiry = $conn->query("
    SELECT p.product_name, l.expiry_date, SUM(l.quantity) AS total_qty
    FROM inventory_logs l
    JOIN products p ON p.product_id = l.product_id
    WHERE l.type='IN' AND l.quantity > 0
    AND l.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    GROUP BY p.product_id, l.expiry_date
    ORDER BY l.expiry_date ASC
");
if ($nearExpiry && $nearExpiry->num_rows > 0) {
    echo "<div style='background:#fff3cd;padding:12px;margin-bottom:10px;border-left:5px solid orange;border-radius:6px;'>";
    echo "<b>⚠ Near Expiry (within 7 days)</b><br>";
    while ($n = $nearExpiry->fetch_assoc())
        echo "• " . htmlspecialchars($n['product_name']) . " → Exp: <b>{$n['expiry_date']}</b> (Qty: {$n['total_qty']})<br>";
    echo "</div>";
}
?>
 
<table>
<tr>
    <th>ID</th>
    <th>Product</th>
    <th>Total Stock</th>
    <th>Reorder At</th>
    <th>Status</th>
    <th>Last Added</th>
    <th>Current Batch Expiry</th>
    <th>Current Batch Qty</th>
    <th>Next Batch Expiry</th>
    <th>Add Stock (Qty + Expiry)</th>
</tr>
 
<?php while ($row = $products->fetch_assoc()):
    $expClass = 'exp-ok';
    $daysLeft = null;
    if (!empty($row['current_expiry'])) {
        $daysLeft = (strtotime($row['current_expiry']) - strtotime(date('Y-m-d'))) / 86400;
        if ($daysLeft <= 3)      $expClass = 'exp-danger';
        elseif ($daysLeft <= 7) $expClass = 'exp-warning';
    }
?>
<tr>
    <td><?= $row['product_id'] ?></td>
    <td style="text-align:left;"><?= htmlspecialchars($row['product_name']) ?></td>
    <td><?= $row['quantity'] ?></td>
    <td><?= $row['reorder_level'] ?></td>
    <td>
        <?php if ($row['quantity'] == 0): ?>
            <span style="color:red;font-weight:bold;">❌ Out of Stock</span>
        <?php elseif ($row['quantity'] <= $row['reorder_level']): ?>
            <span class="low">⚠ Reorder Needed</span>
        <?php else: ?>
            <span style="color:green;">✔ In Stock</span>
        <?php endif; ?>
    </td>
    <td><?= $row['last_added'] ? date("Y-m-d H:i", strtotime($row['last_added'])) : '—' ?></td>
 
    <!-- Current expiry auto-advances: once old batch hits 0, MIN(expiry) moves to next batch -->
    <td class="<?= $expClass ?>">
        <?php if ($row['current_expiry']): ?>
            <?= $row['current_expiry'] ?>
            <?php if ($daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 7): ?>
                <br><small>(<?= (int)$daysLeft ?> days left)</small>
            <?php elseif ($daysLeft !== null && $daysLeft < 0): ?>
                <br><small style="color:red;">(Expired)</small>
            <?php endif; ?>
        <?php else: ?>—<?php endif; ?>
    </td>
 
    <td><?= $row['current_batch_qty'] ?? '—' ?></td>
 
    <!-- Next queued batch -->
    <td class="exp-next"><?= $row['next_expiry'] ?: '—' ?></td>
 
    <td>
        <form method="POST" style="display:flex;gap:5px;align-items:center;justify-content:center;flex-wrap:wrap;">
            <input type="hidden" name="product_id" value="<?= $row['product_id'] ?>">
            <input type="number" name="quantity"    required min="1"    placeholder="Qty"  style="width:60px;padding:4px;">
            <input type="date"   name="expiry_date" required                                style="width:140px;padding:4px;">
            <button name="add_stock" class="add-btn">Add</button>
        </form>
    </td>
</tr>
<?php endwhile; ?>
</table>
 
</div>
 
</body>
</html>