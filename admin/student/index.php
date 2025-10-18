<?php
require_once('../../config.php');
require_once('../inc/sess_auth.php');

$campus_manager = new CampusManager();
$user = $_settings->getCurrentUser();
$current_campus = $user['campus_id'];
$campus_info = $campus_manager->getCampusConfig($current_campus);

// Get campus-specific API URL based on campus
$api_urls = [
    1 => 'https://ccohas.co.tz/sms/Students/qralljson.php', // Mikwambe
    2 => 'https://accohas.ac.tz/amis/Students/qralljson.php', // Arusha  
    3 => 'https://ccohasdom.ac.tz/amis/Students/qralljson.php', // Dodoma
    4 => 'http://kiccohas.ac.tz/kgmboni/Students/qralljson.php', // Kigamboni
    5 => 'https://bokatz.com/amis/Students/qralljson.php' // Mwanza
];

$students = [];
$api_url = $api_urls[$current_campus] ?? $api_urls[1];

try {
    // Fetch students data directly from API (like original systems)
    // Add timeout and error handling
    $context = stream_context_create([
        'http' => [
            'timeout' => 120, // 2 minute timeout for slow APIs
            'ignore_errors' => true
        ]
    ]);
    
    $response = file_get_contents($api_url, false, $context);
    
    if($response !== false && !empty($response)) {
        $response = "[". $response ."]";
        $response = str_replace("}","},", $response);
        $response = str_replace("},]","}]", $response);
        $students = json_decode($response, true);
        
        // Check if JSON decode was successful
        if(json_last_error() !== JSON_ERROR_NONE) {
            $students = [];
            $api_error = "Invalid JSON response from API";
        }
    } else {
        $students = [];
        $api_error = "Failed to connect to API or empty response";
    }
} catch (Exception $e) {
    // If API fails, show empty list
    $students = [];
    $api_error = "API Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students - <?php echo $campus_info['name'] ?? 'Unified Campus System'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 5px 0;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
        }
        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .table {
            border-radius: 10px;
            overflow: hidden;
        }
        .btn-action {
            padding: 5px 10px;
            margin: 2px;
            border-radius: 5px;
            white-space: nowrap;
            min-width: 100px;
        }
        
        /* Fix Actions column width to prevent button text wrapping */
        #studentsTable th:last-child,
        #studentsTable td:last-child {
            width: 120px;
            min-width: 120px;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-3">
                    <h4 class="text-white mb-4">
                        <i class="fas fa-graduation-cap me-2"></i>
                        Unified Campus
                    </h4>

                    <!-- Navigation -->
                    <nav class="nav flex-column">
                        <a class="nav-link" href="../home.php">
                            <i class="fas fa-home me-2"></i>Dashboard
                        </a>
                        
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-user-graduate me-2"></i>Students
                        </a>
                        
                        <?php if($user['role'] === 'super_admin'): ?>
                        <a class="nav-link" href="../user/">
                            <i class="fas fa-users me-2"></i>Users
                        </a>
                        <?php endif; ?>
                        
                        <?php if($user['role'] === 'super_admin'): ?>
                        <a class="nav-link" href="../system_info/">
                            <i class="fas fa-cogs me-2"></i>System Settings
                        </a>
                        <?php endif; ?>
                        
                        <a class="nav-link" href="#" onclick="logout()">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <div class="p-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="mb-1">Students</h2>
                            <p class="text-muted mb-0">
                                <i class="fas fa-building me-2"></i>
                                <?php echo $campus_info['name'] ?? 'No Campus Selected'; ?>
                            </p>
                        </div>
                        <div class="text-end">
                            <button class="btn btn-primary" onclick="refreshStudents()">
                                <i class="fas fa-sync-alt me-2"></i>Refresh
                            </button>
                        </div>
                    </div>

                    <!-- Students Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-list me-2"></i>
                                List of Students
                                <?php if(!empty($students)): ?>
                                    <span class="badge bg-success ms-2"><?php echo count($students); ?> Students</span>
                                <?php endif; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if(empty($students)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                <h5>No Students Found</h5>
                                <p class="text-muted">
                                    <?php if(isset($api_error)): ?>
                                        <strong>API Error:</strong> <?php echo htmlspecialchars($api_error); ?><br>
                                        <small>API URL: <?php echo htmlspecialchars($api_url); ?></small>
                                    <?php else: ?>
                                        Unable to fetch students from the API. Please check the API connection.
                                        <?php if($current_campus == 4): ?>
                                            <br><small><strong>Note:</strong> Kigamboni API may take longer to load due to large dataset.</small>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </p>
                                <button class="btn btn-primary" onclick="refreshStudents()">
                                    <i class="fas fa-sync-alt me-2"></i>Try Again
                                </button>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table id="studentsTable" class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>NS</th>
                                            <th>Full Name</th>
                                            <th>Gender</th>
                                            <th>Course</th>
                                            <th>Intake</th>
                                            <th>Status</th>
                                            <th>Expire Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($students as $student): 
                                            // Handle Dodoma API data inconsistency where NS sometimes contains both NS and name
                                            $ns = $student['NS'] ?? '';
                                            $fullname = $student['FULLNAME'] ?? '';
                                            
                                            // Check if NS field contains both NS and name (separated by tab)
                                            if(strpos($ns, "\t") !== false) {
                                                $parts = explode("\t", $ns, 2);
                                                $ns = trim($parts[0]);
                                                if(empty($fullname) && isset($parts[1])) {
                                                    $fullname = trim($parts[1]);
                                                }
                                            }
                                            
                                            // Additional check: if NS is empty but FULLNAME contains NS pattern
                                            if(empty($ns) && !empty($fullname) && preg_match('/^(NS\d+\/\d+\/\d+)\s+(.+)$/', $fullname, $matches)) {
                                                $ns = $matches[1];
                                                $fullname = $matches[2];
                                            }
                                            
                                            // Skip records with empty NS (these are likely invalid records)
                                            if(empty($ns)) {
                                                continue;
                                            }
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($ns); ?></td>
                                            <td><?php echo htmlspecialchars($fullname); ?></td>
                                            <td><?php echo htmlspecialchars($student['GENDER'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($student['CLASS'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($student['INTAKE'] ?? ''); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo ($student['STATUS'] ?? '') === 'ACTIVE' ? 'success' : 'warning'; ?>">
                                                    <?php echo htmlspecialchars($student['STATUS'] ?? ''); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($student['EXPIRE'] ?? ''); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-primary btn-action" 
                                                        onclick="generateIdCard('<?php echo htmlspecialchars($ns); ?>')">
                                                    <i class="fas fa-id-card"></i> ID Card
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- ID Card Modal -->
    <div class="modal fade" id="idCardModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-id-card me-2"></i>Student ID Card</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0" style="height: 600px; overflow: hidden;">
                    <iframe id="idCardFrame" src="about:blank" style="border:0;width:100%;height:100%;"></iframe>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="printIdCard()"><i class="fas fa-print me-2"></i>Print</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            $('#studentsTable').DataTable({
                "pageLength": 10,
                "order": [[ 1, "asc" ]], // Order by Full Name column instead of NS
                "columnDefs": [
                    { "type": "string", "targets": 0 }, // Treat NS column as string, not number
                    { "type": "string", "targets": 1 }, // Treat Full Name column as string
                    { "type": "string", "targets": 2 }, // Treat Gender column as string
                    { "type": "string", "targets": 3 }, // Treat Course column as string
                    { "type": "string", "targets": 4 }, // Treat Intake column as string
                    { "type": "string", "targets": 5 }, // Treat Status column as string
                    { "type": "string", "targets": 6 }  // Treat Expire Date column as string
                ]
            });
        });

        // Refresh students from API
        function refreshStudents() {
            location.reload();
        }

        // Generate ID Card (open in modal)
        function generateIdCard(ns) {
            const url = `identity.php?ns=${encodeURIComponent(ns)}`;
            const frame = document.getElementById('idCardFrame');
            frame.src = url;
            new bootstrap.Modal(document.getElementById('idCardModal')).show();
        }

        function printIdCard() {
            const frame = document.getElementById('idCardFrame');
            if (frame && frame.contentWindow) {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            }
        }


        // Logout function
        function logout() {
            if(confirm('Are you sure you want to logout?')) {
                fetch('../../classes/Login.php?f=logout')
                    .then(() => {
                        window.location.href = '../../admin/login.php';
                    });
            }
        }
    </script>
    
    <?php include '../inc/footer.php'; ?>
</body>
</html>