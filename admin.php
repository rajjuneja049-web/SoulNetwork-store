<?php
session_start();
$password = "test"; // Your Password
$upload_dir = "uploads/";

// --- 1. LOGIN SYSTEM ---
if (isset($_POST['login'])) {
    if ($_POST['pass'] === $password) $_SESSION['logged_in'] = true;
    else $err = "Invalid Password";
}
if (isset($_GET['logout'])) { session_destroy(); header("Location: admin.php"); exit; }

if (!isset($_SESSION['logged_in'])) {
    echo '<!DOCTYPE html><head><meta name="viewport" content="width=device-width"><link rel="stylesheet" href="style.css"></head><body style="display:flex; justify-content:center; align-items:center; height:100vh;">';
    echo '<div class="form-box"><h2 style="text-align:center; color:white; margin-bottom:20px;">GHOST ADMIN</h2>';
    if(isset($err)) echo '<p style="color:red; text-align:center;">'.$err.'</p>';
    echo '<form method="POST"><input type="password" name="pass" placeholder="Password"><button name="login" class="btn btn-main" style="width:100%; justify-content:center; margin-top:10px;">Login</button></form></div></body>';
    exit;
}

// --- 2. LOAD DATA ---
$orders = file_exists('orders.json') ? json_decode(file_get_contents('orders.json'), true) : [];
$data = json_decode(file_get_contents('data.json'), true);
$edit_service = null;

// --- 3. HANDLE ORDER ACTIONS ---

// Update Status
if (isset($_POST['update_status'])) {
    foreach ($orders as &$o) { if ($o['id'] == $_POST['order_id']) $o['status'] = $_POST['status']; }
    file_put_contents('orders.json', json_encode($orders, JSON_PRETTY_PRINT));
    header("Location: admin.php"); exit;
}

// Approve Payment (Verifying -> Pending)
if (isset($_POST['approve_payment'])) {
    foreach ($orders as &$o) { if ($o['id'] == $_POST['order_id']) $o['status'] = 'Pending'; }
    file_put_contents('orders.json', json_encode($orders, JSON_PRETTY_PRINT));
    header("Location: admin.php"); exit;
}

// Deny Payment (Verifying -> Denied)
if (isset($_POST['deny_payment'])) {
    foreach ($orders as &$o) { if ($o['id'] == $_POST['order_id']) $o['status'] = 'Denied'; }
    file_put_contents('orders.json', json_encode($orders, JSON_PRETTY_PRINT));
    header("Location: admin.php"); exit;
}

// Delete Order
if (isset($_GET['del'])) {
    $orders = array_filter($orders, function($o) { return $o['id'] !== $_GET['del']; });
    file_put_contents('orders.json', json_encode(array_values($orders), JSON_PRETTY_PRINT));
    header("Location: admin.php"); exit;
}

// Upload File for Client
if (isset($_FILES['client_file'])) {
    $oid = $_POST['order_id'];
    $filename = "Order_" . $oid . "_" . basename($_FILES['client_file']['name']);
    if (move_uploaded_file($_FILES['client_file']['tmp_name'], $upload_dir . $filename)) {
        foreach ($orders as &$o) { if ($o['id'] == $oid) { $o['file'] = $filename; $o['status'] = 'Completed'; } }
        file_put_contents('orders.json', json_encode($orders, JSON_PRETTY_PRINT));
    }
}

// --- 4. HANDLE SERVICE ACTIONS ---

// Delete Service
if (isset($_GET['del_svc'])) {
    $data['services'] = array_filter($data['services'], function($s) { return $s['id'] !== $_GET['del_svc']; });
    $data['services'] = array_values($data['services']); 
    file_put_contents('data.json', json_encode($data, JSON_PRETTY_PRINT));
    header("Location: admin.php"); exit;
}

// Prepare Edit Service
if (isset($_GET['edit_svc'])) {
    foreach ($data['services'] as $s) {
        if ($s['id'] == $_GET['edit_svc']) { $edit_service = $s; break; }
    }
}

