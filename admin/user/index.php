<?php
require_once(__DIR__ . '/../inc/sess_auth.php');

$user = $_settings->getCurrentUser();

// Check if user has permission to manage users
if($user['role'] !== 'super_admin' && $user['role'] !== 'campus_admin') {
    redirect('admin/home.php');
}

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

// Get users based on role and campus
if($user['role'] === 'super_admin') {
    // Super admin can see all users or users from selected campus
    if($current_campus) {
        $query = "SELECT u.*, c.name as campus_name FROM users u 
                  LEFT JOIN campuses c ON u.campus_id = c.id 
                  WHERE u.campus_id = ? ORDER BY u.name";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $current_campus);
        $stmt->execute();
        $users_result = $stmt->get_result();
    } else {
        $query = "SELECT u.*, c.name as campus_name FROM users u 
                  LEFT JOIN campuses c ON u.campus_id = c.id 
                  ORDER BY u.name";
        $users_result = $conn->query($query);
    }
} else {
    // Campus admin can only see users from their campus
    $query = "SELECT u.*, c.name as campus_name FROM users u 
              LEFT JOIN campuses c ON u.campus_id = c.id 
              WHERE u.campus_id = ? ORDER BY u.name";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $current_campus);
    $stmt->execute();
    $users_result = $stmt->get_result();
}

$users = [];
while($row = $users_result->fetch_assoc()) {
    $users[] = $row;
}

// Get all campuses for super admin
$all_campuses = $campus_manager->getAllCampuses();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - <?php echo $campus_info['name'] ?? 'Unified Campus System'; ?></title>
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
        .campus-switcher {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .user-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            border: none;
            margin-bottom: 20px;
        }
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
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
                            <option value="">All Campuses</option>
                            <?php foreach($all_campuses as $campus): ?>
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
                        <a class="nav-link" href="../home.php">
                            <i class="fas fa-home me-2"></i>Dashboard
                        </a>
                        
                        <?php if($user['role'] === 'super_admin' || $user['role'] === 'campus_admin'): ?>
                        <a class="nav-link" href="../student/">
                            <i class="fas fa-user-graduate me-2"></i>Students
                        </a>
                        <?php endif; ?>
                        
                        <?php if($user['role'] === 'super_admin'): ?>
                        <a class="nav-link active" href="user/">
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
                            <h2 class="mb-1">User Management</h2>
                            <p class="text-muted mb-0">
                                <i class="fas fa-building me-2"></i>
                                <?php 
                                if($user['role'] === 'super_admin') {
                                    if($campus_info) {
                                        echo "Managing: " . $campus_info['name'];
                                    } else {
                                        echo "All Campuses";
                                    }
                                } else {
                                    echo $campus_info['name'] ?? 'No Campus Selected';
                                }
                                ?>
                            </p>
                        </div>
                        <div class="text-end">
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                                <i class="fas fa-plus me-2"></i>Add New User
                            </button>
                        </div>
                    </div>

                    <!-- Users Table -->
                    <div class="user-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">
                                <i class="fas fa-users me-2"></i>
                                Users List
                            </h5>
                            <span class="badge bg-primary"><?php echo count($users); ?> Users</span>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover" id="usersTable">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Campus</th>
                                        <th>Status</th>
                                        <th>Last Login</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($users as $u): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle me-2">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($u['name']); ?></strong>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($u['username']); ?></td>
                                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo ucfirst(str_replace('_', ' ', $u['role'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $u['campus_name'] ?? 'No Campus'; ?></td>
                                        <td>
                                            <?php if($u['status'] === 'active'): ?>
                                                <span class="badge bg-success status-badge">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger status-badge">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            if($u['last_login']) {
                                                echo date('M j, Y g:i A', strtotime($u['last_login']));
                                            } else {
                                                echo 'Never';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        onclick="editUser(<?php echo $u['id']; ?>)"
                                                        title="Edit User">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-warning" 
                                                        onclick="resetPassword(<?php echo $u['id']; ?>)"
                                                        title="Reset Password">
                                                    <i class="fas fa-key"></i>
                                                </button>
                                                <?php if($u['status'] === 'active'): ?>
                                                <button class="btn btn-sm btn-outline-secondary" 
                                                        onclick="toggleStatus(<?php echo $u['id']; ?>, 'inactive')"
                                                        title="Deactivate">
                                                    <i class="fas fa-user-slash"></i>
                                                </button>
                                                <?php else: ?>
                                                <button class="btn btn-sm btn-outline-success" 
                                                        onclick="toggleStatus(<?php echo $u['id']; ?>, 'active')"
                                                        title="Activate">
                                                    <i class="fas fa-user-check"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-outline-danger" 
                                                        onclick="deleteUser(<?php echo $u['id']; ?>)"
                                                        title="Delete User">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addUserForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">Role</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="campus_admin">Campus Administrator</option>
                                    <option value="staff">Staff Member</option>
                                    <option value="student">Student</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="campus_id" class="form-label">Campus</label>
                                <select class="form-select" id="campus_id" name="campus_id" required>
                                    <option value="">Select Campus</option>
                                    <?php foreach($all_campuses as $campus): ?>
                                    <option value="<?php echo $campus['id']; ?>">
                                        <?php echo $campus['name']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#usersTable').DataTable({
                "pageLength": 25,
                "order": [[ 0, "asc" ]]
            });
        });

        // Campus switcher functionality (for Super Admin only)
        document.getElementById('campusSwitcher')?.addEventListener('change', function() {
            const campusId = this.value;
            if(campusId) {
                window.location.href = 'index.php?campus=' + campusId;
            } else {
                window.location.href = 'index.php';
            }
        });

        // Add User Form
        document.getElementById('addUserForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('../classes/UserManager.php?f=addUser', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.status === 'success') {
                    alert('User added successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while adding the user.');
            });
        });

        // User Management Functions
        function editUser(userId) {
            // TODO: Implement edit user functionality
            alert('Edit user functionality will be implemented soon.');
        }

        function resetPassword(userId) {
            if(confirm('Are you sure you want to reset this user\'s password to default (admin123)?')) {
                fetch('../classes/UserManager.php?f=resetPassword', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'user_id=' + userId
                })
                .then(response => response.json())
                .then(data => {
                    if(data.status === 'success') {
                        alert('Password reset successfully!');
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while resetting the password.');
                });
            }
        }

        function toggleStatus(userId, status) {
            const action = status === 'active' ? 'activate' : 'deactivate';
            if(confirm(`Are you sure you want to ${action} this user?`)) {
                fetch('../classes/UserManager.php?f=toggleStatus', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'user_id=' + userId + '&status=' + status
                })
                .then(response => response.json())
                .then(data => {
                    if(data.status === 'success') {
                        alert(`User ${action}d successfully!`);
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert(`An error occurred while ${action}ing the user.`);
                });
            }
        }

        function deleteUser(userId) {
            if(confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                fetch('../classes/UserManager.php?f=deleteUser', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'user_id=' + userId
                })
                .then(response => response.json())
                .then(data => {
                    if(data.status === 'success') {
                        alert('User deleted successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while deleting the user.');
                });
            }
        }

        // Logout function
        function logout() {
            if(confirm('Are you sure you want to logout?')) {
                fetch('../classes/Login.php?f=logout')
                    .then(() => {
                        window.location.href = '../login.php';
                    });
            }
        }
    </script>
    
    <?php include '../inc/footer.php'; ?>
</body>
</html>