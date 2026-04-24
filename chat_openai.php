<?php
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$question = $input['question'] ?? '';
$trips = $input['trips'] ?? [];

// Determine if question is trip-related
$isTripQuery = preg_match('/trip|today|\d{4}-\d{2}-\d{2}/i', $question);

// Determine target date if mentioned
$targetDate = null;
if (stripos($question, 'today') !== false) {
    $targetDate = date('Y-m-d');
} elseif (preg_match('/(\d{4}-\d{2}-\d{2})/', $question, $matches)) {
    $targetDate = $matches[1];
} elseif (preg_match('/(\d{1,2})\/(\d{1,2})\/(\d{4})/', $question, $matches)) {
    $targetDate = "{$matches[3]}-" . str_pad($matches[1],2,'0',STR_PAD_LEFT) . "-" . str_pad($matches[2],2,'0',STR_PAD_LEFT);
}

// Filter trips by date
$filteredTrips = [];
if ($targetDate && !empty($trips)) {
    $filteredTrips = array_filter($trips, function($t) use ($targetDate) {
        return strpos($t['scanned_at'], $targetDate) === 0;
    });
}

// Handle total trips question
if ($isTripQuery && stripos($question, 'total trips') !== false || stripos($question, 'all trips') !== false) {
    $totalTrips = 0;
    foreach($trips as $t) {
        $totalTrips += isset($t['count']) ? intval($t['count']) : 1;
    }
    echo json_encode(['answer'=>"You have a total of {$totalTrips} trip(s)."]);
    exit;
}

// Handle simple count question
if ($isTripQuery && stripos($question, 'how many') !== false && stripos($question, 'trip') !== false) {
    echo json_encode(['answer'=>"You had " . count($filteredTrips) . " trip(s) on {$targetDate}."]);
    exit;
}

// Default greeting if not a trip query
if (!$isTripQuery) {
    echo json_encode(['answer'=>"Hello! How can I assist you with your trips today?"]);
    exit;
}

// Prepare trip summary for AI
$tripSummary = "";
foreach($filteredTrips as $t){
    $tripSummary .= "ID: {$t['id']}, Plate: {$t['plate']}, Status: {$t['status']}, Route: {$t['route']}, Date: {$t['scanned_at']}\n";
}

// Call OpenAI API for other trip questions
$api_key = "YOUR_OPENAI_API_KEY"; // Replace with your key
$messages = [
    ["role"=>"system","content"=>"You are a helpful assistant for a bus driver. Answer only based on the trips provided."],
    ["role"=>"user","content"=>"Question: {$question}\nTrips on {$targetDate}:\n{$tripSummary}"]
];

$ch = curl_init("https://api.openai.com/v1/chat/completions");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer $api_key"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    "model"=>"gpt-3.5-turbo",
    "messages"=>$messages,
    "temperature"=>0
]));

$response = curl_exec($ch);
$data = json_decode($response, true);

if(isset($data['choices'][0]['message']['content'])){
    echo json_encode(['answer'=>$data['choices'][0]['message']['content']]);
} else {
    echo json_encode(['answer'=>"No trips found for the specified date."]);
}
