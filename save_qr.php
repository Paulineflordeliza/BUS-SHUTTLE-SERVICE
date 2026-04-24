<?php
if(isset($_POST['data'], $_POST['name'])) {
    $data = $_POST['data'];
    $name = preg_replace("/[^a-zA-Z0-9_-]/", "", $_POST['name']); 
    $file = "qr_codes/" . $name . "_QR.png"; 

    
    $url = "https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=" . urlencode($data);

    
    $img = file_get_contents($url);
    if($img === false){
        echo "Failed to fetch QR code from API.";
        exit;
    }

    if(file_put_contents($file, $img) !== false){
        echo "QR code saved successfully: $file";
    } else {
        echo "Failed to save QR code on server.";
    }
} else {
    echo "Invalid input.";
}
?>
