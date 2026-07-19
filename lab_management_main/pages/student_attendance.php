<?php
// pages/student_attendance.php

require_once '../includes/student_auth.php';
require_once '../includes/db.php';
require_once '../includes/cookie_helper.php';

$msg = $err = '';

$student_id = $_SESSION['student_id'];
date_default_timezone_set('Asia/Kolkata');
$today = date('Y-m-d');
$current_day = date('l');
$current_time = date('H:i:s');

// — Device Verification —
$is_registered_pc = false;
$verified_pc_id = null;
$verified_pc_number = '';

if (isset($_COOKIE['lab_pc_token'])) {
    $pc_id = verifyPCToken($_COOKIE['lab_pc_token']);
    if ($pc_id !== false) {
        $pc_query = mysqli_query($conn, "SELECT id, pc_number, status FROM computers WHERE id = $pc_id");
        if ($pc_query && mysqli_num_rows($pc_query) > 0) {
            $pc_info = mysqli_fetch_assoc($pc_query);
            if ($pc_info['status'] === 'working') {
                $is_registered_pc = true;
                $verified_pc_id = $pc_info['id'];
                $verified_pc_number = $pc_info['pc_number'];
            }
        }
    }
}

$student = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT * FROM students WHERE student_id='$student_id'"
    )
);

$batch = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT * FROM batches WHERE id=" . intval($student['batch_id'])
    )
);

$schedules = [];
if (!empty($student['batch_id'])) {
    $schedules_query = mysqli_query(
        $conn,
        "SELECT lab_day, start_time, end_time, lab_room 
         FROM batch_schedules 
         WHERE batch_id = " . intval($student['batch_id']) . "
         ORDER BY FIELD(lab_day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), start_time"
    );
    if ($schedules_query) {
        while ($row = mysqli_fetch_assoc($schedules_query)) {
            $schedules[] = $row;
        }
    }
}

$attendance_open = false;
$status_message = '';
$is_lab_day_today = false;
$today_schedules = [];

foreach ($schedules as $sched) {
    if (strcasecmp($sched['lab_day'], $current_day) === 0) {
        $is_lab_day_today = true;
        $today_schedules[] = $sched;
    }
}

if (!$is_lab_day_today) {
    $status_message = 'Attendance is closed today for your batch.';
} else {
    $time_matched = false;
    foreach ($today_schedules as $sched) {
        if ($current_time >= $sched['start_time'] && $current_time <= $sched['end_time']) {
            $attendance_open = true;
            $status_message = 'Attendance is currently open.';
            $time_matched = true;
            break;
        }
    }
    if (!$time_matched) {
        $status_message = 'Attendance is closed. Please mark attendance during your lab hour.';
    }
}

// Check if already marked
$already_marked = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT COUNT(*) as c 
         FROM attendance 
         WHERE student_id='$student_id' AND attendance_date='$today'"
    )
)['c'];

// Update attendance percentage
function updateAttendancePercentage($conn, $student_id) {
    $total = mysqli_fetch_assoc(
        mysqli_query(
            $conn,
            "SELECT COUNT(*) as c FROM attendance WHERE student_id='$student_id'"
        )
    )['c'];

    $present = mysqli_fetch_assoc(
        mysqli_query(
            $conn,
            "SELECT COUNT(*) as c FROM attendance WHERE student_id='$student_id' AND status='present'"
        )
    )['c'];

    $percentage = 0;
    if ($total > 0) {
        $percentage = ($present / $total) * 100;
    }
    $percentage = round($percentage, 2);

    mysqli_query(
        $conn,
        "UPDATE students SET attendance_percentage='$percentage' WHERE student_id='$student_id'"
    );
}

