<?php
function sendVerificationEmail($email, $token) {
    $subject = "Подтверждение email - Радужный приют";
    $verification_url = "http://yourdomain.com/verify.php?token=" . $token;
    
    $message = "
    <html>
    <head>
        <title>Подтверждение email</title>
    </head>
    <body>
        <h2>Добро пожаловать в Радужный приют!</h2>
        <p>Для завершения регистрации подтвердите ваш email:</p>
        <a href='$verification_url' style='background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Подтвердить Email</a>
        <p>Если вы не регистрировались, проигнорируйте это письмо.</p>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: no-reply@rainbow-shelter.ru" . "\r\n";
    
    return mail($email, $subject, $message, $headers);
}
?>