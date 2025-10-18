<?php
require_once('../../config.php');
require_once('../inc/sess_auth.php');

$ns = $_GET['ns'] ?? '';
if(empty($ns)) {
    echo "No student number provided";
    exit;
}

$user = $_settings->getCurrentUser();
$current_campus = $user['campus_id'];

// Campus-specific API configurations
$api_configs = [
    1 => [ // Mikwambe
        'url' => 'https://ccohas.co.tz/sms/Students/qrcodeinfo.php',
        'college' => 'HAS139P',
        'api_key' => 'QR_CODE',
        'api_secret' => '40@Exodosqrco_mk'
    ],
    2 => [ // Arusha
        'url' => 'https://accohas.ac.tz/amis/Students/qrcodeinfo.php',
        'college' => 'REG/HAS/237',
        'api_key' => 'QR_CODE',
        'api_secret' => '40@Exodosqrco_ar'
    ],
    3 => [ // Dodoma
        'url' => 'https://ccohasdom.ac.tz/amis/Students/qrcodeinfo.php',
        'college' => 'REG/HAS/237',
        'api_key' => 'QR_CODE',
        'api_secret' => '40@Exodosqrco_ar'
    ],
    4 => [ // Kigamboni
        'url' => 'https://kiccohas.ac.tz/kgmboni/Students/qrcodeinfo.php',
        'college' => 'HAS168P',
        'api_key' => 'QR_CODE',
        'api_secret' => '40@Exodosqrco_kg'
    ],
    5 => [ // Mwanza
        'url' => 'https://bokatz.com/amis/Students/qrcodeinfo.php',
        'college' => 'REG/HAS/212',
        'api_key' => 'QR_CODE',
        'api_secret' => '40@Exodosqrco_mw'
    ]
];

$config = $api_configs[$current_campus] ?? $api_configs[1];

// Prepare API request
$raw_fields = json_encode([
    'ns' => $ns,
    'college' => $config['college'],
    'api_key' => $config['api_key'],
    'api_secret' => $config['api_secret']
]);

// Make API request
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $config['url']);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $raw_fields);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10); // 10 second timeout

$result = curl_exec($ch);
curl_close($ch);

if($result === false) {
    echo "<div class='alert alert-danger'>Failed to fetch QR information</div>";
    exit;
}

// Process response
$result = "[". $result ."]";
$result = json_decode($result, true);

if(empty($result)) {
    echo "<div class='alert alert-warning'>No QR information found for this student</div>";
    exit;
}

// Display QR information
foreach ($result as $obj) {
    echo "<div class='row'>";
    echo "<div class='col-md-6'>";
    echo "<h6><strong>Student Information</strong></h6>";
    echo "<p><strong>Registration Number:</strong> " . htmlspecialchars($obj['NS'] ?? '') . "</p>";
    echo "<p><strong>Full Name:</strong> " . htmlspecialchars($obj['FULLNAME'] ?? '') . "</p>";
    echo "<p><strong>Gender:</strong> " . htmlspecialchars($obj['GENDER'] ?? '') . "</p>";
    echo "<p><strong>Course:</strong> " . htmlspecialchars($obj['CLASS'] ?? '') . "</p>";
    echo "<p><strong>Intake:</strong> " . htmlspecialchars($obj['INTAKE'] ?? '') . "</p>";
    echo "</div>";
    echo "<div class='col-md-6'>";
    echo "<h6><strong>Additional Details</strong></h6>";
    echo "<p><strong>Status:</strong> " . htmlspecialchars($obj['STATUS'] ?? '') . "</p>";
    echo "<p><strong>Expire Date:</strong> " . htmlspecialchars($obj['EXPIRE'] ?? '') . "</p>";
    if(isset($obj['BALANCE'])) {
        echo "<p><strong>Balance:</strong> " . htmlspecialchars($obj['BALANCE']) . "</p>";
    }
    echo "</div>";
    echo "</div>";
}
?>
