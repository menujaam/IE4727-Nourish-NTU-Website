<?php // authmain.php (authenticate main, for stalls to log in)
include "scripts/dbconnect.php";
session_start();


// if variables are set, it means user input something and is trying to log in
if ( isset($_POST['userid']) && isset($_POST['password']) ) {
    $userid = htmlspecialchars($_POST['userid']);
    $password = htmlspecialchars($_POST['password']);

    // find matching username
    $query1 = "SELECT * 
            FROM stall_users
            WHERE stall_user_username = ?
            LIMIT 1";

    $stmt = $conn->prepare($query1); // use $conn from dbconnect.php
    $stmt->bind_param('s', $userid); // bind to ? in query
    $stmt->execute();

    // store results in $result
    $result = $stmt->get_result();  
    //$num_results = $result->num_rows;
    $row = $result->fetch_assoc();

    $password_hash = $row['stall_user_password'];

    // if a matching username and password is found, register a valid user for the session
    if (password_verify($password, $password_hash)) {
        $_SESSION['valid_user'] = $userid;
        $_SESSION['valid_user_id'] = $row['stall_user_id'];
    }

    $conn->close(); // close database connection after querying

    // redirect to dashboard.php once logged in successfully
    header("Location: dashboard.php");
    exit();
}


// if user logs out (presses the button to log out)
if( isset($_POST['logout']) ) {
    unset($_SESSION['valid_user']);
    session_destroy();
}


// run a query to check what stalls and stall IDs there are
$query2 = "SELECT stall_id, stall_name
            FROM stalls";

$stmt = $conn->prepare($query2); // use $conn from dbconnect.php
//$stmt->bind_param('ss', $userid, $password); // bind to ? in query
$stmt->execute();

// store results in $result
$result2 = $stmt->get_result();  
//$num_results = $result2->num_rows;
//$row2 = $result2->fetch_assoc();


// handle registration form
if ( isset($_POST['register_userid']) && isset($_POST['register_stallid']) && isset($_POST['register_password']) ) {
    $userid = htmlspecialchars($_POST['register_userid']);
    $stallid = htmlspecialchars($_POST['register_stallid']);
    $password = htmlspecialchars($_POST['register_password']);

    $password = password_hash($password, PASSWORD_BCRYPT);

    // run a query to insert into stall_users
    $query2 = "INSERT INTO stall_users (stall_id, stall_user_username, stall_user_password) VALUES
                (?, ?, ?)";

    $stmt = $conn->prepare($query2); // use $conn from dbconnect.php
    $stmt->bind_param('iss', $stallid, $userid, $password); // bind to ? in query
    $stmt->execute();

    // alert that account has been created
    echo '<div class="alert">';
    echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';    // note the \' within the string to escape
    echo "<p> Account has been created successfully! </p>";
    echo '</div>';
}





if ( !isset($_SESSION['valid_user']) ) {
    // if user is not logged in, show login form
    ?>

<!doctype html>
<html lang = "en">
<head>
	<title>Login</title>
	<meta charset = "utf-8">

    <link rel = "stylesheet" href = "../style.css">

</head>

<body>

<div id = "wrapper">

<header></header>

  <nav>
        <b>
            <a href="authmain.php"><span class = "currentpage">Account</span></a> &nbsp;
            <a href="dashboard.php"><span class = "notcurrentpage">Stall Dashboard</span></a> &nbsp; 
            <a href="menu.php"><span class = "notcurrentpage">Menu and Inventory</span></a> &nbsp; 
            <a href="order.php"><span class = "notcurrentpage">Manage Orders</span></a> &nbsp; 
            <a href="feedback.php"><span class = "notcurrentpage">Your Feedback</span></a>
        </b>
  </nav>

<div> <!-- class = "centrealign" -->

    <div>
        <p style = "text-align: center;">This page is for stall owners to view and manage their stall information. Please log in to access this page.</p>

        <form id = "login_form" 
        action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" 
        method="post">
        
        <fieldset class="stall-info">
            <legend><h2>Login</h2></legend>

        <p>
            <label for="userid">Username: </label>
            <input type="text" name="userid" id="userid" size="30" required placeholder="Enter your username here...">
            <br><br>
        
            <label for="password">Password: </label>
            <input type="password" name="password" id="password" size="30" required placeholder="Enter your password here...">
            <br><br>

            <input type="submit" name="login" value="Login" class="checkout" style="margin-left: auto; width: auto; background: #17542A;">
        </p>

        </fieldset>

        </form>

    </div>

    <div>
        <p style = "text-align: center;"> If you do not have an account, please register using this form.</p>

        <form id = "registration_form" 
        action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" 
        method="post">
        
        <fieldset class="stall-info">
            <legend><h2>Registration</h2></legend>

        <p>
            <label for="register_userid">Username: </label>
            <input type="text" name="register_userid" id="register_userid" size="30" required placeholder="Enter your username here...">
            <br><br>


            <label for="register_stallid">Stall: </label>
            <select name="register_stallid" id="register_stallid" required>
                <!-- <option value = "1">1: Crowded Bowl</option> -->
            
            <?php
                while ($row2 = $result2->fetch_assoc()) {
                    echo '<option value = "' . $row2['stall_id'] . '"> Stall #' . $row2['stall_id'] . ": ". $row2['stall_name'] . ' </option>';
                }

            ?>

            </select>
            <br><br>

            
        
            <label for="register_password">Password: </label>
            <input type="password" name="register_password" id="register_password" size="30" required placeholder="Enter your password here...">
            <br><br>

            <input type="submit" name="register" value="Register an Account" class="checkout" style="margin-left: auto; width: auto; background: #17542A;">
        </p>

        </fieldset>

        </form>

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
else { // if user is logged in, show an option to log out

    ?>

    <!doctype html>
    <html lang = "en">
    <head>
        <title>Login</title>
        <meta charset = "utf-8">

        <link rel = "stylesheet" href = "../style.css">

    </head>

    <body>

    <div id = "wrapper">

    <header></header>

    <nav>
        <b>
            <a href="authmain.php"><span class = "currentpage">Account</span></a> &nbsp;
            <a href="dashboard.php"><span class = "notcurrentpage">Stall Dashboard</span></a> &nbsp; 
            <a href="menu.php"><span class = "notcurrentpage">Menu and Inventory</span></a> &nbsp; 
            <a href="order.php"><span class = "notcurrentpage">Manage Orders</span></a> &nbsp; 
            <a href="feedback.php"><span class = "notcurrentpage">Your Feedback</span></a>
        </b>
    </nav>

    <div class = "centrealign">

    <?php
        echo "<p>Logged in as " . $_SESSION['valid_user'] . ". Please press the button to log out:   </p>";
        echo "<br><br>";
    ?>

    <form id = "logout_form" 
    action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" 
    method="post">


    <input type="submit" name="logout" value="Logout" class="checkout" style="margin-left: auto; width: auto; background: #17542A;">
    

    </form>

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