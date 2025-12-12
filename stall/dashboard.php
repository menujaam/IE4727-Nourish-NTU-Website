<?php // dashboard.php to display stall information as retrieved from database
include "scripts/dbconnect.php"; // do I need to do this? yes right, not just include authmain (because we want to query later)
session_start();

// check if user is logged in (check session variable) to determine what content to show

if ( !isset($_SESSION['valid_user']) ) {
    header("Location: authmain.php"); // if user is not logged in, redirect to authmain.php (redirect, not include)
    exit();
    //include "authmain.php";
}
else {
    //echo "<p>Logged in as " . $_SESSION['valid_user'] . " with user id " . $_SESSION['valid_user_id'] . ".</p>"; // print out for testing
    // alert that user has been logged in
    echo '<div class="alert">';
    echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
    echo "<p>Logged in as " . $_SESSION['valid_user'] . ".</p>";
    echo '</div>';

    // query for stall information, then save them to be used later
    $query = "SELECT stall_name, stall_description, stall_mobile_number, stall_email, stall_opening_hours 
                FROM stalls
                WHERE stalls.stall_id = (SELECT stall_users.stall_id FROM stall_users
                WHERE stall_user_username = ? AND stall_user_id = ?)";

    $stmt = $conn->prepare($query); // use $conn from dbconnect.php
    $stmt->bind_param('si', $_SESSION['valid_user'], $_SESSION['valid_user_id']); // bind to ? in query
    $stmt->execute();

    // store results in $result
    $result = $stmt->get_result();  
    //$num_results = $result->num_rows;
    $row = $result->fetch_assoc();

    // if form is submitted, validate updates, show messages (updated/error), update database
    if($_SERVER["REQUEST_METHOD"] == "POST") {
        // run javascript validation?
        
        // save inputs as variables
        $StallName = htmlspecialchars($_POST['StallName']);
        $StallDescription = htmlspecialchars($_POST['StallDescription']);
        $StallPhoneNo = htmlspecialchars($_POST['StallPhoneNo']);
        $StallEmail = htmlspecialchars($_POST['StallEmail']);
        $StallOpeningHours = htmlspecialchars($_POST['StallOpeningHours']);
        
        $errors = array(); // initialize array to store errors
        
        // validate inputs
        $isValid = true;

        if ( !preg_match("/[a-zA-Z]/", $StallName) ) {
            $isValid = false;
            array_push($errors, "Stall Name: Must contain letters.");
        }

        if ( !preg_match("/[a-zA-Z]/", $StallDescription) ) {
            $isValid = false;
            array_push($errors, "Stall Description: Must contain letters.");
        }

        if ( !preg_match("/\d/", $StallPhoneNo) ) {
            $isValid = false;
            array_push($errors, "Stall Mobile Number: Must contain numbers.");
        }

        if ( !preg_match("/[a-zA-Z]/", $StallOpeningHours) ) {
            $isValid = false;
            array_push($errors, "Stall Opening Hours: Must contain letters.");
        }

        if($isValid) {
            // if everything is valid, proceed to update database, and then show system prompt: updated stall info
            $query = "UPDATE stalls SET
                        stall_name = ?,
                        stall_description = ?,
                        stall_mobile_number = ?,
                        stall_email = ?,
                        stall_opening_hours = ?
                        WHERE stalls.stall_id = (SELECT stall_users.stall_id FROM stall_users
                        WHERE stall_user_username = ?)";

            $stmt = $conn->prepare($query); // use $conn from dbconnect.php
            $stmt->bind_param('ssssss', $StallName, $StallDescription, $StallPhoneNo, $StallEmail, $StallOpeningHours, $_SESSION['valid_user']); // bind to ? in query
            $stmt->execute();

            // alert that stall info updated
            echo '<div class="alert">';
            echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
            echo "<p>Stall information updated successfully!</p>";
            echo '</div>';

            // query for stall information, then save them to be used later (re-run query to display updated information)
            $query = "SELECT stall_name, stall_description, stall_mobile_number, stall_email, stall_opening_hours 
                        FROM stalls
                        WHERE stalls.stall_id = (SELECT stall_users.stall_id FROM stall_users
                        WHERE stall_user_username = ? AND stall_user_id = ?)";

            $stmt = $conn->prepare($query); // use $conn from dbconnect.php
            $stmt->bind_param('si', $_SESSION['valid_user'], $_SESSION['valid_user_id']); // bind to ? in query
            $stmt->execute();

            // store results in $result
            $result = $stmt->get_result();  
            //$num_results = $result->num_rows;
            $row = $result->fetch_assoc();
        }
        else {
            // alert that stall info has errors and was not updated
            echo '<div class="alert" style = "background-color: red;">';
            echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
            echo "<p>Stall information was not updated. Please ensure the following:</p>";
            echo "<ul>";
            foreach($errors as $error) {
                echo "<li>" . $error . "</li>";
            }
            echo "</ul>";
            echo '</div>';
        }

    }

?>

<!doctype html>
<html lang = "en">
<head>
	<title>Dashboard</title>
	<meta charset = "utf-8">

    <link rel = "stylesheet" href = "../style.css">

    <script type="text/javascript" src="stallinfovalidation.js"></script>

</head>

<body>

<div id = "wrapper">

<header></header>
<nav>
    <b>
        <a href="authmain.php"><span class = "notcurrentpage">Account</span></a> &nbsp;
        <a href="dashboard.php"><span class = "currentpage">Stall Dashboard</span></a> &nbsp; 
        <a href="menu.php"><span class = "notcurrentpage">Menu and Inventory</span></a> &nbsp; 
        <a href="order.php"><span class = "notcurrentpage">Manage Orders</span></a> &nbsp; 
        <a href="feedback.php"><span class = "notcurrentpage">Your Feedback</span></a>
    </b>
</nav>


<div>

    <div>

        <form id = "stall_info_form" 
        action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" 
        method="post">
        
        <!--Stall's Info-->
        <fieldset class="stall-info">
            <legend><h2> <?php echo $row['stall_name'] ?> </h2></legend>

        <p>
            <label for="StallName">Stall Name: </label>
            <input type="text" name="StallName" id="StallName" size="30" required value="<?php echo $row['stall_name'] ?>"> <!--use value to pre-fill the input with text-->
            <br><br>
            
            <label for="StallDescription">Description: </label>
            <textarea name="StallDescription" id="StallDescription" rows="4" cols="30" required><?php echo $row['stall_description'] ?></textarea>
            <br><br>
        
            <label for="StallPhoneNo">Contact Number: </label>
            <input type="text" name="StallPhoneNo" id="StallPhoneNo" size="30" value="<?php echo $row['stall_mobile_number'] ?>">
            <br><br>

            <label for="StallEmail">Email: </label>
            <input type="email" name="StallEmail" id="StallEmail" size="30" required value="<?php echo $row['stall_email'] ?>">
            <br><br>

            <label for="StallOpeningHours">Opening Hours</label>
            <input type="text" name="StallOpeningHours" id="StallOpeningHours" size="30" value="<?php echo $row['stall_opening_hours'] ?>">
            <br><br>
            
            <!-- javascript validation checks for errors and prevents form submission if any errors are detected -->
            <input type="submit" name="update_stall_info" value="Update Stall Information" 
            class="checkout" style="margin-left: auto; width: auto; background: #17542A;">
        </p>

        </fieldset>

    </div>

</div>


<footer>
       Copyright &copy; 2025 Nourish@NTU 
       <br>
       <a href="index.html">nourish@NTU.com</a>
</footer>

</div>

</body>
</html>


<?php

}



?>
