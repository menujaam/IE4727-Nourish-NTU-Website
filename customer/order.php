<?php
// order.php - Dynamic prices with existing structure

// Check if we're in customer folder 
if (file_exists("../stall/scripts/dbconnect.php")) {
    include "../stall/scripts/dbconnect.php";
} elseif (file_exists("scripts/dbconnect.php")) {
    include "scripts/dbconnect.php";
} else {
    die("Error: Cannot find dbconnect.php. Please check the file path.");
}

// Map your hardcoded item codes to database item names
$itemMapping = [
    'gcs' => ['name' => 'Grilled Chicken Salad', 'stall' => 'Crowded Bowl'],
    'vs' => ['name' => 'Vegetarian Salad', 'stall' => 'Crowded Bowl'],
    'ss' => ['name' => 'Salmon Salad', 'stall' => 'Crowded Bowl'],
    'cr' => ['name' => 'Chicken Rice', 'stall' => 'Koufu'],
    'laksa' => ['name' => 'Laksa', 'stall' => 'Koufu'],
    'fs' => ['name' => 'Fish Soup', 'stall' => 'Koufu'],
    'bs' => ['name' => 'Blueberry Smoothie', 'stall' => 'NTU Smoothie Bar'],
    'bb' => ['name' => 'Banana Boost', 'stall' => 'NTU Smoothie Bar'],
    'mm' => ['name' => 'Mango Magic', 'stall' => 'NTU Smoothie Bar']
];

// Fetch all prices from database
$prices = [];
$query = "SELECT 
    mi.item_name,
    s.stall_name,
    isp.item_size_name,
    isp.item_size_price
FROM menu_items mi
JOIN item_sizes_prices isp ON mi.item_id = isp.item_id
JOIN stalls s ON mi.stall_id = s.stall_id";

$result = $conn->query($query);

while($row = $result->fetch_assoc()) {
    $key = $row['stall_name'] . '|' . $row['item_name'] . '|' . $row['item_size_name'];
    $prices[$key] = $row['item_size_price'];
}

// Helper function to get price
function getPrice($itemCode, $size, $itemMapping, $prices) {
    $item = $itemMapping[$itemCode];
    $key = $item['stall'] . '|' . $item['name'] . '|' . $size;
    return isset($prices[$key]) ? $prices[$key] : 0;
}

