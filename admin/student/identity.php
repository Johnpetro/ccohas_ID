<?php 
require_once('../../phpqrcode/qrlib.php');
require_once('../../config.php');
require_once('../inc/sess_auth.php');

$ns = $_GET['ns'] ?? '';
if(empty($ns)) {
    echo "No student number provided";
    exit;
}

$user = $_settings->getCurrentUser();
$current_campus = $user['campus_id'];
$campus_manager = new CampusManager();
$campus_info = $campus_manager->getCampusConfig($current_campus);

// Campus-specific configurations
$campus_configs = [
    1 => [ // Mikwambe
        'image_front' => '../../images/mikwambe1.jpg',
        'image_back' => '../../images/mikwambe7.jpg',
        'qr_url' => 'https://ccohas.co.tz/sms/Students/qrcoderequest.php',
        'qr_college' => 'HAS139P',
        'qr_api_key' => 'QR_CODE',
        'qr_api_secret' => '40@Exodosqrco_mk',
        'info_url' => 'https://ccohas.co.tz/sms/Students/qrcodeinfo.php',
        'info_college' => 'HAS139P',
        'info_api_key' => 'QR_CODE',
        'info_api_secret' => '40@Exodosqrco_mk',
        'img_url' => 'https://ccohas.co.tz/sms/Students/qrcodeimg.php'
    ],
    2 => [ // Arusha
        'image_front' => '../../images/arusha3.jpg',
        'image_back' => '../../images/arusha6.jpg',
        'qr_url' => 'https://accohas.ac.tz/amis/Students/qrcoderequest.php',
        'qr_college' => 'REG/HAS/237',
        'qr_api_key' => 'QR_CODE',
        'qr_api_secret' => '40@Exodosqrco_ar',
        'info_url' => 'https://accohas.ac.tz/amis/Students/qrcodeinfo.php',
        'info_college' => 'REG/HAS/237',
        'info_api_key' => 'QR_CODE',
        'info_api_secret' => '40@Exodosqrco_ar',
        'img_url' => 'https://accohas.ac.tz/amis/Students/qrcodeimg.php'
    ],
    3 => [ // Dodoma
        'image_front' => '../../images/dodoma1.jpg',
        'image_back' => '../../images/dodoma5.jpg',
        'qr_url' => 'https://ccohasdom.ac.tz/amis/Students/qrcoderequest.php',
        'qr_college' => 'REG/HAS/195',
        'qr_api_key' => 'QR_CODE',
        'qr_api_secret' => '40@Exodosqrco_do',
        'info_url' => 'https://ccohasdom.ac.tz/amis/Students/qrcodeinfo.php',
        'info_college' => 'REG/HAS/195',
        'info_api_key' => 'QR_CODE',
        'info_api_secret' => '40@Exodosqrco_do',
        'img_url' => 'https://ccohasdom.ac.tz/amis/Students/qrcodeimg.php'
    ],
    4 => [ // Kigamboni
        'image_front' => '../../images/kigamboni1.jpg',
        'image_back' => '../../images/kigamboni5.jpg',
        'qr_url' => 'https://kiccohas.ac.tz/kgmboni/Students/qrcoderequest.php',
        'qr_college' => 'HAS168P',
        'qr_api_key' => 'QR_CODE',
        'qr_api_secret' => '40@Exodosqrco_kg',
        'info_url' => 'https://kiccohas.ac.tz/kgmboni/Students/qrcodeinfo.php',
        'info_college' => 'HAS168P',
        'info_api_key' => 'QR_CODE',
        'info_api_secret' => '40@Exodosqrco_kg',
        'img_url' => 'https://kiccohas.ac.tz/kgmboni/Students/qrcodeimg.php'
    ],
    5 => [ // Mwanza
        'image_front' => '../../images/mwanza1.jpg',
        'image_back' => '../../images/mwanza2.jpg',
        'qr_url' => 'https://bokatz.com/amis/Students/qrcoderequest.php',
        'qr_college' => 'REG/HAS/212',
        'qr_api_key' => 'QR_CODE',
        'qr_api_secret' => '40@Exodosqrco_mw',
        'info_url' => 'https://bokatz.com/amis/Students/qrcodeinfo.php',
        'info_college' => 'REG/HAS/212',
        'info_api_key' => 'QR_CODE',
        'info_api_secret' => '40@Exodosqrco_mw',
        'img_url' => 'https://bokatz.com/amis/Students/qrcodeimg.php'
    ]
];

$config = $campus_configs[$current_campus] ?? $campus_configs[1];

// Get student image
$im_url = $config['img_url'];
$im_raw_fields = json_encode(['ns' => $ns]);
$im_ch = curl_init();

