<?php
// ------ DB config ------
$host = 'localhost';
$dbname = 'nourishntu';
$username = 'f32ee';
$password = 'f32ee';

// ------ Connect (mysqli) ------
$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    echo '<p>Database connection failed: ' . htmlspecialchars($conn->connect_error) . '<br>Please try again later.</p>';
    exit;
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: order.html'); // go back to order page
    exit;
}

// ------ Validate input ------
$errors = [];
$email = isset($_POST['SearchEmail']) ? trim($_POST['SearchEmail']) : '';

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Valid email is required.';
}

if (!empty($errors)) {
    echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><title>Error - Nourish@NTU</title>";
    echo "<link rel='stylesheet' href='../style.css'></head><body>";
    echo "<div class='error-box'>";
    echo "<h2>⚠ Please fix the following errors:</h2><ul>";
    foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>";
    echo "</ul><a href='order.html' class='back-btn'>Go Back</a>";
    echo "</div></body></html>";
    $conn->close();
    exit;
}

// ------ Query: orders + items for customer ------
$sql = "
    SELECT 
        o.order_id,
        o.total_price,
        o.order_status,
        o.order_date,
        oi.stall,
        oi.item_name,
        oi.size,
        oi.price,
        oi.quantity,
        oi.subtotal
    FROM orders AS o
    INNER JOIN order_items AS oi
        ON oi.order_id = o.order_id
    WHERE o.customer_email = ?
    ORDER BY o.order_date DESC, o.order_id DESC, oi.item_name ASC
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo '<p>Failed to prepare query. Please try again later.</p>';
    $conn->close();
    exit;
}
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();

// ------ Group rows by order_id ------
$orders = [];
while ($row = $res->fetch_assoc()) {
    $oid = $row['order_id'];
    if (!isset($orders[$oid])) {
        $orders[$oid] = [
            'order_id'     => $row['order_id'],
            'total_price'  => $row['total_price'],
            'order_status' => $row['order_status'],
            'order_date'   => $row['order_date'],
            'items'        => []
        ];
    }
    $orders[$oid]['items'][] = [
        'stall'     => $row['stall'],
        'item_name' => $row['item_name'],
        'size'      => $row['size'],
        'price'     => $row['price'],
        'quantity'  => $row['quantity'],
        'subtotal'  => $row['subtotal'],
    ];
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Previous Orders - Nourish@NTU</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<header></header>

<div class="wrapper">
  <div class="feedback-confirmation">
    <h1 class="success-title">Track Your Orders</h1>

    <?php if (empty($orders)): ?>
      <p class="no-orders">No order history was found for <strong><?php echo htmlspecialchars($email); ?></strong>.</p>
      <a href="order.html" class="feedback-button">Return to Order</a>
    <?php else: ?>
      <?php foreach ($orders as $o): ?>
        <div class="order-card">
          <div class="order-meta">
          <table class="order-items">
              <tr>
                <th>Order ID</th>
                <th>Order Date</th>    
                <th>Status</th>
                <th>Stall</th>
                <th>Item</th>
                <th>Size</th>
                <th>Price (S$)</th>
                <th>Qty</th>
                <th>Subtotal (S$)</th>
              </tr>
            
              <?php foreach ($o['items'] as $it): ?>
                <tr>
                  <td><?php echo htmlspecialchars($o['order_id']); ?></td>
                  <td><?php echo htmlspecialchars($o['order_date']); ?></td>
                  <td><?php echo htmlspecialchars($o['order_status']); ?></td>
                  <td><?php echo htmlspecialchars($it['stall']); ?></td>
                  <td><?php echo htmlspecialchars($it['item_name']); ?></td>
                  <td><?php echo htmlspecialchars($it['size']); ?></td>
                  <td><?php echo number_format((float)$it['price'], 2); ?></td>
                  <td><?php echo (int)$it['quantity']; ?></td>
                  <td><?php echo number_format((float)$it['subtotal'], 2); ?></td>
                </tr>
              <?php endforeach; ?>
            
          </table>
          <br>
          <div class="order-total">Total Paid: S$ <?php echo number_format((float)$o['total_price'], 2); ?></div>
          <br>
        </div>
      <?php endforeach; ?>

      <a href="order.html" class="feedback-button">Return to Order</a>
    <?php endif; ?>
  </div>
</div>

</body>
</html>
