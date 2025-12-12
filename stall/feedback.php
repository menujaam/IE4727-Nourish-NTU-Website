<?php // feedback.php to display feedback for each stall
include "scripts/dbconnect.php";
session_start();

// check if user is logged in (check session variable) to determine what content to show
if (!isset($_SESSION['valid_user'])) {
    header("Location: authmain.php"); // if user is not logged in, redirect to authmain.php
    exit();
}
?>

<!doctype html>
<html lang="en">
<head>
    <title>View Feedback</title>
    <meta charset="utf-8">
    <link rel="stylesheet" href="../style.css">
</head>

<body>

<div id="wrapper">

<header></header>

<nav>
    <b>
        <a href="authmain.php"><span class = "notcurrentpage">Account</span></a> &nbsp;
        <a href="dashboard.php"><span class = "notcurrentpage">Stall Dashboard</span></a> &nbsp; 
        <a href="menu.php"><span class = "notcurrentpage">Menu and Inventory</span></a> &nbsp; 
        <a href="order.php"><span class = "notcurrentpage">Manage Orders</span></a> &nbsp; 
        <a href="feedback.php"><span class = "currentpage">Your Feedback</span></a>
    </b>
</nav>

<div> <!-- id = "box" -->

<?php 
// Query feedback for the current stall using stall name from stalls table
$query = "SELECT feedback_id, customer_name, customer_email, rating,
          comments, feedback_date
          FROM feedback 
          INNER JOIN stalls s ON stall = s.stall_name
          INNER JOIN stall_users su ON s.stall_id = su.stall_id
          WHERE su.stall_user_username = ? AND su.stall_user_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param('si', $_SESSION['valid_user'], $_SESSION['valid_user_id']);
$stmt->execute();
$result = $stmt->get_result();
?>

<div>
    <h2 style="text-align: center;">Customer Feedback</h2>
    
    <?php if ($result->num_rows > 0): ?>
    <table>
        <tr>
            <th>Customer Name</th>
            <th>Customer Email</th>
            <th>Rating</th>
            <th>Comments</th>
            <th>Date</th>
        </tr>

        <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
            <td><?php echo htmlspecialchars($row['customer_email']); ?></td>
            <td><?php echo htmlspecialchars($row['rating']); ?>/5</td>
            <td><?php echo htmlspecialchars($row['comments']); ?></td>
            <td><?php echo htmlspecialchars($row['feedback_date']); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
    <p>No feedback received yet.</p>
    <?php endif; ?>
</div>

<footer>
    Copyright &copy; 2025 Nourish@NTU 
    <br>
    <a href="index.html">nourish@NTU.com</a>
</footer>

</div> <!-- end wrapper -->

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>