curl_setopt($im_ch, CURLOPT_URL, $im_url);
curl_setopt($im_ch, CURLOPT_POST, true);
curl_setopt($im_ch, CURLOPT_POSTFIELDS, $im_raw_fields);
curl_setopt($im_ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($im_ch, CURLOPT_TIMEOUT, 10);

$im_res = curl_exec($im_ch);
curl_close($im_ch);

$im_res = str_replace("<img"," ", $im_res);
$im_res = str_replace("<br>"," ", $im_res);
$src = explode("style=", $im_res);

// Get student information
$info_url = $config['info_url'];
$info_raw_fields = json_encode([
    'ns' => $ns,
    'college' => $config['info_college'],
    'api_key' => $config['info_api_key'],
    'api_secret' => $config['info_api_secret']
]);

$info_ch = curl_init();
curl_setopt($info_ch, CURLOPT_URL, $info_url);
curl_setopt($info_ch, CURLOPT_POST, true);
curl_setopt($info_ch, CURLOPT_POSTFIELDS, $info_raw_fields);
curl_setopt($info_ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($info_ch, CURLOPT_TIMEOUT, 10);

$info_result = curl_exec($info_ch);
curl_close($info_ch);

$info_result = "[". $info_result ."]";
$info_result = json_decode($info_result, true);

$student_info = $info_result[0] ?? null;
?>
<style>
body {
    margin: 0;
    padding: 0;
    background: #f8f9fa;
}

.card ul{
    list-style:none;
    padding:0;
    margin:0;
}
.container{
    width: 100%;
    border: 0px;
}
.container img{
    display: block;
    margin-left: auto;
    margin-right: auto;
}

/* Ensure images maintain aspect ratio */
.id-card img {
    max-width: 100%;
    height: auto;
    object-fit: contain;
}

/* Ensure table uses full width */
.id-card table {
    width: 100%;
    table-layout: auto;
    border-collapse: collapse;
}

.id-card td {
    vertical-align: middle;
    padding: 0;
}

/* Horizontal ID card layout */
.id-card-container {
    display: flex;
    gap: 20px;
    justify-content: center;
    align-items: flex-start;
    padding: 20px;
    flex-wrap: wrap;
    margin: 0;
    box-sizing: border-box;
}

.id-card {
    width: 30rem;
    border: 2px solid #fff;
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

/* Remove page break for horizontal layout */
.page-break {
    display: none;
}

/* Hide page break div in screen view */
.page-break {
    display: none !important;
}


/* Ensure ID card fits in modal */
.card {
    margin: 0;
    max-width: 100%;
}

/* Remove any default margins/padding that might cause scroll */
#all_id {
    margin: 0;
    padding: 0;
}

/* Print styles - keep vertical for printing */
@media print {
    body {
        margin: 0;
        padding: 0;
    }
    
    .id-card-container {
        display: block;
        padding: 0;
        margin: 0;
    }
    
    .id-card {
        width: 100%;
        max-width: 8.5in;
        margin: 0 auto 20px auto;
        page-break-inside: avoid;
        box-shadow: none;
        border: 1px solid #000;
    }
    
    /* Print styles - EXACTLY match modal appearance */
    .id-card {
        width: 30rem !important;
        border: 2px solid #fff !important;
        border-radius: 8px !important;
        overflow: hidden !important;
        background: #fff !important;
        box-shadow: 0 4px 8px rgba(0,0,0,0.2) !important;
    }
    
    .id-card table {
        width: 100% !important;
        table-layout: auto !important;
        border-collapse: collapse !important;
    }
    
    .id-card td {
        padding: 8px !important;
        vertical-align: middle !important;
    }
    
    /* EXACT image sizes from modal */
    .id-card img[style*="width:90px"] {
        width: 90px !important;
        height: 90px !important;
        border-radius: 4px !important;
        border: 1px solid #ddd !important;
    }
    
    /* EXACT column widths from modal */
    .id-card td[style*="width:120px"] {
        width: 120px !important;
    }
    
    /* EXACT title styling from modal */
    .id-card h {
        font-size: 18px !important;
        font-family: Times New Roman !important;
        font-weight: bold !important;
        text-align: center !important;
        margin: 0 !important;
    }
    
    /* EXACT student info styling from modal */
    .id-card div[style*="font-size:14px"] {
        font-size: 14px !important;
        font-family: Times New Roman !important;
        line-height: 1.4 !important;
    }
    
    /* EXACT top image styling from modal */
    .id-card img[src*="image_front"] {
        width: 100% !important;
        height: auto !important;
        object-fit: contain !important;
    }
    
    /* EXACT title row styling from modal */
    .id-card td[style*="background:#f8f9fa"] {
        text-align: center !important;
        padding: 8px !important;
        background: #f8f9fa !important;
    }
    
    /* Ensure proper spacing and layout for two-page print */
    .id-card-container {
        display: block !important;
        padding: 0 !important;
        gap: 0 !important;
        justify-content: center !important;
        align-items: flex-start !important;
    }
    
    /* Force each ID card to its own page */
    .id-card {
        page-break-after: always !important;
        page-break-inside: avoid !important;
        margin: 0 auto !important;
        width: 30rem !important;
    }
    
    /* Remove page break after last card */
    .id-card:last-child {
        page-break-after: auto !important;
    }
    
    
    .no-print {
        display: none !important;
    }
}
</style>

<div id="all_id" class="id-card-container">
    <!-- Front Side -->
    <div class="card id-card">
        <table>
            <tr>
                <td colspan="3">
                    <img src="<?php echo $config['image_front']; ?>" alt="" style="width:100%; height:auto; object-fit: contain;">
                </td>
            </tr>
            
            <tr>
                <td colspan="3" style="text-align:center; padding:8px; background:#f8f9fa;">
                    <h style="font-size:18px;font-family:Times New Roman;font-weight:bold;margin:0;"><b>STUDENT IDENTITY CARD</b></h>
                </td>
            </tr>
            
            <tr>
                <td style="height:100px; padding:8px; vertical-align:middle; text-align:center; width:120px;">
                    <div class="container">
                        <?php echo "<img style='width:90px;height:90px;border-radius:4px;border:1px solid #ddd;' ". $src[0] .">"; ?>
                    </div>
                </td>
                <td style="height:100px; padding:8px; vertical-align:middle;">
                    <?php if($student_info): ?>
                        <div style="font-size:14px;font-family:Times New Roman;line-height:1.4;">
                            <div><strong>REG No:</strong> <?php echo htmlspecialchars($student_info['NS'] ?? ''); ?></div>
                            <div><strong>NAME:</strong> <?php echo htmlspecialchars($student_info['FULLNAME'] ?? ''); ?></div>
                            <div><strong>GENDER:</strong> <?php echo htmlspecialchars($student_info['GENDER'] ?? ''); ?></div>
                            <div><strong>COURSE:</strong> <?php echo htmlspecialchars($student_info['CLASS'] ?? ''); ?></div>
                            <div><strong>EXPIRE DATE:</strong> <?php echo htmlspecialchars($student_info['EXPIRE'] ?? ''); ?></div>
                        </div>
                    <?php else: ?>
                        <p>Student information not available</p>
                    <?php endif; ?>
                </td>
                <!--QR code -->   
                <td style="height:100px; padding:8px; vertical-align:middle; text-align:center; width:120px;">
                    <?php
                    if($student_info) {
                        // Use the NS parameter passed to the page, not from API response
                        $student_ns = $ns; // Use the NS parameter from URL
                        $urlq = $config['qr_url'] . "?ns=" . $student_ns . "&college=" . $config['qr_college'] . "&api_key=" . $config['qr_api_key'] . "&api_secret=" . $config['qr_api_secret'];
                        $path = '../../images/';
                        $filename = "MCCOHAS_" . str_replace('/', '_', $student_ns) . ".png";
                        
                        try {
                            QRcode::png($urlq, $path . $filename, 'H', 4, 4);
                            echo '<strong><div class="barCode-div">';
                            echo '<img src="' . $path . $filename . '" width="90px" height="90px" style="border:1px solid #ddd;">';
                            echo '</div></strong>';
                        } catch (Exception $e) {
                            echo '<p>QR Code generation failed</p>';
                        }
                    }
                    ?>                                
                </td>
                <!--QR code ends-->
            </tr>
        </table>
    </div>

    <!-- Back Side -->
    <div class="card id-card">
        <img alt="" width="100%" height="100%" src="<?php echo $config['image_back']; ?>">       
    </div>
    
</div>

<script>
function idprint(div_id) {
    var prtContent = document.getElementById(div_id);
    var WinPrint = window.open('', '', 'left=0,top=0,width=1000,height=800,toolbar=0,scrollbars=0,status=0');
    
    // Add proper HTML structure and CSS for two-page printing
    WinPrint.document.write(`
        <html>
        <head>
            <title>Student ID Card</title>
            <style>
                body { margin: 0; padding: 0; font-family: Arial, sans-serif; }
                .id-card-container { display: block; padding: 0; }
                .id-card { 
                    width: 30rem; 
                    margin: 0 auto; 
                    page-break-after: always;
                    page-break-inside: avoid;
                    border: 2px solid #fff;
                    border-radius: 8px;
                }
                .id-card:last-child { page-break-after: auto; }
                @media print {
                    body { margin: 0; padding: 0; }
                    .id-card { 
                        width: 30rem; 
                        margin: 0 auto;
                        page-break-after: always;
                        page-break-inside: avoid;
                        border: 2px solid #fff;
                        border-radius: 8px;
                    }
                    .id-card:last-child { page-break-after: auto; }
                }
            </style>
        </head>
        <body>
            ${prtContent.innerHTML}
        </body>
        </html>
    `);
    
    WinPrint.document.close();
    WinPrint.focus();
    WinPrint.print();
    WinPrint.close();
}
</script>