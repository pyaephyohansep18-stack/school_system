<?php
include 'core/db.php';

// ၁။ Password အသစ်သတ်မှတ်မယ် (password)
$new_password = password_hash('password', PASSWORD_DEFAULT);

// ၂။ Driver1 အတွက် Password ပြင်မယ် (Role ကိုပါ staff လို့ ပြင်ပေးလိုက်မယ်)
$sql = "UPDATE users 
        SET password = '$new_password', role = 'staff', designation = 'Driver' 
        WHERE username = 'driver1'";

if ($conn->query($sql) === TRUE) {
    echo "<h1>✅ Reset Successful!</h1>";
    echo "<p>Username: <b>driver1</b></p>";
    echo "<p>New Password: <b>password</b></p>";
    echo "<br><a href='index.php'>Login သို့သွားရန် နှိပ်ပါ</a>";
} else {
    echo "Error updating record: " . $conn->error;
}
?>