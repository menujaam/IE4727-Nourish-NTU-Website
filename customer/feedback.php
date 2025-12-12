<?php
// Database configuration
$host = 'localhost';
$dbname = 'nourishntu';
$username = 'f32ee';
$password = 'f32ee';

// Create connection
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Sanitize and validate input
    $name = htmlspecialchars(trim($_POST['fb_name']));
    $email = htmlspecialchars(trim($_POST['fb_email']));
    $stall = isset($_POST['fb_stall']) && $_POST['fb_stall'] != '' ? htmlspecialchars(trim($_POST['fb_stall'])) : NULL;
    $rating = intval($_POST['fb_rating']);
    $comments = htmlspecialchars(trim($_POST['fb_message']));
    
    // Basic validation
    $errors = array();
    
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required";
    }
    
    if ($rating < 1 || $rating > 5) {
        $errors[] = "Rating must be between 1 and 5";
    }
    
    if (empty($comments)) {
        $errors[] = "Comments are required";
    }
    
    // If no errors, insert into database
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("INSERT INTO feedback (customer_name, customer_email, stall, rating, comments, feedback_date) 
                                   VALUES (:name, :email, :stall, :rating, :comments, NOW())");
            
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':stall', $stall);
            $stmt->bindParam(':rating', $rating);
            $stmt->bindParam(':comments', $comments);
            
            $stmt->execute();
            $feedbackId = $conn->lastInsertId();
            
            // Success page
            ?>
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <title>Feedback Submitted - Nourish@NTU</title>
                <link rel="stylesheet" href="../style.css">
            </head>
            <body>
                <header></header>
                
                <div class="wrapper">
                <div class="feedback-confirmation">
                    
                    <h1 class="success-title">Thank You for Your Feedback!</h1>
                    <p class="success-message">
                        We truly appreciate you taking the time to share your thoughts with us. 
                        Your feedback helps us improve and serve you better!
                    </p>
                    
                    <div class="feedback-details">
                        <p><strong>Feedback ID:</strong> #<?php echo str_pad($feedbackId, 6, '0', STR_PAD_LEFT); ?></p>
                        <p><strong>Name:</strong> <?php echo $name; ?></p>
                        <?php if ($stall): ?>
                            <p><strong>Stall:</strong> <?php echo $stall; ?></p>
                        <?php endif; ?>
                        <p><strong>Your Rating:</strong></p>
                        <div class="rating-stars">
                            <?php 
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $rating ? '★' : '☆';
                            }
                            ?>
                        </div>
                        <p><strong>Your Comments:</strong></p>
                        <p style="font-style: italic; opacity: 0.9;">"<?php echo $comments; ?>"</p>
                    </div>
                    
                    <p class="success-message">
                        A confirmation has been sent to <strong><?php echo $email; ?></strong>
                    </p>
                    
                    <a href="index.html" class="feedback-button">Return to Home</a>
                </div>
                </div>
            </body>
            </html>
            <?php
            
        } catch(PDOException $e) {
            echo "<h2>Error submitting feedback</h2>";
            echo "<p>Error: " . $e->getMessage() . "</p>";
            echo '<a href="feedback.html">Go back to feedback form</a>';
        }
    } else {
        // Display errors
        echo "<!DOCTYPE html>";
        echo "<html lang='en'><head><meta charset='UTF-8'><title>Error - Nourish@NTU</title>";
        echo "<link rel='stylesheet' href='../style.css'></head><body>";
        echo "<div style='max-width: 600px; margin: 50px auto; padding: 30px; background: #fff3cd; border: 2px solid #ffc107; border-radius: 10px;'>";
        echo "<h2 style='color: #856404;'>⚠ Please fix the following errors:</h2>";
        echo "<ul style='color: #856404;'>";
        foreach ($errors as $error) {
            echo "<li>$error</li>";
        }
        echo "</ul>";
        echo "<a href='feedback.html' style='display: inline-block; margin-top: 20px; padding: 10px 20px; background: #ffc107; color: #000; text-decoration: none; border-radius: 5px;'>Go Back</a>";
        echo "</div></body></html>";
    }
} else {
    // If accessed directly without POST
    header("Location: feedback.html");
    exit();
}

$conn = null;
?>