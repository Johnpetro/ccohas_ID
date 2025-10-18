<?php
require_once('../../config.php');
require_once('../inc/sess_auth.php');

$user = $_settings->getCurrentUser();

// Check if user has permission to access system settings
if($user['role'] !== 'super_admin') {
    redirect('admin/home.php');
}

$campus_manager = new CampusManager();
$current_campus = $campus_manager->getCurrentCampus();
$campus_info = $campus_manager->getCampusConfig($current_campus);

// Get all campuses for management
$all_campuses = $campus_manager->getAllCampuses();

// Get system statistics
$system_stats = [
    'total_campuses' => count($all_campuses),
    'total_users' => 0,
    'active_campuses' => 0
];

// Calculate total users across all campuses
foreach($all_campuses as $campus) {
    $stats = $campus_manager->getCampusStats($campus['id']);
    $system_stats['total_users'] += ($stats['users'] ?? 0);
    if($campus['status'] === 'active') {
        $system_stats['active_campuses']++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Unified Campus System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            border: none;
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        .campus-card {
            border-left: 4px solid #667eea;
            transition: all 0.3s ease;
        }
        .campus-card:hover {
            border-left-color: #764ba2;
            transform: translateX(5px);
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
                    
                    <!-- Campus Switcher (for Super Admin only) -->
                    <div class="campus-switcher">
                        <h6 class="text-white mb-2">Select Campus to Manage</h6>
                        <select class="form-select form-select-sm" id="campusSwitcher">
                            <option value="">All Campuses</option>
                            <?php foreach($all_campuses as $campus): ?>
                            <option value="<?php echo $campus['id']; ?>" 
                                    <?php echo $campus['id'] == $current_campus ? 'selected' : ''; ?>>
                                <?php echo $campus['name']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Navigation -->
                    <nav class="nav flex-column">
                        <a class="nav-link" href="../home.php">
                            <i class="fas fa-home me-2"></i>Dashboard
                        </a>
                        
                        <a class="nav-link" href="../student/">
                            <i class="fas fa-user-graduate me-2"></i>Students
                        </a>
                        
                        <a class="nav-link" href="../user/">
                            <i class="fas fa-users me-2"></i>Users
                        </a>
                        
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-cogs me-2"></i>System Settings
                        </a>
                        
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
                            <h2 class="mb-1">System Settings</h2>
                            <p class="text-muted mb-0">
                                <i class="fas fa-cogs me-2"></i>
                                Manage system configuration and campus settings
                            </p>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-primary fs-6">Super Administrator</span>
                        </div>
                    </div>

                    <!-- System Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-primary me-3">
                                        <i class="fas fa-building"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?php echo $system_stats['total_campuses']; ?></h3>
                                        <p class="text-muted mb-0">Total Campuses</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-success me-3">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?php echo $system_stats['total_users']; ?></h3>
                                        <p class="text-muted mb-0">Total Users</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <div class="stat-card">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-warning me-3">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?php echo $system_stats['active_campuses']; ?></h3>
                                        <p class="text-muted mb-0">Active Campuses</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- System Configuration -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-cog me-2"></i>
                                        System Configuration
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <form id="systemConfigForm">
                                        <div class="mb-3">
                                            <label for="systemName" class="form-label">System Name</label>
                                            <input type="text" class="form-control" id="systemName" value="Unified Campus System" readonly>
                                        </div>
                                        <div class="mb-3">
                                            <label for="systemVersion" class="form-label">System Version</label>
                                            <input type="text" class="form-control" id="systemVersion" value="1.0.0" readonly>
                                        </div>
                                        <div class="mb-3">
                                            <label for="timezone" class="form-label">Timezone</label>
                                            <input type="text" class="form-control" id="timezone" value="Africa/Dar_es_Salaam" readonly>
                                        </div>
                                        <div class="mb-3">
                                            <label for="phpVersion" class="form-label">PHP Version</label>
                                            <input type="text" class="form-control" id="phpVersion" value="<?php echo PHP_VERSION; ?>" readonly>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-building me-2"></i>
                                        Campus Management
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-outline-primary" onclick="manageCampuses()">
                                            <i class="fas fa-building me-2"></i>Manage Campuses
                                        </button>
                                        <button class="btn btn-outline-success" onclick="manageUsers()">
                                            <i class="fas fa-users me-2"></i>Manage All Users
                                        </button>
                                        <button class="btn btn-outline-info" onclick="systemLogs()">
                                            <i class="fas fa-file-alt me-2"></i>System Logs
                                        </button>
                                        <button class="btn btn-outline-warning" onclick="backupSystem()">
                                            <i class="fas fa-download me-2"></i>Backup System
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Campus Status -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-list me-2"></i>
                                        Campus Status Overview
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php foreach($all_campuses as $campus): ?>
                                        <div class="col-md-6 col-lg-4 mb-3">
                                            <div class="card campus-card">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <h6 class="mb-1"><?php echo $campus['name']; ?></h6>
                                                            <p class="text-muted mb-1"><?php echo $campus['code']; ?></p>
                                                            <span class="badge bg-<?php echo $campus['status'] === 'active' ? 'success' : 'danger'; ?>">
                                                                <?php echo ucfirst($campus['status']); ?>
                                                            </span>
                                                        </div>
                                                        <div class="text-end">
                                                            <?php 
                                                            $campus_stats = $campus_manager->getCampusStats($campus['id']);
                                                            ?>
                                                            <small class="text-muted">Users: <?php echo $campus_stats['users'] ?? 0; ?></small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Campus switcher functionality
        document.getElementById('campusSwitcher').addEventListener('change', function() {
            const campusId = this.value;
            if(campusId) {
                fetch('../../classes/CampusEndpoint.php?f=switchcampus', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'campus_id=' + campusId
                })
                .then(response => response.json())
                .then(data => {
                    if(data.status === 'success') {
                        location.reload();
                    } else {
                        alert('Failed to switch campus');
                    }
                });
            } else {
                window.location.href = 'index.php';
            }
        });

        // System management functions
        function manageCampuses() {
            alert('Campus management functionality will be implemented soon.');
        }

        function manageUsers() {
            window.location.href = '../user/';
        }

        function systemLogs() {
            alert('System logs functionality will be implemented soon.');
        }

        function backupSystem() {
            alert('System backup functionality will be implemented soon.');
        }

        // Logout function
        function logout() {
            if(confirm('Are you sure you want to logout?')) {
                fetch('../../classes/Login.php?f=logout')
                    .then(() => {
                        window.location.href = '../login.php';
                    });
            }
        }
    </script>
    
    <?php include '../inc/footer.php'; ?>
</body>
</html>