// Save Service (Add or Update)
if (isset($_POST['save_svc'])) {
    if (!empty($_POST['svc_id'])) {
        // Update
        foreach ($data['services'] as &$s) {
            if ($s['id'] == $_POST['svc_id']) {
                $s['category'] = $_POST['cat']; $s['title'] = $_POST['title'];
                $s['description'] = $_POST['desc']; $s['price'] = $_POST['price'];
            }
        }
    } else {
        // Add New
        $data['services'][] = [
            "id" => uniqid(), "category" => $_POST['cat'], "title" => $_POST['title'],
            "description" => $_POST['desc'], "price" => $_POST['price']
        ];
    }
    file_put_contents('data.json', json_encode($data, JSON_PRETTY_PRINT));
    header("Location: admin.php"); exit;
}

// --- 5. STATS ---
$total = count($orders);
$verifying = 0;
foreach($orders as $o) { if($o['status'] == 'Verifying') $verifying++; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rune Admin</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<nav>
    <div class="brand">ADMIN PANEL</div>
    <div class="links">
        <a href="index.php" target="_blank">View Site</a>
        <a href="admin.php?logout=true" style="color:#ff4444;">Logout</a>
    </div>
</nav>

<div class="container">
    
    <div class="stats-bar">
        <div class="stat-box">
            <span class="stat-num"><?php echo $total; ?></span>
            <span class="stat-label">Total Orders</span>
        </div>
        <div class="stat-box">
            <span class="stat-num" style="color:#ffcc00;"><?php echo $verifying; ?></span>
            <span class="stat-label">Need Verification</span>
        </div>
    </div>

    <h2 style="color:white; margin-bottom:15px;">Manage Orders</h2>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Order Info</th>
                    <th>Payment & Refund</th>
                    <th>Status & Work</th>
                    <th style="text-align:center;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td>
                        <strong style="color:var(--accent);"><?php echo $o['id']; ?></strong><br>
                        <?php echo $o['name']; ?><br>
                        <small style="color:#888;"><?php echo $o['service']; ?></small><br>
                        <span style="color:#00bbff; font-size:0.8rem;"><?php echo $o['discord']; ?></span>
                    </td>

                    <td>
                        <?php if(isset($o['pay_proof'])): ?>
                            <a href="uploads/<?php echo $o['pay_proof']; ?>" target="_blank" class="btn-icon" style="background:#333; font-size:0.8rem; text-decoration:none; margin-bottom:5px;">
                                <i class="fa fa-eye"></i> View Proof
                            </a>
                        <?php else: ?>
                            <span style="color:#555;">No Proof</span>
                        <?php endif; ?>
                        
                        <?php if($o['status'] == 'Verifying'): ?>
                            <div style="margin-top:5px; display:flex; gap:5px;">
                                <form method="POST">
                                    <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                    <button name="approve_payment" class="btn-icon" style="background:green;" title="Approve"><i class="fa fa-check"></i></button>
                                </form>
                                <form method="POST">
                                    <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                    <button name="deny_payment" class="btn-icon" style="background:red;" title="Deny"><i class="fa fa-times"></i></button>
                                </form>
                            </div>
                        <?php endif; ?>

                        <?php if(isset($o['refund_info']) && !empty($o['refund_info'])): ?>
                            <div style="margin-top:10px; background:rgba(255,0,0,0.2); border:1px solid red; padding:5px; border-radius:4px; font-size:0.85rem;">
                                <strong style="color:#ff8888;">REFUND QR:</strong><br>
                                <span style="color:white;"><?php echo $o['refund_info']; ?></span>
                            </div>
                        <?php endif; ?>
                    </td>

                    <td>
                        <form method="POST">
                            <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                            <input type="hidden" name="update_status" value="true">
                            <select name="status" class="status-select" onchange="this.form.submit()">
                                <option value="Verifying" <?php if($o['status']=='Verifying') echo 'selected'; ?>>Verifying</option>
                                <option value="Pending" <?php if($o['status']=='Pending') echo 'selected'; ?>>Pending</option>
                                <option value="Working" <?php if($o['status']=='Working') echo 'selected'; ?>>Working</option>
                                <option value="Completed" <?php if($o['status']=='Completed') echo 'selected'; ?>>Completed</option>
                                <option value="Denied" <?php if($o['status']=='Denied') echo 'selected'; ?>>Denied</option>
                            </select>
                        </form>

                        <form method="POST" enctype="multipart/form-data" class="file-upload-wrapper" style="margin-top:10px;">
                            <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                            <label class="custom-file-upload">
                                <input type="file" name="client_file" onchange="this.form.submit()">
                                <i class="fa fa-cloud-upload"></i> Upload
                            </label>
                            <?php if(isset($o['file'])): ?>
                                <span style="color:#00ff88; font-size:1.2rem; margin-left:5px;">✓</span>
                            <?php endif; ?>
                        </form>
                    </td>

                    <td style="text-align:center;">
                        <a href="admin.php?del=<?php echo $o['id']; ?>" class="btn-icon btn-delete" onclick="return confirm('Delete this order?');">
                            <i class="fa fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2 style="color:white; margin:40px 0 15px;" id="svc-form">
        <?php echo $edit_service ? "Edit Service" : "Add New Service"; ?>
    </h2>
    <form method="POST" class="form-box" style="margin:0; border: 1px solid var(--accent);">
        <input type="hidden" name="save_svc" value="true">
        <input type="hidden" name="svc_id" value="<?php echo $edit_service ? $edit_service['id'] : ''; ?>">
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
            <input type="text" name="cat" placeholder="Category" required value="<?php echo $edit_service ? $edit_service['category'] : ''; ?>">
            <input type="text" name="price" placeholder="Price" required value="<?php echo $edit_service ? $edit_service['price'] : ''; ?>">
        </div>
        <input type="text" name="title" placeholder="Title" required value="<?php echo $edit_service ? $edit_service['title'] : ''; ?>">
        <textarea name="desc" placeholder="Description" rows="2" required><?php echo $edit_service ? $edit_service['description'] : ''; ?></textarea>
        
        <div style="display:flex; gap:10px;">
            <button class="btn btn-main" style="width:100%; justify-content:center;">
                <?php echo $edit_service ? "Update" : "Add"; ?>
            </button>
            <?php if($edit_service): ?>
                <a href="admin.php" class="btn" style="background:#333; color:white;">Cancel</a>
            <?php endif; ?>
        </div>
    </form>

    <h2 style="color:white; margin:40px 0 15px;">Current Services</h2>
    <div class="grid">
        <?php foreach ($data['services'] as $s): ?>
        <div class="card" style="position:relative;">
            <span style="color:var(--accent); font-size:0.8rem; font-weight:bold;"><?php echo $s['category']; ?></span>
            <h3 style="color:white; margin:5px 0; font-size:1.2rem;"><?php echo $s['title']; ?></h3>
            <p style="color:#888; font-size:0.9rem;"><?php echo $s['description']; ?></p>
            <span style="display:block; margin:10px 0; font-weight:bold; color:white;"><?php echo $s['price']; ?></span>
            
            <div style="display:flex; gap:10px; margin-top:15px;">
                <a href="admin.php?edit_svc=<?php echo $s['id']; ?>#svc-form" class="btn-icon" style="background:#333; width:100%; text-decoration:none; justify-content:center;">
                    <i class="fa fa-pencil"></i> Edit
                </a>
                <a href="admin.php?del_svc=<?php echo $s['id']; ?>" class="btn-icon btn-delete" style="width:100%; text-decoration:none; justify-content:center;" onclick="return confirm('Delete service?');">
                    <i class="fa fa-trash"></i> Delete
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</div>
</body>
</html>