// Get all prices for your items
$itemPrices = [];
foreach ($itemMapping as $code => $info) {
    $itemPrices[$code] = [
        'regular' => getPrice($code, 'Regular', $itemMapping, $prices),
        'upsize' => getPrice($code, 'Upsized', $itemMapping, $prices)
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Order Form</title>
    <meta charset="utf-8">
    <link rel="stylesheet" href="../style.css">
    <script type="text/javascript" src="ordervalidation.js"></script>
</head>

<body>
<div id="wrapper">
    <header></header>

    <nav>
        <b>
            <a href="index.html"><span class="notcurrentpage">Home</span></a> &nbsp; 
            <a href="update_menu.php"><span class="notcurrentpage">Menu</span></a> &nbsp; 
            <a href="order.php"><span class="currentpage">Order</span></a> &nbsp; 
            <a href="feedback.html"><span class="notcurrentpage">Your Feedback</span></a>
        </b>
    </nav>

    <div>
        <form id="search_order_form" action="search_order.php" method="post">
            <fieldset class="customer-info">
                <legend>Track Your Orders</legend>
                <p>
                    <label for="SearchEmail">Email: </label>
                    <input type="email" name="SearchEmail" id="SearchEmail" size="30" required placeholder="Please enter your email to view your orders...">
                    <input type="submit" name="search_orders" value="Find Your Orders" class="previous-orders">
                </p>
            </fieldset>
        </form>
    </div>

    <div>
        <form id="order_form" action="order_checkout.php" method="post">
            <!--Customer's Info-->
            <fieldset class="customer-info">
                <legend>Your Information</legend>
                <p>
                    <label for="CustomerName">* Name: </label>
                    <input type="text" name="CustomerName" id="CustomerName" size="30" required placeholder="Enter your name here...">
                    <br><span id="nameError" class="errors"></span><br>
                    
                    <label for="CustomerEmail">* Email: </label>
                    <input type="email" name="CustomerEmail" id="CustomerEmail" size="30" required placeholder="Enter your email here...">
                    <br><span id="emailError" class="errors"></span><br>
                
                    <label for="CustomerPhoneNo">* Mobile Number: </label>
                    <input type="text" name="CustomerPhoneNo" id="CustomerPhoneNo" size="30" required placeholder="Enter your mobile number here...">
                    <br><span id="phonenoError" class="errors"></span><br>

                    <label for="order_type">* Order Type</label>
                    <select id="order_type" name="order_type" required>
                        <option value="">-- Select --</option>
                        <option>Pickup</option>
                        <option>Delivery</option>
                    </select>
                    <br><span id="ordertypeError" class="errors"></span><br>

                    <label for="address">Delivery Address (if Delivery)</label>
                    <input type="text" id="address" name="address" maxlength="200" placeholder="Block, Level, Room">
                    <br><span id="addressError" class="errors"></span><br>
                </p>
            </fieldset>

            <!--Customer's Orders-->
            <table>
                <tr>
                    <th>Stall</th>
                    <th>Items</th>
                    <th>Size</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                </tr>

                <!--Crowded Bowl Order -->
                <tr>
                    <td rowspan="3">
                        <strong>Crowded Bowl</strong><br>
                        <img src="../images/crowedbowl.jpg" alt="Crowded Bowl" width="140">
                    </td>

                    <!--Grilled Chicken Salad -->
                    <td style="text-align: center;">
                        <strong>Grilled Chicken Salad</strong>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <label>
                            <input type="checkbox" id="gcs_regular_check" name="gcs_regular_check" value="<?php echo $itemPrices['gcs']['regular']; ?>">
                            Regular: $<?php echo number_format($itemPrices['gcs']['regular'], 2); ?>
                        </label>
                        <!-- Option 2: Upsized -->
                        <label>
                            <input type="checkbox" id="gcs_upsize_check" name="gcs_upsize_check" value="<?php echo $itemPrices['gcs']['upsize']; ?>">
                            Upsized: $<?php echo number_format($itemPrices['gcs']['upsize'], 2); ?>
                        </label>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="number" id="gcs_regular_qty" name="gcs_regular_qty" size=4 placeholder="Quantity" style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="number" id="gcs_upsize_qty" name="gcs_upsize_qty" size=4 placeholder="Quantity" style="text-align: center;">
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="text" id="gcs_regular_subtotal" name="gcs_regular_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="text" id="gcs_upsize_subtotal" name="gcs_upsize_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;">
                    </td>
                </tr>
                
                <tr>
                    <!-- Vegetarian Salad-->
                    <td style="text-align: center;">
                        <strong>Vegetarian Salad</strong><br>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <label>
                            <input type="checkbox" id="vs_regular_check" name="vs_regular_check" value="<?php echo $itemPrices['vs']['regular']; ?>">
                            Regular: $<?php echo number_format($itemPrices['vs']['regular'], 2); ?>
                        </label>
                        <!-- Option 2: Upsized -->
                        <label>
                            <input type="checkbox" id="vs_upsize_check" name="vs_upsize_check" value="<?php echo $itemPrices['vs']['upsize']; ?>">
                            Upsized: $<?php echo number_format($itemPrices['vs']['upsize'], 2); ?>
                        </label>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="number" id="vs_regular_qty" name="vs_regular_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="number" id="vs_upsize_qty" name="vs_upsize_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;">
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="text" id="vs_regular_subtotal" size="6" name="vs_regular_subtotal" placeholder="$0.00" readonly style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="text" id="vs_upsize_subtotal" size="6" name="vs_upsize_subtotal" placeholder="$0.00" readonly style="text-align: center;">
                    </td>
                </tr>

                <tr>
                    <!-- Salmon Salad-->
                    <td style="text-align: center;">
                        <strong>Salmon Salad</strong><br>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <label>
                            <input type="checkbox" id="ss_regular_check" name="ss_regular_check" value="<?php echo $itemPrices['ss']['regular']; ?>">
                            Regular: $<?php echo number_format($itemPrices['ss']['regular'], 2); ?>
                        </label>
                        <!-- Option 2: Upsized -->
                        <label>
                            <input type="checkbox" id="ss_upsize_check" name="ss_upsize_check" value="<?php echo $itemPrices['ss']['upsize']; ?>">
                            Upsized: $<?php echo number_format($itemPrices['ss']['upsize'], 2); ?>
                        </label>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="number" id="ss_regular_qty" name="ss_regular_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="number" id="ss_upsize_qty" name="ss_upsize_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;">
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="text" id="ss_regular_subtotal" name="ss_regular_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="text" id="ss_upsize_subtotal" name="ss_upsize_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;">
                    </td>
                </tr>
                
                <!--Koufu Order -->
                <tr>
                    <td rowspan="3">
                        <strong>Koufu</strong><br>
                        <img src="../images/koufu.webp" alt="Koufu" width="140">
                    </td>

                    <!-- Chicken Rice -->
                    <td style="text-align: center;">
                        <strong>Chicken Rice</strong>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <label>
                            <input type="checkbox" id="cr_regular_check" name="cr_regular_check" value="<?php echo $itemPrices['cr']['regular']; ?>">
                            Regular: $<?php echo number_format($itemPrices['cr']['regular'], 2); ?>
                        </label>
                        <!-- Option 2: Upsized -->
                        <label>
                            <input type="checkbox" id="cr_upsize_check" name="cr_upsize_check" value="<?php echo $itemPrices['cr']['upsize']; ?>">
                            Upsized: $<?php echo number_format($itemPrices['cr']['upsize'], 2); ?>
                        </label>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="number" id="cr_regular_qty" name="cr_regular_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="number" id="cr_upsize_qty" name="cr_upsize_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;">
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="text" id="cr_regular_subtotal" name="cr_regular_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="text" id="cr_upsize_subtotal" name="cr_upsize_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;">
                    </td>
                </tr>
                
                <tr>
                    <!--Laksa-->
                    <td style="text-align: center;">
                        <strong>Laksa</strong><br>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <label>
                            <input type="checkbox" id="laksa_regular_check" name="laksa_regular_check" value="<?php echo $itemPrices['laksa']['regular']; ?>">
                            Regular: $<?php echo number_format($itemPrices['laksa']['regular'], 2); ?>
                        </label>
                        <!-- Option 2: Upsized -->
                        <label>
                            <input type="checkbox" id="laksa_upsize_check" name="laksa_upsize_check" value="<?php echo $itemPrices['laksa']['upsize']; ?>">
                            Upsized: $<?php echo number_format($itemPrices['laksa']['upsize'], 2); ?>
                        </label>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="number" id="laksa_regular_qty" name="laksa_regular_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="number" id="laksa_upsize_qty" name="laksa_upsize_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;">
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="text" id="laksa_regular_subtotal" name="laksa_regular_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="text" id="laksa_upsize_subtotal" name="laksa_upsize_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;">
                    </td>
                </tr>

                <tr>
                    <!--Fish Soup-->
                    <td style="text-align: center;">
                        <strong>Fish Soup</strong><br>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <label>
                            <input type="checkbox" id="fs_regular_check" name="fs_regular_check" value="<?php echo $itemPrices['fs']['regular']; ?>">
                            Regular: $<?php echo number_format($itemPrices['fs']['regular'], 2); ?>
                        </label>
                        <!-- Option 2: Upsized -->
                        <label>
                            <input type="checkbox" id="fs_upsize_check" name="fs_upsize_check" value="<?php echo $itemPrices['fs']['upsize']; ?>">
                            Upsized: $<?php echo number_format($itemPrices['fs']['upsize'], 2); ?>
                        </label>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="number" id="fs_regular_qty" name="fs_regular_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="number" id="fs_upsize_qty" name="fs_upsize_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;">
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="text" id="fs_regular_subtotal" name="fs_regular_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="text" id="fs_upsize_subtotal" name="fs_upsize_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;">
                    </td>
                </tr>

                <!--NTU Smoothie Bar Order -->
                <tr>
                    <td rowspan="3">
                        <strong>NTU Smoothie Bar</strong><br>
                        <img src="../images/smoothiebar.webp" alt="NTU Smoothie Bar" width="140">
                    </td>

                    <!--Blueberry Smoothie-->
                    <td style="text-align: center;">
                        <strong>Blueberry Smoothie</strong>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <label>
                            <input type="checkbox" id="bs_regular_check" name="bs_regular_check" value="<?php echo $itemPrices['bs']['regular']; ?>">
                            Regular: $<?php echo number_format($itemPrices['bs']['regular'], 2); ?>
                        </label>
                        <!-- Option 2: Upsized -->
                        <label>
                            <input type="checkbox" id="bs_upsize_check" name="bs_upsize_check" value="<?php echo $itemPrices['bs']['upsize']; ?>">
                            Upsized: $<?php echo number_format($itemPrices['bs']['upsize'], 2); ?>
                        </label>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="number" id="bs_regular_qty" name="bs_regular_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="number" id="bs_upsize_qty" name="bs_upsize_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;">
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="text" id="bs_regular_subtotal" name="bs_regular_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="text" id="bs_upsize_subtotal" name="bs_upsize_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;">
                    </td>
                </tr>
                
                <tr>
                    <!--Banana Boost-->
                    <td style="text-align: center;">
                        <strong>Banana Boost</strong><br>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <label>
                            <input type="checkbox" id="bb_regular_check" name="bb_regular_check" value="<?php echo $itemPrices['bb']['regular']; ?>">
                            Regular: $<?php echo number_format($itemPrices['bb']['regular'], 2); ?>
                        </label>
                        <!-- Option 2: Upsized -->
                        <label>
                            <input type="checkbox" id="bb_upsize_check" name="bb_upsize_check" value="<?php echo $itemPrices['bb']['upsize']; ?>">
                            Upsized: $<?php echo number_format($itemPrices['bb']['upsize'], 2); ?>
                        </label>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="number" id="bb_regular_qty" name="bb_regular_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="number" id="bb_upsize_qty" name="bb_upsize_qty" size=4 placeholder="Quantity" min="0" step="1" style="text-align: center;">
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="text" id="bb_regular_subtotal" name="bb_regular_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="text" id="bb_upsize_subtotal" name="bb_upsize_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;">
                    </td>
                </tr>

                <tr>
                    <!--Mango Magic-->
                    <td style="text-align: center;">
                        <strong>Mango Magic</strong><br>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <label>
                            <input type="checkbox" id="mm_regular_check" name="mm_regular_check" value="<?php echo $itemPrices['mm']['regular']; ?>">
                            Regular: $<?php echo number_format($itemPrices['mm']['regular'], 2); ?>
                        </label>
                        <!-- Option 2: Upsized -->
                        <label>
                            <input type="checkbox" id="mm_upsize_check" name="mm_upsize_check" value="<?php echo $itemPrices['mm']['upsize']; ?>">
                            Upsized: $<?php echo number_format($itemPrices['mm']['upsize'], 2); ?>
                        </label>
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="number" id="mm_regular_qty" name="mm_regular_qty" size="6" placeholder="Quantity" min="0" step="1" style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="number" id="mm_upsize_qty" name="mm_upsize_qty" size="6" placeholder="Quantity" min="0" step="1" style="text-align: center;">
                    </td>

                    <td>
                        <!-- Option 1: Regular -->
                        <input type="text" id="mm_regular_subtotal" name="mm_regular_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;"><br><br>
                        <!-- Option 2: Upsized -->
                        <input type="text" id="mm_upsize_subtotal" name="mm_upsize_subtotal" size="6" placeholder="$0.00" readonly style="text-align: center;">
                    </td>
                </tr>

                <tr>
                    <td colspan="1">
                        <input type="submit" name="checkout" value="Check Out" class="checkout">
                    </td>

                    <td colspan="4" style="padding-left: 50%;">
                        <label for="total_price"><strong>Total Price</strong></label>
                        <input type="text" name="total_price" id="total_price" size=10 placeholder="$0.00" readonly style="text-align: center;">
                    </td>
                </tr>
            </table>
        </form>

        <footer>
            Copyright &copy; 2025 Nourish@NTU 
            <br>
            <a href="index.html">nourish@NTU.com</a>
        </footer>
    </div>
</div>
</body>
</html>