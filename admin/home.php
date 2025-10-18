<?php
require_once('../config.php');

// Check if user is logged in
if(!$_settings->is_logged_in()){
    redirect('admin/login.php');
}

$user = $_settings->getCurrentUser();
$campus_manager = new CampusManager();

// Handle campus logic based on user role
if($user['role'] === 'super_admin') {
    // Super admin can view any campus - default to first campus or let them select
    $current_campus = $campus_manager->getCurrentCampus();
    if(!$current_campus) {
        // If no campus is set, get the first available campus
        $all_campuses = $campus_manager->getAllCampuses();
        $current_campus = $all_campuses[0]['id'] ?? null;
    }
} else {
    // Regular users use their assigned campus
    $current_campus = $user['campus_id'];
}

$campus_info = $campus_manager->getCampusConfig($current_campus);

// Get campus statistics
$stats = $campus_manager->getCampusStats($current_campus);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo $campus_info['name'] ?? 'Unified Campus System'; ?></title>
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
        .campus-switcher {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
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
                    <?php if($user['role'] === 'super_admin'): ?>
                    <div class="campus-switcher">
                        <h6 class="text-white mb-2">Select Campus to Manage</h6>
                        <select class="form-select form-select-sm" id="campusSwitcher">
                            <option value="">Select Campus</option>
                            <?php 
                            $all_campuses = $campus_manager->getAllCampuses();
                            foreach($all_campuses as $campus): 
                            ?>
                            <option value="<?php echo $campus['id']; ?>" 
                                    <?php echo $campus['id'] == $current_campus ? 'selected' : ''; ?>>
                                <?php echo $campus['name']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <!-- Navigation -->
                    <nav class="nav flex-column">
                        <a class="nav-link active" href="home.php">
                            <i class="fas fa-home me-2"></i>Dashboard
                        </a>
                        
                        <?php if($user['role'] === 'super_admin' || $user['role'] === 'campus_admin'): ?>
                        <a class="nav-link" href="student/">
                            <i class="fas fa-user-graduate me-2"></i>Students
                        </a>
                        <?php endif; ?>
                        
                        <?php if($user['role'] === 'super_admin'): ?>
                        <a class="nav-link" href="user/">
                            <i class="fas fa-users me-2"></i>Users
                        </a>
                        <?php endif; ?>
                        
                        <?php if($user['role'] === 'super_admin'): ?>
                        <a class="nav-link" href="system_info/">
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
                            <h2 class="mb-1">Welcome, <?php echo $user['name']; ?>!</h2>
                            <p class="text-muted mb-0">
                                <i class="fas fa-building me-2"></i>
                                <?php 
                                if($user['role'] === 'super_admin') {
                                    if($campus_info) {
                                        echo "Managing: " . $campus_info['name'];
                                    } else {
                                        echo "Super Administrator - All Campuses";
                                    }
                                } else {
                                    echo $campus_info['name'] ?? 'No Campus Selected';
                                }
                                ?>
                            </p>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-primary fs-6"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></span>
                        </div>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-primary me-3">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0">
                                            <?php 
                                            if($user['role'] === 'super_admin') {
                                                // Show aggregated stats from all campuses or current campus
                                                echo $stats['users'] ?? 0;
                                            } else {
                                                echo $stats['users'] ?? 0;
                                            }
                                            ?>
                                        </h3>
                                        <p class="text-muted mb-0">
                                            <?php 
                                            if($user['role'] === 'super_admin') {
                                                echo $campus_info ? 'Users (' . $campus_info['name'] . ')' : 'Total Users';
                                            } else {
                                                echo 'Total Users';
                                            }
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-success me-3">
                                        <i class="fas fa-user-graduate"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?php echo $stats['students'] ?? 0; ?></h3>
                                        <p class="text-muted mb-0">
                                            <?php 
                                            if($user['role'] === 'super_admin') {
                                                echo $campus_info ? 'Students (' . $campus_info['name'] . ')' : 'Total Students';
                                            } else {
                                                echo 'Students';
                                            }
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-warning me-3">
                                        <i class="fas fa-user-tie"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?php echo $stats['staff'] ?? 0; ?></h3>
                                        <p class="text-muted mb-0">
                                            <?php 
                                            if($user['role'] === 'super_admin') {
                                                echo $campus_info ? 'Staff (' . $campus_info['name'] . ')' : 'Total Staff';
                                            } else {
                                                echo 'Staff';
                                            }
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-info me-3">
                                        <i class="fas fa-id-card"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?php echo ($stats['students'] ?? 0) + ($stats['staff'] ?? 0); ?></h3>
                                        <p class="text-muted mb-0">
                                            <?php 
                                            if($user['role'] === 'super_admin') {
                                                echo $campus_info ? 'ID Cards (' . $campus_info['name'] . ')' : 'Total ID Cards';
                                            } else {
                                                echo 'ID Cards';
                                            }
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Campus Information -->
                    <?php if($user['role'] === 'super_admin'): ?>
                    <!-- Super Admin - Show All Campuses Overview -->
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-info-circle me-2"></i>
                                        All Campuses Overview
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php 
                                    $all_campuses = $campus_manager->getAllCampuses();
                                    if($all_campuses): 
                                    ?>
                                    <div class="row">
                                        <?php foreach($all_campuses as $campus): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="border rounded p-3">
                                                <h6 class="fw-bold"><?php echo $campus['name']; ?></h6>
                                                <p class="mb-1"><strong>Code:</strong> <?php echo $campus['code']; ?></p>
                                                <p class="mb-1"><strong>Address:</strong> <?php echo $campus['address'] ?? 'Not specified'; ?></p>
                                                <p class="mb-0"><strong>Phone:</strong> <?php echo $campus['phone'] ?? 'Not specified'; ?></p>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php else: ?>
                                    <p class="text-muted">No campuses found.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-chart-pie me-2"></i>
                                        Quick Actions
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <a href="student/" class="btn btn-outline-primary">
                                            <i class="fas fa-user-graduate me-2"></i>Manage Students
                                        </a>
                                        <a href="user/" class="btn btn-outline-success">
                                            <i class="fas fa-users me-2"></i>Manage Users
                                        </a>
                                        <a href="#" class="btn btn-outline-info">
                                            <i class="fas fa-id-card me-2"></i>Generate ID Cards
                                        </a>
                                        <a href="system_info/" class="btn btn-outline-warning">
                                            <i class="fas fa-cogs me-2"></i>System Settings
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php elseif($campus_info): ?>
                    <!-- Regular User - Show Single Campus Information -->
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Campus Information
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Name:</strong> <?php echo $campus_info['name']; ?></p>
                                            <p><strong>Code:</strong> <?php echo $campus_info['code']; ?></p>
                                            <p><strong>Address:</strong> <?php echo $campus_info['address'] ?? 'Not specified'; ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Phone:</strong> <?php echo $campus_info['phone'] ?? 'Not specified'; ?></p>
                                            <p><strong>Email:</strong> <?php echo $campus_info['email'] ?? 'Not specified'; ?></p>
                                            <p><strong>API URL:</strong> <?php echo $campus_info['api_url']; ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-chart-pie me-2"></i>
                                        Quick Actions
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <?php if($user['role'] === 'campus_admin'): ?>
                                        <a href="student/" class="btn btn-outline-primary">
                                            <i class="fas fa-user-graduate me-2"></i>Manage Students
                                        </a>
                                        <a href="user/" class="btn btn-outline-success">
                                            <i class="fas fa-users me-2"></i>Manage Users
                                        </a>
                                        <?php endif; ?>
                                        
                                        <a href="#" class="btn btn-outline-info">
                                            <i class="fas fa-id-card me-2"></i>Generate ID Cards
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Campus switcher functionality (for Super Admin only)
        document.getElementById('campusSwitcher')?.addEventListener('change', function() {
            const campusId = this.value;
            if(campusId) {
                fetch('../classes/CampusEndpoint.php?f=switchcampus', {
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
            }
        });

        // Logout function
        function logout() {
            if(confirm('Are you sure you want to logout?')) {
                fetch('../classes/Login.php?f=logout')
                    .then(() => {
                        window.location.href = 'login.php';
                    });
            }
        }
    </script>
    
    <?php include 'inc/footer.php'; ?>
</body>
</html>