// Mark attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$is_registered_pc) {
        $err = 'Attendance can only be marked from a registered lab computer.';
    } elseif (!$is_lab_day_today) {
        $err = 'Attendance is not allowed today for your batch.';
    } elseif (!$attendance_open) {
        $err = 'Attendance can only be marked during your lab hour.';
    } else {
        if ($already_marked > 0) {
            $err = 'Attendance already marked today.';
        } else {
            $batch_id = $student['batch_id'];
            $stmt = mysqli_prepare($conn, "INSERT INTO attendance (student_id, batch_id, computer_id, attendance_date, status) VALUES (?,?,?,?,?)");
            $status = 'present';
            mysqli_stmt_bind_param($stmt, 'siiss', $student_id, $batch_id, $verified_pc_id, $today, $status);

            if (mysqli_stmt_execute($stmt)) {
                updateAttendancePercentage($conn, $student_id);
                $msg = 'Attendance marked successfully.';
                $already_marked = 1;
            } else {
                $err = mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Attendance</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        #attendanceVideo {
            width: 100%;
            max-width: 500px;
            height: auto;
            background: #000;
            border-radius: 12px;
            transform: scaleX(-1);
        }
        .modal-body {
            text-align: center;
        }
        .camera-container {
            position: relative;
            display: inline-block;
            width: 100%;
            max-width: 500px;
        }
        .verification-status {
            margin-top: 15px;
            padding: 10px;
            border-radius: 8px;
        }
        .status-loading { background: #e3f2fd; color: #1976d2; }
        .-status-success { background: #e8f5e9; color: #388e3c; }
        .-status-error { background: #ffebee; color: #d32f2f; }
        .status-warning { background: #fff3e0; color: #f57c00; }
        .modal-overlay {
    position: fixed !important;
    inset: 0 !important;
    background: rgba(0,0,0,0.6) !important;

    display: none !important;

    align-items: center !important;
    justify-content: center !important;

    z-index: 2147483646 !important;
}

.modal-overlay.active {
    display: flex !important;
}

.modal {
    position: fixed !important;
    top: 50% !important;
    left: 50% !important;
    transform: translate(-50%, -50%) !important;

    width: 600px !important;
    max-width: 90vw !important;
    min-height: 400px !important;

    background: white !important;
    border-radius: 12px !important;
    overflow: visible !important;

    display: block !important;
    z-index: 2147483647 !important;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    border-bottom: 1px solid #ddd;
}

.modal-title {
    font-size: 18px;
    font-weight: bold;
}

.modal-close {
    border: none;
    background: none;
    font-size: 24px;
    cursor: pointer;
}
    </style>
</head>
<body>
<div class="app-layout">
    <?php include '../includes/student_sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <button class="hamburger-btn" onclick="toggleSidebar()">☰</button>
                <span class="topbar-title">Mark Attendance</span>
            </div>
            <div class="topbar-right">
                <span class="topbar-date" id="topbar-date"></span>
            </div>
        </div>

        <div class="page-body">
            <div class="page-header">
                <div>
                    <div class="page-title">Attendance Portal</div>
                </div>
            </div>

            <?php if ($msg): ?>
                <div class="alert alert-success">✓ <?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <?php if ($err): ?>
                <div class="alert alert-danger">⚠ <?= htmlspecialchars($err) ?></div>
            <?php endif; ?>

            <div class="card" style="max-width:700px;margin-bottom:20px;">
                <div class="card-header">
                    <span class="card-title">Your Lab Schedule</span>
                </div>
                <div style="padding:24px;">
                    <?php if (!empty($schedules)): ?>
                        <div class="schedule-list" style="display: flex; flex-direction: column; gap: 12px;">
                            <?php foreach ($schedules as $sched): ?>
                                <div class="schedule-item" style="display: flex; align-items: center; justify-content: space-between; padding: 12px; background: var(--bg-primary); border: 1px solid var(--border); border-radius: 8px;">
                                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                        <span class="badge badge-teal" style="font-weight: 600; font-size: 12px;"><?= htmlspecialchars($sched['lab_day']) ?></span>
                                        <span style="color: var(--text-secondary); font-weight: 500;">
                                            <?= date('h:i A', strtotime($sched['start_time'])) ?> - <?= date('h:i A', strtotime($sched['end_time'])) ?>
                                        </span>
                                    </div>
                                    <div>
                                        <span class="badge badge-blue">Room <?= htmlspecialchars($sched['lab_room'] ?: '—') ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-muted">No schedules configured for your batch.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card" style="max-width:700px;margin-bottom:20px;">
                <div class="card-header">
                    <span class="card-title">Attendance Status</span>
                </div>
                <div style="padding:24px;">
                    <?php if ($attendance_open): ?>
                        <div class="alert alert-success">🟢 <?= htmlspecialchars($status_message) ?></div>
                    <?php else: ?>
                        <div class="alert alert-danger">🔴 <?= htmlspecialchars($status_message) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card" style="max-width:700px;">
                <div class="card-header">
                    <span class="card-title">Student Attendance</span>
                </div>
                <div style="padding:24px;">

                    <?php if ($already_marked): ?>
                        <div class="empty-state">
                            <div class="empty-icon">✓</div>
                            <div class="empty-title">Attendance Already Marked</div>
                            <div class="empty-text">You have already marked attendance for today.</div>
                        </div>
                    <?php elseif (!$is_registered_pc): ?>
                        <div class="empty-state" style="border: 1px dashed var(--danger); padding: 30px;">
                            <div class="empty-icon" style="color: var(--danger); font-size: 40px; margin-bottom: 10px;">⚠️</div>
                            <div class="empty-title" style="color: var(--danger); font-size: 18px; font-weight: 600; margin-bottom: 8px;">Unregistered System Detected</div>
                            <div class="empty-text" style="color: var(--text-secondary); line-height: 1.5;">
                                Attendance marking is strictly restricted to registered lab systems only.<br>
                                Please use a designated lab computer to mark your attendance.
                            </div>
                        </div>
                    <?php elseif ($attendance_open): ?>
                        <div class="alert alert-success" style="margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                            <span>🖥</span>
                            <span><strong>Verified Lab System:</strong> <?= htmlspecialchars($verified_pc_number) ?></span>
                        </div>
                        <form method="POST" id="attendanceForm">
                            <div class="form-group">
                                <label class="form-label">Student Name</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($student['name']) ?>" readonly>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Student ID</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($student['student_id']) ?>" readonly>
                            </div>
                            <button type="button" class="btn btn-primary" id="openFaceVerification">Mark Attendance</button>
                            <button type="submit" id="realAttendanceSubmit" style="display:none;"></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="faceModal" style="display:none;">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Face Verification</div>
            <button class="modal-close" id="closeFaceModal">×</button>
        </div>
        <div class="modal-body">
            <div class="camera-container">
                <video id="attendanceVideo" autoplay playsinline style="width:100%; max-width:500px; border-radius:12px; background:#000;"></video>
            </div>
            <div class="verification-status" id="verificationStatus">Click "Start Camera" to begin</div>
            <button id="startCameraBtn" class="btn btn-primary" style="margin-top:10px;">Start Camera</button>
        </div>
    </div>
</div>

<!-- Use CDN for face-api.js to ensure latest version -->
<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const openBtn = document.getElementById('openFaceVerification');
    const closeBtn = document.getElementById('closeFaceModal');
    const startCameraBtn = document.getElementById('startCameraBtn');
    const modal = document.getElementById('faceModal');
    const video = document.getElementById('attendanceVideo');
    const statusDiv = document.getElementById('verificationStatus');
    const hiddenSubmit = document.getElementById('realAttendanceSubmit');
    
    let stream = null;
    let verificationTimeoutId = null;
    let modelsLoaded = false;
    let isVerifying = false;

    // Liveness challenge state
    let challengeDirection = null; // 'left' or 'right'

    // Check if button exists
    if (!openBtn) {
        console.error('Open button not found');
        return;
    }

    // Load face-api models from CDN
    async function loadModels() {
        statusDiv.innerHTML = '📦 Loading face recognition models...';
        statusDiv.className = 'verification-status status-loading';
        
        try {
            // Try CDN first
            const MODEL_URL = 'https://justadudewhohacks.github.io/face-api.js/models';
            await Promise.all([
                faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_URL),
                faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
            ]);
            modelsLoaded = true;
            console.log('✅ Models loaded from CDN');
            statusDiv.innerHTML = '✅ Models loaded successfully!';
            statusDiv.className = 'verification-status status-success';
            setTimeout(() => {
                if (statusDiv.innerHTML === '✅ Models loaded successfully!') {
                    statusDiv.innerHTML = 'Click "Start Camera" to begin verification';
                    statusDiv.className = 'verification-status';
                }
            }, 2000);
        } catch (err) {
            console.warn('CDN failed, trying local models:', err);
            try {
                await Promise.all([
                    faceapi.nets.ssdMobilenetv1.loadFromUri('../models'),
                    faceapi.nets.faceLandmark68Net.loadFromUri('../models'),
                    faceapi.nets.faceRecognitionNet.loadFromUri('../models')
                ]);
                modelsLoaded = true;
                console.log('✅ Models loaded from local');
                statusDiv.innerHTML = '✅ Models loaded successfully!';
                statusDiv.className = 'verification-status status-success';
                setTimeout(() => {
                    if (statusDiv.innerHTML === '✅ Models loaded successfully!') {
                        statusDiv.innerHTML = 'Click "Start Camera" to begin verification';
                        statusDiv.className = 'verification-status';
                    }
                }, 2000);
            } catch (localErr) {
                console.error('Failed to load models:', localErr);
                statusDiv.innerHTML = '❌ Failed to load face recognition models. Please refresh the page.';
                statusDiv.className = 'verification-status status-error';
            }
        }
    }

    // Start camera function
    async function startCamera() {
        if (stream) {
            stopCamera();
        }
        
        statusDiv.innerHTML = '📷 Requesting camera access...';
        statusDiv.className = 'verification-status status-loading';
        
        try {
            const constraints = {
                video: {
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: "user"
                }
            };
            
            stream = await navigator.mediaDevices.getUserMedia(constraints);
            video.srcObject = stream;
            
            // Wait for video to be ready
            video.onloadedmetadata = function() {
                video.play().then(() => {
                    console.log('Video playing, dimensions:', video.videoWidth, video.videoHeight);
                    statusDiv.innerHTML = '🎥 Camera ready. Starting face verification...';
                    statusDiv.className = 'verification-status status-success';
                    startVerification();
                }).catch(err => {
                    console.error('Video play error:', err);
                    statusDiv.innerHTML = '⚠️ Error playing video. Please try again.';
                    statusDiv.className = 'verification-status status-error';
                });
            };
            
        } catch (err) {
            console.error('Camera error:', err);
            let errorMsg = 'Unable to access camera. ';
            if (err.name === 'NotAllowedError') {
                errorMsg += 'Please grant camera permission and refresh the page.';
            } else if (err.name === 'NotFoundError') {
                errorMsg += 'No camera found on this device.';
            } else {
                errorMsg += 'Please check your camera settings.';
            }
            statusDiv.innerHTML = '❌ ' + errorMsg;
            statusDiv.className = 'verification-status status-error';
        }
    }

    // Helper function to calculate Euclidean distance between two points
    function getDistance(p1, p2) {
        return Math.sqrt(Math.pow(p1.x - p2.x, 2) + Math.pow(p1.y - p2.y, 2));
    }

    // Start face verification
    async function startVerification() {
        if (isVerifying) return;
        isVerifying = true;
        
        statusDiv.innerHTML = '🔍 Loading your face data...';
        statusDiv.className = 'verification-status status-loading';
        
        // Reset challenge direction and choose randomly
        challengeDirection = Math.random() < 0.5 ? 'left' : 'right';
        console.log('Liveness random challenge direction:', challengeDirection);
        
        try {
            const response = await fetch('../get_descriptor.php');
            const data = await response.json();

            if (!data.success) {
                statusDiv.innerHTML = '❌ No face registered. Please contact administrator.';
                statusDiv.className = 'verification-status status-error';
                isVerifying = false;
                return;
            }

            const storedDescriptor = new Float32Array(data.descriptor);
            const matcher = new faceapi.FaceMatcher([
                new faceapi.LabeledFaceDescriptors('student', [storedDescriptor])
            ], 0.55);

            statusDiv.innerHTML = '👤 Look at the camera for verification...';
            statusDiv.className = 'verification-status status-warning';
            
            let attempts = 0;
            const maxAttempts = 300; // 15 seconds at 50ms interval
            
            async function verifyLoop() {
                if (!isVerifying || !stream) return;
                
                attempts++;
                if (attempts > maxAttempts) {
                    statusDiv.innerHTML = '⏰ Verification timeout. Please try again.';
                    statusDiv.className = 'verification-status status-error';
                    stopCamera();
                    return;
                }
                
                try {
                    // Check if video is ready
                    if (!video.videoWidth || video.videoWidth === 0) {
                        statusDiv.innerHTML = '🎥 Waiting for camera...';
                        verificationTimeoutId = setTimeout(verifyLoop, 50);
                        return;
                    }
                    
                    const detections = await faceapi
                        .detectAllFaces(video, new faceapi.SsdMobilenetv1Options({ minConfidence: 0.5 }))
                        .withFaceLandmarks()
                        .withFaceDescriptors();

                    if (detections.length === 0) {
                        statusDiv.innerHTML = '😕 No face detected. Please look at the camera.';
                        statusDiv.className = 'verification-status status-warning';
                        verificationTimeoutId = setTimeout(verifyLoop, 50);
                        return;
                    }

                    // Find the face closest to the center of the video frame
                    let bestFace = null;
                    let minCenterDist = Infinity;
                    const videoCenterX = 320;
                    const videoCenterY = 240;

                    for (let i = 0; i < detections.length; i++) {
                        const box = detections[i].detection.box;
                        const faceCenterX = box.x + box.width / 2;
                        const faceCenterY = box.y + box.height / 2;
                        const distToCenter = Math.sqrt(
                            Math.pow(faceCenterX - videoCenterX, 2) +
                            Math.pow(faceCenterY - videoCenterY, 2)
                        );

                        if (distToCenter < minCenterDist) {
                            minCenterDist = distToCenter;
                            bestFace = detections[i];
                        }
                    }

                    if (!bestFace) {
                        statusDiv.innerHTML = '😕 No face detected. Please look at the camera.';
                        statusDiv.className = 'verification-status status-warning';
                        verificationTimeoutId = setTimeout(verifyLoop, 50);
                        return;
                    }

                    const bestMatch = matcher.findBestMatch(bestFace.descriptor);
                    console.log('Best Match:', bestMatch.toString(), 'Distance:', bestMatch.distance);

                    if (bestMatch.label === 'student' && bestMatch.distance < 0.55) {
                        // Face matches stored template. Proceed to liveness challenge.
                        const nose = bestFace.landmarks.getNose()[3]; // Nose tip (Point 30)
                        const jaw = bestFace.landmarks.getJawOutline();
                        const leftJaw = jaw[0]; // Point 0 (left edge of jaw outline)
                        const rightJaw = jaw[16]; // Point 16 (right edge of jaw outline)

                        const distLeft = getDistance(nose, leftJaw);
                        const distRight = getDistance(nose, rightJaw);
                        const ratioLeft = distLeft / distRight;
                        const ratioRight = distRight / distLeft;

                        let challengePassed = false;
                        
                        if (challengeDirection === 'left') {
                            statusDiv.innerHTML = `👈 <strong>Liveness Check:</strong> Please turn your head to the <strong>LEFT</strong>.<br><small style="font-size:12px;color:#f57c00;">Current Ratio: ${ratioLeft.toFixed(2)} (Target: < 0.55)</small>`;
                            statusDiv.className = 'verification-status status-warning';
                            
                            if (ratioLeft < 0.55) {
                                challengePassed = true;
                            }
                        } else {
                            statusDiv.innerHTML = `👉 <strong>Liveness Check:</strong> Please turn your head to the <strong>RIGHT</strong>.<br><small style="font-size:12px;color:#f57c00;">Current Ratio: ${ratioRight.toFixed(2)} (Target: < 0.55)</small>`;
                            statusDiv.className = 'verification-status status-warning';
                            
                            if (ratioRight < 0.55) {
                                challengePassed = true;
                            }
                        }

                        if (challengePassed) {
                            statusDiv.innerHTML = '✓ Liveness verified successfully! Marking attendance...';
                            statusDiv.className = 'verification-status status-success';
                            isVerifying = false;
                            
                            // Stop camera
                            stopCamera();
                            
                            // Close modal
                            modal.classList.remove('active');
                            modal.style.display = 'none';
                            
                            // Submit the form after a short delay
                            setTimeout(() => {
                                hiddenSubmit.click();
                            }, 500);
                            return;
                        }
                    } else {
                        statusDiv.innerHTML = '❌ Face not recognized. Please try again.';
                        statusDiv.className = 'verification-status status-error';
                    }
                } catch (error) {
                    console.error('Face detection error:', error);
                    statusDiv.innerHTML = '⚠️ Error during face detection. Please try again.';
                    statusDiv.className = 'verification-status status-error';
                }
                
                if (isVerifying) {
                    verificationTimeoutId = setTimeout(verifyLoop, 50);
                }
            }
            
            verifyLoop();
            
        } catch (error) {
            console.error('Error fetching face descriptor:', error);
            statusDiv.innerHTML = '❌ Error loading face data. Please try again.';
            statusDiv.className = 'verification-status status-error';
            isVerifying = false;
        }
    }

    function stopCamera() {
        if (verificationTimeoutId) {
            clearTimeout(verificationTimeoutId);
            verificationTimeoutId = null;
        }
        if (stream) {
            stream.getTracks().forEach(track => {
                track.stop();
            });
            stream = null;
        }
        if (video) {
            video.srcObject = null;
        }
        isVerifying = false;
        challengeDirection = null;
    }

    // Open modal
    openBtn.addEventListener('click', async () => {
        try {
            modal.classList.add('active');
            modal.style.display = 'flex';

            statusDiv.innerHTML = 'Initializing...';
            statusDiv.className = 'verification-status status-loading';

            if (!modelsLoaded) {
                await loadModels();
            }

            startCameraBtn.style.display = 'block';

        } catch (error) {
            statusDiv.innerHTML = '❌ ERROR: ' + error.message;
            statusDiv.className = 'verification-status status-error';
            console.error(error);
        }
    });

    // Start camera button
    startCameraBtn.addEventListener('click', () => {
        startCameraBtn.style.display = 'none';
        startCamera();
    });

    // Close modal
    closeBtn.addEventListener('click', () => {
        modal.classList.remove('active');
        modal.style.display = 'none';
        stopCamera();
        startCameraBtn.style.display = 'block';
    });

    // Close modal when clicking outside
    const modalOverlay = document.getElementById('faceModal');

    if (modalOverlay) {
        modalOverlay.addEventListener('click', (e) => {
            if (e.target === modalOverlay) {
                modalOverlay.classList.remove('active');
                modalOverlay.style.display = 'none';
                stopCamera();
                startCameraBtn.style.display = 'block';
            }
        });
    }
});
</script>

</body>
</html>