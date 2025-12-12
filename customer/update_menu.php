<?php
// menu.php - Dynamic customer menu that fetches from database

// Check if we're in customer folder and admin is at same level
if (file_exists("../stall/scripts/dbconnect.php")) {
    include "../stall/scripts/dbconnect.php";
} elseif (file_exists("scripts/dbconnect.php")) {
    include "scripts/dbconnect.php";
} else {
    die("Error: Cannot find dbconnect.php. Please check the file path.");
}

// Fetch all menu items with their prices organized by stall
$query = "SELECT 
    s.stall_name,
    mi.item_name,
    mi.item_description,
    isp.item_size_name,
    isp.item_size_price
FROM menu_items mi
JOIN item_sizes_prices isp ON mi.item_id = isp.item_id
JOIN stalls s ON mi.stall_id = s.stall_id
ORDER BY s.stall_name, mi.item_name, isp.item_size_price";

$result = $conn->query($query);

// Organize data by stall
$stalls = [];
while($row = $result->fetch_assoc()) {
    $stall_name = $row['stall_name'];
    $item_name = $row['item_name'];
    
    if (!isset($stalls[$stall_name])) {
        $stalls[$stall_name] = [];
    }
    
    if (!isset($stalls[$stall_name][$item_name])) {
        $stalls[$stall_name][$item_name] = [
            'description' => $row['item_description'],
            'prices' => []
        ];
    }
    
    $stalls[$stall_name][$item_name]['prices'][] = [
        'size' => $row['item_size_name'],
        'price' => $row['item_size_price']
    ];
}

// Map stall names to their display info
$stallInfo = [
    'Crowded Bowl' => ['image' => 'crowedbowl.jpg', 'id' => 'crowdedBowlMenu'],
    'Koufu' => ['image' => 'koufu.webp', 'id' => 'koufuMenu'],
    'NTU Smoothie Bar' => ['image' => 'smoothiebar.webp', 'id' => 'smoothieMenu']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Menu</title>
    <meta charset="utf-8">
    <link rel="stylesheet" href="../style.css">
    <script>
        // Show popup (takes ID so you can reuse it)
        function showMenu(menuId) {
        const popup = document.getElementById(menuId);
        popup.classList.add('open');   // adds .open from CSS
        }

       // Hide popup
       function hideMenu(menuId) {
       const popup = document.getElementById(menuId);
       popup.classList.remove('open');
       }

      // Go to order page
      function goToOrder() {
       window.location.href = 'order.html';
     }

    </script>
</head>

<body>
<div id="wrapper">
    <header></header>

    <nav>
        <b>
            <a href="index.html"><span class="notcurrentpage">Home</span></a> &nbsp; 
            <a href="update_menu.php"><span class="currentpage">Menu</span></a> &nbsp; 
            <a href="order.php"><span class="notcurrentpage">Order</span></a> &nbsp; 
            <a href="feedback.html"><span class="notcurrentpage">Your Feedback</span></a>
        </b>
    </nav>

    <div id="box">
        <div class="stores">
            <h2>🍴 Select a Store to View Its Menu</h2>
            
            <?php foreach ($stalls as $stall_name => $items) { 
                if (isset($stallInfo[$stall_name])) {
                    $info = $stallInfo[$stall_name];
            ?>
                <div class="store" onclick="showMenu('<?php echo $info['id']; ?>')">
                    <img src="../images/<?php echo $info['image']; ?>" alt="<?php echo htmlspecialchars($stall_name); ?>" width="100%" height="auto">
                    <h2><?php echo htmlspecialchars($stall_name); ?></h2>
                </div>
            <?php 
                }
            } 
            ?>
        </div>
    </div>

    <!-- Dynamic Popups for each store -->
    <?php foreach ($stalls as $stall_name => $items) { 
        if (isset($stallInfo[$stall_name])) {
            $info = $stallInfo[$stall_name];
    ?>
        <div id="<?php echo $info['id']; ?>" class="menu-popup">
            <div class="menu-content">
                <span class="close-btn" onclick="hideMenu('<?php echo $info['id']; ?>')">&times;</span>
                <h3><?php echo htmlspecialchars($stall_name); ?> Menu</h3>
                <table>
                    <tr>
                        <th>Item</th>
                        <th>Description</th>
                        <th>Cost</th>
                    </tr>
                    
                    <?php foreach ($items as $item_name => $item_data) { ?>
                        <tr>
                            <td>
                                <p><strong><?php echo htmlspecialchars($item_name); ?></strong></p><br>
                            </td>
                            
                            <td>
                                <?php echo htmlspecialchars($item_data['description']); ?>
                            </td>

                            <td>
                                <?php 
                                // Display all price options for this item
                                foreach ($item_data['prices'] as $price_option) {
                                    echo htmlspecialchars($price_option['size']) . ': $' . number_format($price_option['price'], 2);
                                    // Add line break if there are multiple prices
                                    if (count($item_data['prices']) > 1 && $price_option !== end($item_data['prices'])) {
                                        echo '<br>';
                                    }
                                }
                                ?>
                            </td>
                        </tr>
                    <?php } ?>
                </table>
                <br>
                <a href="order.php"><span class="ordernow">Order Now</span></a>
            </div>
        </div>
    <?php 
        }
    } 
    ?>

    <footer>
        Copyright &copy; 2025 Nourish@NTU 
        <br>
        <a href="index.html">nourish@NTU.com</a>
    </footer>
</div>
</body>
</html>