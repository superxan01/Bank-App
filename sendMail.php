<?php
$to = "markhiles49@gmail.com";
$subject = "Test Email";
$message = "Hello, this is a test!";
$headers = "From: yourgmail@gmail.com";

if(mail($to, $subject, $message, $headers)){
    echo "Email sent successfully!";
} else {
    echo "Failed to send email.";
}
?>
