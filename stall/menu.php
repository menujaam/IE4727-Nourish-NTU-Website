<?php // menu.php to display menu information as retrieved from database
include "scripts/dbconnect.php";
session_start();

// check if there are letters
function hasLetter($str) {
  // This regex pattern searches for at least one occurrence of a-z or A-Z
  return preg_match('/[a-zA-Z]/', $str);
}


if ( !isset($_SESSION['valid_user']) ) {
    header("Location: authmain.php"); // if user is not logged in, redirect to authmain.php
    exit();
}
else {

  // if user is logged in, display web page to show current item info and update it if necessary

  ?>

  <! doctype html>
  <html lang = "en">
  <head>
    <title>Menu and Inventory</title>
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
              <a href="menu.php"><span class = "currentpage">Menu and Inventory</span></a> &nbsp; 
              <a href="order.php"><span class = "notcurrentpage">Manage Orders</span></a> &nbsp; 
              <a href="feedback.php"><span class = "notcurrentpage">Your Feedback</span></a>
          </b>
  </nav>

  <div style="width: auto;">

    <form id = "update_menu_form" 
    action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" 
    method="post">


  <?php


  // if user is logged in, query to obtain an initial list of the stall's menu items (to do initial delete and update first)
  $query1 = "SELECT item_id, item_name, item_description 
              FROM menu_items
              WHERE menu_items.stall_id = (SELECT stall_users.stall_id FROM stall_users
              WHERE stall_user_username = ? AND stall_user_id = ?)";

  $stmt = $conn->prepare($query1); // use $conn from dbconnect.php
  $stmt->bind_param('si', $_SESSION['valid_user'], $_SESSION['valid_user_id']); // bind to ? in query
  $stmt->execute();

  // store results in $result
  $result1 = $stmt->get_result();    

  // for each row of menu items
  while($row1 = $result1->fetch_assoc()) {

    // query each menu item's size and price options
      $query2 = "SELECT item_size_price_id, item_size_name, item_size_price 
                  FROM item_sizes_prices, menu_items
                  WHERE menu_items.item_id = item_sizes_prices.item_id
                  AND menu_items.item_id = ?";

      $stmt = $conn->prepare($query2); // use $conn from dbconnect.php
      $stmt->bind_param('i', $row1['item_id']); // bind to ? in query
      $stmt->execute();

      // store results in $result
      $result2 = $stmt->get_result();  

      while($row2 = $result2->fetch_assoc()) {

        // save some variable names to make things easier
        $itemName = "ItemName" . $row1['item_id'];
        $itemDesc = "ItemDesc" . $row1['item_id'];

        $item_id_size_name = "size_name" . $row2['item_size_price_id'];
        $item_id_size_price = "size_price" . $row2['item_size_price_id']; 


        // check if update item or delete item are pressed
        if($_SERVER["REQUEST_METHOD"] == "POST") {


          // if button to delete an item is pressed
          if( isset($_POST["delete_item_" . $row1['item_id']]) ) {

            // query each menu item's size and price options
            $query3 = "DELETE FROM menu_items
                        WHERE menu_items.item_id = ?";

            $stmt = $conn->prepare($query3); // use $conn from dbconnect.php
            $stmt->bind_param('i', $row1['item_id']); // bind to ? in query
            $stmt->execute();


            //echo "Item Deleted: " . $row1['item_id']; // to-do: change to alert
            // alert that stall info updated
            echo '<div class="alert">';
            echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
            echo "Item Deleted: " . $row1['item_id'];
            echo '</div>';
          } // end of deleting logic


          // if button to update an item is pressed
          if( isset($_POST["update_item_" . $row1['item_id']]) ) {

            // check if fields have acceptable values (all are required)
            $isValid = true;
            $errors = array(); // empty array to store errors, show alert with all the errors

            if( !isset($_POST[$itemName]) || !hasLetter($_POST[$itemName]) ) { // if item name is not set and doesn't contain any letters
              $isValid = false;
              $errors[] = "Please ensure that item #" . $row1['item_id'] . " has letters in its name.";
            }

            if ( !isset($_POST[$item_id_size_price]) || floatval($_POST[$item_id_size_price]) <= 0) { // if price is invalid
              $isValid = false;
              $errors[] = "Please ensure that item #" . $row1['item_id'] . ", size option " . $row2['item_size_name'] . " has a price more than $0.00.";
            }
            
            
            // after checking everything, if all valid, update item
            if($isValid) {
              // query each menu item's size and price options
              $query4 = "UPDATE menu_items
                          SET item_name = ?, item_description = ?
                          WHERE menu_items.item_id = ?";

              $stmt = $conn->prepare($query4); // use $conn from dbconnect.php
              $stmt->bind_param('ssi', $_POST[$itemName], $_POST[$itemDesc], $row1['item_id']); // bind to ? in query
              $stmt->execute();

              // store results in $result
              //$result2 = $stmt->get_result();

              $query5 = "UPDATE item_sizes_prices
                          SET item_size_name = ?, item_size_price = ?
                          WHERE item_sizes_prices.item_id = ?
                          AND item_sizes_prices.item_size_price_id = ?";

              $stmt = $conn->prepare($query5); // use $conn from dbconnect.php
              $stmt->bind_param('ssii', $_POST[$item_id_size_name], $_POST[$item_id_size_price], $row1['item_id'], $row2['item_size_price_id']); // bind to ? in query
              $stmt->execute();

              //echo "Item Updated: " . $row1['item_id']; // to-do: change to alert
              // alert that stall info updated
              echo '<div class="alert">';
              echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
              echo "Item Updated: " . $row1['item_id'];
              echo '</div>';
            }


            // if a new size and price option is to be added
            if( isset($_POST["new_" . $item_id_size_name]) && isset($_POST["new_" . $item_id_size_price]) ) {
              $newSizeName = $_POST["new_" . $item_id_size_name];
              $newSizePrice = $_POST["new_" . $item_id_size_price];

              // if entered size and price are valid, go ahead and update
              if( hasLetter($newSizeName) && floatval($newSizePrice) > 0  ) {

                $query6 = "INSERT INTO item_sizes_prices (item_id, item_size_name, item_size_price) VALUES
                          (?, ?, ?)";

                $stmt = $conn->prepare($query6); // use $conn from dbconnect.php
                $stmt->bind_param('isd', $row1['item_id'], $newSizeName, $newSizePrice); // bind to ? in query
                $stmt->execute();

                //echo "Size and Price Added: " . $newSizeName . ", " . $newSizePrice; // to-do: change to alert
                // alert that stall info updated
                echo '<div class="alert">';
                echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
                echo "Size and Price Added: " . $newSizeName . ", " . $newSizePrice;
                echo '</div>';
              }
              else {
                // alert that stall info updated
                echo '<div class="alert" style = "background-color: red;">';
                echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
                echo "Unable to add new size and price. Please enter at least 1 letter for the new size name and a price more than $0.00.";
                echo '</div>';
              }

            } // end of adding new size and price option




          } // end of 'Update Item' button


          // if delete size and price option is pressed
          if ( isset($_POST["delete_size_price_" . $row2['item_size_price_id']]) ) {
            
            $query7 = "DELETE FROM item_sizes_prices
                        WHERE item_size_price_id = ?";

            $stmt = $conn->prepare($query7); // use $conn from dbconnect.php
            $stmt->bind_param('i', $row2['item_size_price_id']); // bind to ? in query
            $stmt->execute();

            
            // alert that stall info updated
            echo '<div class="alert">';
            echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
            echo "Size and Price Deleted."; // to-do: change to alert
            echo '</div>';

          } // finish deleting size and price option

          // if new menu item is added
          if ( isset($_POST['AddNewMenuItem']) ) {
            // save relevant variables
            $newItemName = $_POST['AddItemName'];
            $newItemDesc = $_POST['AddItemDesc'];
            $newItemSizeName = $_POST['AddItemSizeName'];
            $newItemSizePrice = $_POST['AddItemSizePrice'];

            // check all inputs are valid
            if ( hasLetter($newItemName) && hasLetter($newItemDesc) && hasLetter($newItemSizeName) && floatval($newItemSizePrice) > 0 ) {
              $query6 = "INSERT INTO menu_items (stall_id, item_name, item_description) VALUES
                          ((SELECT stall_users.stall_id FROM stall_users WHERE stall_user_id = ? LIMIT 1), ?, ?)";

              $stmt = $conn->prepare($query6); // use $conn from dbconnect.php
              $stmt->bind_param('iss', $_SESSION['valid_user_id'], $newItemName, $newItemDesc); // bind to ? in query
              $stmt->execute();

              $newItemID = $stmt->insert_id; // get the new item's ID

              $query6 = "INSERT INTO item_sizes_prices (item_id, item_size_name, item_size_price) VALUES
                          (?, ?, ?)";

              $stmt = $conn->prepare($query6); // use $conn from dbconnect.php
              $stmt->bind_param('isd', $newItemID, $newItemSizeName, $newItemSizePrice); // bind to ? in query
              $stmt->execute();

              //echo "New Menu Item Added"; // to-do: change to alert
              // alert that stall info updated
              echo '<div class="alert">';
              echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
              echo "New Menu Item Added";
              echo '</div>';

            }
            else {
              echo '<div class="alert" style = "background-color: red;">';
              echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
              echo "Unable to add new menu item. Please enter at least 1 letter for name, description and size, and a price more than $0.00";
              echo '</div>';
            }


          } // finish adding new menu item





        }

      } // end of inner loop

  } // end of outer loop







  // button for adding menu items
  ?><!--
    <div class = "centrealign">
      <input type="submit" 
      name="<?php echo "add_new_menu_item"; ?>" 
      value="+ Add New Menu Item" 
      class="checkout" style="margin-left: 0;"> 
    </div>  -->
  <?php

  // to-do: handle form submission (update menu information)
  if($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // check which button was pressed:
    // add new menu item / within item: delete size and price option, add new size and price option, update item, delete item
    if(isset($_POST["add_new_menu_item"])) { // name of button: add_new_menu_item

      ?> <!-- print an empty fieldset -->
      
      <fieldset class="stall-info">
        <legend> New Menu Item </legend>

        <label for="AddItemName">Item Name: </label>
        <input type="text" name="AddItemName" id="AddItemName" size="30" maxlength = "50" required placeholder="Enter an item name...">

        <label for="AddItemDesc">Item Name: </label>
        <textarea name="AddItemDesc" id="AddItemDesc" rows="4" cols="30" maxlength = "200" required>Enter an item description...</textarea>

        <table>
          <tr>
            <td>
                <label for="AddItemSizeName">Size: </label>
                <input type="text" name="AddItemSizeName" id="AddItemSizeName" size="30" maxlength = "50" required placeholder="Enter an item size name...">
            </td>

            <td>
                <label for="AddItemSizePrice">Price: $</label>
                <input type="text" name="AddItemSizePrice" id="AddItemSizePrice" size="30" maxlength = "6" required placeholder="Enter a price...">
            </td>
          </tr>
        </table>

        <input type="submit" 
            name="AddNewMenuItem" 
            value="+ Add New Menu Item" 
            class="checkout" style="margin-left: auto; width: auto; background: #17542A;">

      </fieldset>

      <?php

    }  
  
  } // end of handling add new menu item


    // run the same query after deletes and updates are complete to begin printing items
    $query1 = "SELECT item_id, item_name, item_description 
                FROM menu_items
                WHERE menu_items.stall_id = (SELECT stall_users.stall_id FROM stall_users
                WHERE stall_user_username = ? AND stall_user_id = ?)";

    $stmt = $conn->prepare($query1); // use $conn from dbconnect.php
    $stmt->bind_param('si', $_SESSION['valid_user'], $_SESSION['valid_user_id']); // bind to ? in query
    $stmt->execute();

    // store results in $result
    $result1 = $stmt->get_result();
    // for each row of menu items


  while($row1 = $result1->fetch_assoc()) {

    ?>

    <fieldset class="stall-info">
      <!-- "ItemName" . $row1['item_id'] -->
      <?php $itemName = "ItemName" . $row1['item_id']; ?>
      <legend> <?php echo "Item #" . $row1['item_id'] . ': <input type="text" name="' . $itemName . '" id="' . $itemName . '" size="30" maxlength = "50" required value="' . $row1['item_name'] . '">' ; ?> </legend>

      <!-- "ItemDesc" . $row1['item_id'] -->
      <?php $itemDesc = "ItemDesc" . $row1['item_id']; ?>
      <label for="<?php echo $itemDesc; ?>">Item Description: </label>
      <textarea name="<?php echo $itemDesc; ?>" id="<?php echo $itemDesc; ?>" rows="4" cols="30" maxlength = "200" required><?php echo $row1['item_description']; ?></textarea>

      <div>

      <table>

        <tr>
          <th>Size</th>
          <th>Price ($)</th>
          <th>Action</th>
        </tr>

    <?php

      // query each menu item's size and price options
      $query2 = "SELECT item_size_price_id, item_size_name, item_size_price 
                  FROM item_sizes_prices, menu_items
                  WHERE menu_items.item_id = item_sizes_prices.item_id
                  AND menu_items.item_id = ?";

      $stmt = $conn->prepare($query2); // use $conn from dbconnect.php
      $stmt->bind_param('i', $row1['item_id']); // bind to ? in query
      $stmt->execute();

      // store results in $result
      $result2 = $stmt->get_result();  

      while($row2 = $result2->fetch_assoc()) {
        // echo "Size: " . $row2['item_size_name'] . ", Price: $" . $row2['item_size_price'] . ".";
        // name of inputs: size_name_[item_id]_[index] or size_price_[item_id]_[index]

        ?>

          <?php 
            $item_id_size_name = "size_name" . $row2['item_size_price_id'];
            $item_id_size_price = "size_price" . $row2['item_size_price_id'];
          ?>

          <tr>
            <td>
              <input type="text" 
              name="<?php echo $item_id_size_name; ?>" 
              id="<?php echo $item_id_size_name; ?>"
              size="30" maxlength = "50" required 
              value="<?php echo $row2['item_size_name']; ?>">
            </td>

            <td>
              <input type="text" 
              name="<?php echo $item_id_size_price; ?>" 
              id="<?php echo $item_id_size_price; ?>"
              size="6" maxlength = "6" required 
              value="<?php echo $row2['item_size_price']; ?>">
            </td>

            <td>
              <!-- button to delete size/price -->
              <input type="submit" 
              name="<?php echo "delete_size_price_" . $row2['item_size_price_id']; ?>" 
              value="Delete Size and Price Option" 
              class="checkout" style="margin-left: auto; width: auto; background: #541726ff;">
            </td>
          </tr>

        <?php 


      } // end of loop for size option and price

      ?>

        <?php // handle if user wants to add a new size and price option: print an extra row

          if($_SERVER["REQUEST_METHOD"] == "POST") {
            if(isset($_POST["add_size_price_" . $row1['item_id']])) {

              ?>

              <tr>
                <td>
                  <input type="text" 
                  name="<?php echo "new_size_name_" . $row1['item_id']; ?>" 
                  id="<?php echo "new_size_name_" . $row1['item_id']; ?>"
                  size="30" maxlength = "50" required 
                  placeholder="Size Name...">
                </td>

                <td>
                  <input type="text" 
                  name="<?php echo "new_size_price_" . $row1['item_id']; ?>" 
                  id="<?php echo "new_size_price_" . $row1['item_id']; ?>"
                  size="6" maxlength = "6" required 
                  placeholder="0.00">
                </td>

                <td>
                  Please use the 'Update Item' button to save this new size and price option.
                </td>
              </tr>


              <?php

            }
          }

        ?> <!-- end of handling add new size and price option -->

        <tr>
          <td colspan = "3"> <!-- button to add new size and price option -->
            <input type="submit" 
            name="<?php echo "add_size_price_" . $row1['item_id']; ?>" 
            value="+ Add New Size and Price Option" 
            class="checkout" style="margin-left: auto; width: auto; background: #17542A;">
          </td>
        </tr>


        </table>
        </div> <!-- div contains table of size and price options -->

        <div>
          <!-- button to update/delete entire item -->
          <input type="submit" 
          name="<?php echo "update_item_" . $row1['item_id']; ?>" 
          value="Update Item" 
          class="checkout" style="margin-left: auto; width: auto; background: #17542A;">

          <input type="submit" 
          name="<?php echo "delete_item_" . $row1['item_id']; ?>" 
          value="Delete Item" 
          class="checkout" style="margin-left: auto; width: auto; background: #541726ff;">
        </div>

        </fieldset> <!-- 1 fieldset per menu item -->
      <?php


  } // end of loop for 1 menu item


  
  




?>





</form>


<footer>
       Copyright &copy; 2025 Nourish@NTU 
       <br>
       <a href="index.html">nourish@NTU.com</a>
 </footer>
</div>

</body>
</html>



<?php

} // end of else (case where user is logged in)

?>
