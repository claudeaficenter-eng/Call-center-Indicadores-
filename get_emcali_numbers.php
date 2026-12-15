<?php
// URL of the Emcali API
$url = 'http://192.168.1.19:5001/afiliados-cis-emcali';

// Use file_get_contents to fetch the data
$data = @file_get_contents($url);

// Check for errors
if ($data === FALSE) {
    // Return an empty JSON array in case of an error
    header('Content-Type: application/json');
    echo json_encode([]);
} else {
    // Forward the content type and the data
    header('Content-Type: application/json');
    echo $data;
}
?>