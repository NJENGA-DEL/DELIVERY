<?php
// mpesa_callback.php
file_put_contents('mpesa_test.log', json_encode($_POST), FILE_APPEND);
echo "OK";
?>