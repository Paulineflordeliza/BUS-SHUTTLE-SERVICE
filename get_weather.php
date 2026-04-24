<?php
function getCurrentWeather($city = "Manila") {

    $apiKey = "efb8b6f4d8ff6aca5deee38ee470811a";
    $url = "https://api.openweathermap.org/data/2.5/weather?q=$city&appid=$apiKey&units=metric";

    $response = @file_get_contents($url);
    if ($response === FALSE) {
        return "unknown";
    }

    $data = json_decode($response, true);

    if (!isset($data['weather'][0]['main'])) {
        return "unknown";
    }

    return strtolower($data['weather'][0]['main']); 
}
?>