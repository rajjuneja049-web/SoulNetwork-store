<?php
// --- CONFIGURATION ---
$upload_dir = "uploads/"; // The folder where images go

// 1. Auto-Create Folder if missing
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$msg = "";
$msg_type = ""; // 'success' or 'error'
$tracking_id = "";

// 2. Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['pay_proof'])) {
    
    // Check for upload errors
    if ($_FILES['pay_proof']['error'] !== UPLOAD_ERR_OK) {
        switch ($_FILES['pay_proof']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $msg = "Error: File is too big! Try a smaller screenshot (under 2MB).";
                break;
            case UPLOAD_ERR_NO_FILE:
                $msg = "Error: No file selected.";
                break;
            default:
                $msg = "Upload failed. Server Error Code: " . $_FILES['pay_proof']['error'];
        }
        $msg_type = "error";
    } else {
        // Generate ID
        $id = strtoupper(substr(md5(uniqid()), 0, 5));
        
        // Sanitize Filename
        $file_ext = strtolower(pathinfo($_FILES['pay_proof']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($file_ext, $allowed)) {
            $filename = "PAY_" . $id . "." . $file_ext;
            $target_file = $upload_dir . $filename;

            // Try to move file
            if (move_uploaded_file($_FILES['pay_proof']['tmp_name'], $target_file)) {
                
                // Save Order to JSON
                $new_order = [
                    "id" => $id, 
                    "date" => date("Y-m-d H:i"), 
                    "status" => "Verifying", 
                    "name" => htmlspecialchars($_POST['name']),
                    "discord" => htmlspecialchars($_POST['discord']),
                    "service" => htmlspecialchars($_POST['svc']),
                    "note" => htmlspecialchars($_POST['note']),
                    "pay_proof" => $filename,
                    "refund_info" => "" 
                ];
                
                $file = 'orders.json';
                $curr = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
                array_unshift($curr, $new_order);
                file_put_contents($file, json_encode($curr, JSON_PRETTY_PRINT));
                
                $tracking_id = $id;
                $msg = "Payment Submitted Successfully!";
                $msg_type = "success";
            } else {
                $msg = "Error: Server could not save file. Check folder permissions (755).";
                $msg_type = "error";
            }
        } else {
            $msg = "Invalid file type. Only JPG, PNG, WEBP allowed.";
            $msg_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Payment | Ghost</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Fix for File Input visibility on mobile */
        .file-upload-box {
            position: relative;
            background: #111;
            border: 2px dashed #444;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            transition: 0.3s;
            cursor: pointer;
        }
        .file-upload-box:hover { border-color: var(--accent); }
        .file-upload-box input[type="file"] {
            position: absolute; width: 100%; height: 100%; top: 0; left: 0;
            opacity: 0; cursor: pointer;
        }
        .upload-icon { font-size: 2rem; color: #666; margin-bottom: 10px; }
        .upload-text { color: #aaa; font-size: 0.9rem; }
    </style>
</head>
<body>

<nav>
    <div class="brand">GHOST PAYMENT</div>
</nav>

<div class="container" style="min-height:80vh; display:flex; align-items:center; justify-content:center;">
    <div class="form-box" style="width:100%; text-align:center;">
        
        <?php if ($tracking_id): ?>
            <div style="background:rgba(0,255,136,0.1); border:1px solid #00ff88; padding:30px; border-radius:12px;">
                <i class="fa fa-check-circle" style="font-size:3rem; color:#00ff88; margin-bottom:15px;"></i>
                <h2 style="color:#00ff88; margin-bottom:10px;">Submission Successful!</h2>
                <p style="color:#ccc;">Your payment is under verification.</p>
                
                <div style="margin:25px 0; background:#000; padding:15px; border-radius:8px; border:1px dashed #444;">
                    <p style="color:#888; font-size:0.8rem; margin-bottom:5px;">TRACKING ID</p>
                    <span style="font-size:1.8rem; font-weight:bold; color:white; letter-spacing:3px;"><?php echo $tracking_id; ?></span>
                </div>
                
                <p style="color:#888; font-size:0.9rem; margin-bottom:20px;">Please screenshot this ID.</p>
                <a href="client.php" class="btn btn-main">Track Order Status</a>
            </div>

        <?php elseif ($_SERVER["REQUEST_METHOD"] == "POST" || isset($_FILES['pay_proof'])): ?>
            
            <h2 style="color:white; margin-bottom:5px;">Scan to Pay</h2>
            <p style="color:#888; font-size:0.9rem; margin-bottom:25px;">Upload screenshot after payment.</p>
            
            <div style="background:white; padding:10px; border-radius:12px; display:inline-block; margin-bottom:25px;">
                <img src="qr.png" alt="Payment QR" style="width:180px; display:block;">
            </div>

            <?php if($msg && $msg_type == 'error'): ?>
                <div style="background:rgba(255,68,68,0.2); border:1px solid #ff4444; color:#ffaaaa; padding:10px; border-radius:6px; margin-bottom:20px; font-size:0.9rem;">
                    <i class="fa fa-exclamation-triangle"></i> <?php echo $msg; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                <input type="hidden" name="discord" value="<?php echo htmlspecialchars($_POST['discord'] ?? ''); ?>">
                <input type="hidden" name="svc" value="<?php echo htmlspecialchars($_POST['svc'] ?? ''); ?>">
                <input type="hidden" name="note" value="<?php echo htmlspecialchars($_POST['note'] ?? ''); ?>">
                
                <div style="text-align:left; margin-bottom:20px;">
                    <label style="margin-bottom:10px; display:block;">Upload Screenshot</label>
                    <div class="file-upload-box" onclick="document.getElementById('fileInput').click()">
                        <div class="upload-icon"><i class="fa fa-cloud-upload"></i></div>
                        <div class="upload-text" id="fileName">Tap to Select Image</div>
                        <input type="file" id="fileInput" name="pay_proof" required accept="image/*" onchange="document.getElementById('fileName').innerText = this.files[0].name">
                    </div>
                </div>
                
                <button class="btn btn-main" style="width:100%; justify-content:center; padding:15px;">
                    Submit Proof <i class="fa fa-paper-plane" style="margin-left:8px;"></i>
                </button>
            </form>

        <?php else: ?>
            <p style="color:#ff4444;">Session Expired. Please start again.</p>
            <a href="index.php" class="btn btn-main" style="margin-top:10px;">Go Home</a>
        <?php endif; ?>
        
    </div>
</div>

</body>
</html>
