<?php // order.php to display orders for each stall, and only update of order status
include "scripts/dbconnect.php";
session_start();

// check if user is logged in (check session variable) to determine what content to show

if ( !isset($_SESSION['valid_user']) ) {
    header("Location: authmain.php"); // if user is not logged in, redirect to authmain.php
    exit();
}
else {

  // handle form submission at the bottom

  // query how many orders (order IDs exist for the stall)
  // query the items in each order

?>


<! doctype html>
<html lang = "en">
<head>
	<title>Manage Orders</title>
	<meta charset = "utf-8">

  <link rel = "stylesheet" href = "../style.css">

</head>

<body>

<div id = "wrapper">

<header></header>

  <nav>
        <b>
            <a href="authmain.php"><span class = "notcurrentpage">Account</span></a> &nbsp;
            <a href="dashboard.php"><span class = "notcurrentpage">Stall Dashboard</span></a> &nbsp; 
            <a href="menu.php"><span class = "notcurrentpage">Menu and Inventory</span></a> &nbsp; 
            <a href="order.php"><span class = "currentpage">Manage Orders</span></a> &nbsp; 
            <a href="feedback.php"><span class = "notcurrentpage">Your Feedback</span></a>
        </b>
  </nav>


<div> <!-- id = "box" -->


<form id = "order_form" 
action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" 
method="post">

<?php
  // query to find a list of order IDs for the stall
  $query1 = "SELECT DISTINCT orders.order_id, orders.order_status, orders.total_price
              FROM order_items, orders
              WHERE order_items.order_id = orders.order_id
              AND order_items.stall = (SELECT stalls.stall_name FROM stalls WHERE stalls.stall_id = (SELECT stall_users.stall_id FROM stall_users
              WHERE stall_user_username = ? AND stall_user_id = ?))";

  $stmt = $conn->prepare($query1); // use $conn from dbconnect.php
  $stmt->bind_param('si', $_SESSION['valid_user'], $_SESSION['valid_user_id']); // bind to ? in query
  $stmt->execute();

  // store results in $result
  $result1 = $stmt->get_result();

  // for each order ID found:
  while($row1 = $result1->fetch_assoc()) {

?> <!-- print the order status for an order -->

    <fieldset class="customer-info" style="display: flex; justify-content: space-between;">
      <legend> <?php echo "Order #" . $row1['order_id']; ?> </legend> <!-- retrieve order ID and display accordingly -->
    <div>

    <!-- update order status first before displaying order info -->
    <?php
      // handle form submission if user is logged in (think it might not work 'cause of the loop)
      if($_SERVER["REQUEST_METHOD"] == "POST") {
        $submittedOption = "new_order_status_" . $row1['order_id']; // name of select field
        
        if (isset($_POST[$submittedOption])) {
          $new_order_status = $_POST[$submittedOption];

          $query3 = "UPDATE orders
                SET order_status = ?
                WHERE orders.order_id = ?";

          $stmt = $conn->prepare($query3); // use $conn from dbconnect.php
          $stmt->bind_param('si', $new_order_status, $row1['order_id']); // bind to ? in query
          $stmt->execute();

          // echo "<p> Order #" . $row1['order_id'] . ": Order Status updated to " . $new_order_status . ".</p>";
          echo '<div class="alert">';
          echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
          echo "<p> Order #" . $row1['order_id'] . ": Order Status updated to " . $new_order_status . ".</p>";
          echo '</div>';
        }

        //echo "<p>Stall information updated successfully!</p>";
      }

    ?>

  <!-- check current order status and select the current order status (dropdown) -->

      <p>
      <label for="<?php echo "new_order_status_" . $row1['order_id']; ?>">Order Status: </label>
      <select name = "<?php echo "new_order_status_" . $row1['order_id']; ?>" id = "<?php echo "new_order_status_" . $row1['order_id']; ?>" class="tag-select">
        <option value = "Pending" <?php if ($row1['order_status'] == 'Pending') {echo "selected";} ?>>Pending</option>
        <option value = "Preparing" <?php if ($row1['order_status'] == 'Preparing') {echo "selected";} ?>>Preparing</option>  
        <option value = "Ready" <?php if ($row1['order_status'] == 'Ready') {echo "selected";} ?>>Ready</option>
        <option value = "Completed" <?php if ($row1['order_status'] == 'Completed') {echo "selected";} ?>>Completed</option>
        <option value = "Cancelled" <?php if ($row1['order_status'] == 'Cancelled') {echo "selected";} ?>>Cancelled</option>
      </select>
      <br><br>
    
      <!-- submit button's name includes the order ID to identify which order should be updated -->
      <input type="submit" name="<?php echo "update_order_" . $row1['order_id']; ?>" value="Update Order Status" class="checkout" style="margin-left: auto; width: auto; background: #17542A;">
  </p>

  </div>

  


  <?php // query for each item in the order
  
    // query each menu item's size and price options
      $query2 = "SELECT DISTINCT order_items.item_name, order_items.size, order_items.price, order_items.quantity, order_items.subtotal
              FROM order_items, orders
              WHERE order_items.order_id = ?
              AND order_items.stall = (SELECT stalls.stall_name FROM stalls WHERE stalls.stall_id = (SELECT stall_users.stall_id FROM stall_users
              WHERE stall_user_username = ? AND stall_user_id = ?))";

      $stmt = $conn->prepare($query2); // use $conn from dbconnect.php
      $stmt->bind_param('isi', $row1['order_id'], $_SESSION['valid_user'], $_SESSION['valid_user_id']); // bind to ? in query
      $stmt->execute();

      // store results in $result
      $result2 = $stmt->get_result();  

      ?>

      <div>
        <table>

          <tr>
            <th>Item</th>
            <th>Size</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
          </tr>

      <?php

      while($row2 = $result2->fetch_assoc()) {
        // print out each item's details
        
        ?>

          <tr>
            <td> <?php echo $row2['item_name']; ?> </td>
            <td> <?php echo $row2['size']; ?> </td>
            <td> <?php echo "$" . $row2['price']; ?> </td>
            <td> <?php echo $row2['quantity']; ?> </td>
            <td> <?php echo "$" . $row2['subtotal']; ?> </td>
          </tr>

        <?php


      } // end of item loop


      ?>
        <tr>
          <td colspan = "5" style="text-align: right;"><?php echo "Total: $" . $row1['total_price']; ?></td>
        </tr>
        
        </table>
      </div>

      <?php


  ?>


  </fieldset> <!-- end fieldset for each order ID -->

<?php

  } // end of loop for each order ID


?>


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



<?php


}


?>
