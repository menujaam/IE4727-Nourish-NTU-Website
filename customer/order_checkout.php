<?php

// Database configuration
$host = 'localhost';
$dbname = 'nourishntu';
$username = 'f32ee'; // Change this to your database username
$password = 'f32ee'; // Change this to your database password

// Create connection
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Sanitize customer information
    $customerName = htmlspecialchars(trim($_POST['CustomerName']));
    $customerEmail = htmlspecialchars(trim($_POST['CustomerEmail']));
    $customerPhone = htmlspecialchars(trim($_POST['CustomerPhoneNo']));
    $orderType = htmlspecialchars(trim($_POST['order_type']));
    $address = isset($_POST['address']) ? htmlspecialchars(trim($_POST['address'])) : '';
    
    // Calculate total price
    $totalPrice = 0;
    $orderItems = array();
    
    // Define all menu items
    $items = array(
        'gcs' => 'Grilled Chicken Salad',
        'vs' => 'Vegetarian Salad',
        'ss' => 'Salmon Salad',
        'cr' => 'Chicken Rice',
        'laksa' => 'Laksa',
        'fs' => 'Fish Soup',
        'bs' => 'Blueberry Smoothie',
        'bb' => 'Banana Boost',
        'mm' => 'Mango Magic'
    );
    
    $stalls = array(
        'gcs' => 'Crowded Bowl',
        'vs' => 'Crowded Bowl',
        'ss' => 'Crowded Bowl',
        'cr' => 'Koufu',
        'laksa' => 'Koufu',
        'fs' => 'Koufu',
        'bs' => 'NTU Smoothie Bar',
        'bb' => 'NTU Smoothie Bar',
        'mm' => 'NTU Smoothie Bar'
    );
    
    // Process each item
    foreach ($items as $code => $name) {
        // Check regular size
        if (isset($_POST[$code . '_regular_check']) && isset($_POST[$code . '_regular_qty']) && $_POST[$code . '_regular_qty'] > 0) {
            $price = floatval($_POST[$code . '_regular_check']);
            $qty = intval($_POST[$code . '_regular_qty']);
            $subtotal = $price * $qty;
            $totalPrice += $subtotal;
            
            $orderItems[] = array(
                'stall' => $stalls[$code],
                'item' => $name,
                'size' => 'Regular',
                'price' => $price,
                'quantity' => $qty,
                'subtotal' => $subtotal
            );
        }
        
        // Check upsize
        if (isset($_POST[$code . '_upsize_check']) && isset($_POST[$code . '_upsize_qty']) && $_POST[$code . '_upsize_qty'] > 0) {
            $price = floatval($_POST[$code . '_upsize_check']);
            $qty = intval($_POST[$code . '_upsize_qty']);
            $subtotal = $price * $qty;
            $totalPrice += $subtotal;
            
            $orderItems[] = array(
                'stall' => $stalls[$code],
                'item' => $name,
                'size' => 'Upsized',
                'price' => $price,
                'quantity' => $qty,
                'subtotal' => $subtotal
            );
        }
    }
    
    // Insert order into database
    if (!empty($orderItems)) {
        try {
            // Insert into orders table
            $stmt = $conn->prepare("INSERT INTO orders (customer_name, customer_email, customer_phone, order_type, delivery_address, total_price, order_date) 
                                   VALUES (:name, :email, :phone, :order_type, :address, :total, NOW())");
            
            $stmt->bindParam(':name', $customerName);
            $stmt->bindParam(':email', $customerEmail);
            $stmt->bindParam(':phone', $customerPhone);
            $stmt->bindParam(':order_type', $orderType);
            $stmt->bindParam(':address', $address);
            $stmt->bindParam(':total', $totalPrice);
            
            $stmt->execute();
            $orderId = $conn->lastInsertId();
            
            // Insert order items
            $stmt = $conn->prepare("INSERT INTO order_items (order_id, stall, item_name, size, price, quantity, subtotal) 
                                   VALUES (:order_id, :stall, :item, :size, :price, :qty, :subtotal)");
            
            foreach ($orderItems as $item) {
                $stmt->bindParam(':order_id', $orderId);
                $stmt->bindParam(':stall', $item['stall']);
                $stmt->bindParam(':item', $item['item']);
                $stmt->bindParam(':size', $item['size']);
                $stmt->bindParam(':price', $item['price']);
                $stmt->bindParam(':qty', $item['quantity']);
                $stmt->bindParam(':subtotal', $item['subtotal']);
                $stmt->execute();
            }
            
            // Success page
            ?>
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <title>Order Confirmation</title>
                <link rel="stylesheet" href="../style.css">
            </head>
            <body>
                <header></header>
                
                <div id ="wrapper">
                    <div class= "confirmation-box">
                    <h1>Order Confirmed!</h1>
                    <div class="order-summary">
                        <h2>Customer Information</h2>
                        <p><strong>Order ID:</strong> <?php echo $orderId; ?></p>
                        <p><strong>Name:</strong> <?php echo $customerName; ?></p>
                        <p><strong>Email:</strong> <?php echo $customerEmail; ?></p>
                        <p><strong>Phone:</strong> <?php echo $customerPhone; ?></p>
                        <p><strong>Order Type:</strong> <?php echo $orderType; ?></p>
                        <?php if ($orderType == 'Delivery' && !empty($address)): ?>
                            <p><strong>Delivery Address:</strong> <?php echo $address; ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <h2>Order Details</h2>
                    <table>
                        <tr>
                            <th>Stall</th>
                            <th>Item</th>
                            <th>Size</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                        </tr>
                        <?php foreach ($orderItems as $item): ?>
                        <tr>
                            <td><?php echo $item['stall']; ?></td>
                            <td><?php echo $item['item']; ?></td>
                            <td><?php echo $item['size']; ?></td>
                            <td>$<?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="5" style="text-align: right;">Total:</td>
                            <td>$<?php echo number_format($totalPrice, 2); ?></td>
                        </tr>
                    </table>
                    
                    <p style="text-align:center">Thank you for your order! You will receive a confirmation email shortly.</p>
                    <a href="index.html" class="btn-home">Return to Home</a>
                </div>
            </body>
            </html>
            <?php
            
        } catch(PDOException $e) {
            echo "Error: " . $e->getMessage();
        }
    } else {
        echo "<h2>Error: No items ordered!</h2>";
        echo '<a href="order.html">Go back to order form</a>';
    }
}

$conn = null;
?>