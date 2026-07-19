<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Face Recognition Alignment - Fixed Camera & Registration</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(145deg, #1a1e2c 0%, #0f1219 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', 'Poppins', system-ui, -apple-system, 'Inter', sans-serif;
            padding: 24px 20px;
        }

        .card {
            background: rgba(22, 26, 35, 0.85);
            backdrop-filter: blur(8px);
            border-radius: 2rem;
            padding: 1.5rem 1.8rem 2rem 1.8rem;
            box-shadow: 0 25px 45px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.05);
        }

        h2 {
            font-weight: 600;
            font-size: 1.8rem;
            letter-spacing: -0.3px;
            background: linear-gradient(135deg, #E9F0FF 0%, #B5C9FF 100%);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            margin-bottom: 0.25rem;
        }

        .student-info {
            background: rgba(59, 130, 246, 0.15);
            border-radius: 1rem;
            padding: 0.5rem 1rem;
            margin: 0.75rem 0 1rem 0;
            display: inline-block;
            border-left: 3px solid #3b82f6;
        }

        .student-info span {
            color: #b9c8ff;
            font-weight: 500;
        }

        .sub {
            color: #8e9aaf;
            font-weight: 500;
            margin-bottom: 1.4rem;
            font-size: 0.9rem;
        }

        #container {
            position: relative;
            width: 640px;
            height: 480px;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 20px 35px -12px rgba(0,0,0,0.5), 0 0 0 3px rgba(59,130,246,0.3);
            background: #000;
        }

        video, canvas {
            position: absolute;
            top: 0;
            left: 0;
            border-radius: 24px;
        }

        /* Mirrored camera view for natural interaction */
        video {
            object-fit: cover;
            transform: scaleX(-1);
        }

        canvas {
            transform: scaleX(-1);
        }

        .info-panel {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            gap: 18px;
            flex-wrap: wrap;
        }

        .status-badge {
            background: #0e111b;
            border-radius: 60px;
            padding: 8px 20px;
            font-weight: 500;
            font-size: 0.85rem;
            color: #cdd9ff;
            border: 1px solid #2d3748;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .indicator {
            width: 10px;
            height: 10px;
            border-radius: 10px;
            background: #f97316;
            transition: all 0.1s linear;
        }

        .indicator.active {
            background: #22c55e;
            box-shadow: 0 0 8px #22c55e;
        }

        button {
            background: #1e293b;
            border: none;
            padding: 10px 28px;
            border-radius: 40px;
            font-weight: 600;
            color: white;
            font-family: inherit;
            cursor: pointer;
            transition: 0.2s;
            border: 1px solid #334155;
        }

        button:hover:not(:disabled) {
            background: #2d3a52;
            border-color: #5b7c9e;
            transform: scale(0.97);
        }

        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .capture-btn-ready {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            border-color: #22c55e;
            box-shadow: 0 0 12px rgba(34,197,94,0.3);
        }

        .footnote {
            font-size: 0.7rem;
            text-align: center;
            margin-top: 18px;
            color: #5f6c84;
        }

        @media (max-width: 700px) {
            #container {
                width: 92vw;
                height: calc(92vw * 0.75);
            }
            .card {
                padding: 1rem;
            }
            h2 {
                font-size: 1.4rem;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
</head>
<body>
<div class="card">
    <h2>🔄 Face Registration</h2>
    <div class="student-info" id="studentInfoArea">
        <span>👨‍🎓 Loading student info...</span>
    </div>
    <div class="sub">Position your face inside the oval — mirrored camera view</div>

    <div id="container">
        <video id="video" width="640" height="480" autoplay muted playsinline></video>
    </div>

    <div class="info-panel">
        <div class="status-badge">
            <span class="indicator" id="liveIndicator"></span>
            <span id="statusMessage">📷 initializing camera...</span>
        </div>
        <button id="resetHintBtn">⟳ reset guide</button>
    </div>
    <div style="text-align:center;margin-top:20px;">
        <button id="captureFaceBtn" disabled>💾 Register Face</button>
    </div>
    <div class="footnote">
        ✨ Oval turns <span style="color:#22c55e;">GREEN</span> when face is centered & properly sized<br>
        📸 Mirrored orientation — like looking into a mirror for easy alignment
    </div>
</div>

<script>
    (async function start() {
        console.log("Face Registration - Mirrored View");
        
        const statusMsgSpan = document.getElementById('statusMessage');
        const indicatorDot = document.getElementById('liveIndicator');
        const video = document.getElementById('video');
        const captureBtn = document.getElementById('captureFaceBtn');
        const resetBtn = document.getElementById('resetHintBtn');
        const studentInfoArea = document.getElementById('studentInfoArea');
        
        // Get student info from URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        const studentId = urlParams.get('student_id');
        const studentName = urlParams.get('student_name') || urlParams.get('name') || 'Student';
        
        if (studentId) {
            studentInfoArea.innerHTML = `<span>👨‍🎓 Student: ${decodeURIComponent(studentName)} (ID: ${studentId})</span>`;
        } else {
            studentInfoArea.innerHTML = `<span>⚠️ No student ID provided. Please use ?student_id=123&student_name=Name</span>`;
        }
        
        // Model URLs - reliable CDN
        const MODEL_URL = 'https://justadudewhohacks.github.io/face-api.js/models';
        
        indicatorDot.style.background = "#facc15";
        statusMsgSpan.innerText = "⏳ loading AI models...";
        
        // Load models with fallback
        let modelsLoaded = false;
        try {
            await Promise.all([
                faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_URL),
                faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
            ]);
            modelsLoaded = true;
            console.log("✅ Models loaded from CDN");
        } catch (err) {
            console.warn("CDN model load failed, trying local path");
            try {
                await Promise.all([
                    faceapi.nets.ssdMobilenetv1.loadFromUri('./models'),
                    faceapi.nets.faceLandmark68Net.loadFromUri('./models'),
                    faceapi.nets.faceRecognitionNet.loadFromUri('./models')
                ]);
                modelsLoaded = true;
                console.log("✅ Models loaded from local");
            } catch (localErr) {
                statusMsgSpan.innerText = "❌ AI models unavailable";
                indicatorDot.style.background = "#ef4444";
                return;
            }
        }
        
        if (!modelsLoaded) return;
        statusMsgSpan.innerText = "📷 requesting camera...";
        
        // REQUEST CAMERA - Mirrored selfie/mirror orientation
        let stream = null;
        try {
            // Use facingMode: "user" with CSS scaleX(-1) transform
            // This gives mirrored camera feed (like a selfie view/mirror)
            stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: "user"
                }
            });
            video.srcObject = stream;
            await video.play();
            console.log("Camera active, video dimensions:", video.videoWidth, video.videoHeight);
        } catch (err) {
            console.error("Camera error:", err);
            statusMsgSpan.innerText = "⚠️ Camera access denied";
            indicatorDot.style.background = "#ef4444";
            return;
        }
        
        // Wait for video to be fully ready
        await new Promise((resolve) => {
            if (video.readyState >= 2 && video.videoWidth > 0) {
                resolve();
            } else {
                video.addEventListener('loadeddata', () => resolve(), { once: true });
            }
        });
        
        // Extra delay for stability
        await new Promise(r => setTimeout(r, 150));
        
        // Create canvas overlay
        const canvas = faceapi.createCanvasFromMedia(video);
        document.getElementById('container').appendChild(canvas);
        
        // Configuration
        let ovalWidth = 230;
        let ovalHeight = 310;
        let ovalCenterX = canvas.width / 2;
        let ovalCenterY = canvas.height / 2;
        
        function resizeCanvasAndOval() {
            if (!video.videoWidth || !video.videoHeight) return;
            
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            
            faceapi.matchDimensions(canvas, { width: canvas.width, height: canvas.height });
            
            ovalCenterX = canvas.width / 2;
            ovalCenterY = canvas.height / 2;
            
            // Responsive oval size
            ovalWidth = Math.min(250, canvas.width * 0.42);
            ovalHeight = Math.min(330, canvas.height * 0.68);
        }
        
        resizeCanvasAndOval();
        
        // If video dimensions change (rare), update
        video.addEventListener('resize', () => resizeCanvasAndOval());
        
        // Face registration state
        let faceReady = false;
        let currentDescriptor = null;
        let lastDetectionTime = 0;
        
        // Reset button just provides visual feedback
        resetBtn.addEventListener('click', () => {
            statusMsgSpan.innerText = "🔄 guide centered • place face in oval";
            setTimeout(() => {
                if (statusMsgSpan.innerText.includes("guide centered")) {
                    // Will be overwritten by detection loop
                }
            }, 1500);
        });
        
        // Register face function
        async function registerFace() {
            if (!faceReady || !currentDescriptor) {
                alert('Please center your face in the green oval first.');
                return;
            }
            
            if (!studentId) {
                alert('Missing student ID. Please provide student_id in URL.');
                return;
            }
            
            captureBtn.disabled = true;
            const originalText = captureBtn.innerHTML;
            captureBtn.innerHTML = '⏳ saving...';
            
            try {
                const response = await fetch('save_descriptor.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        student_id: studentId,
                        student_name: decodeURIComponent(studentName || 'Unknown'),
                        descriptor: currentDescriptor
                    })
                });
                
                // Check if response is ok
                let result;
                const responseText = await response.text();
                try {
                    result = JSON.parse(responseText);
                } catch (e) {
                    console.error("Invalid JSON response:", responseText);
                    throw new Error("Server returned invalid response");
                }
                
                if (result.success) {
                    // Send message to parent if in iframe
                    if (window.parent !== window) {
                        window.parent.postMessage({
                            type: 'face_registered',
                            success: true,
                            message: result.message || 'Face registered successfully!',
                            student_id: studentId
                        }, '*');
                    }
                    alert('✅ ' + (result.message || 'Face registered successfully!'));
                    // Optionally redirect or close modal
                    if (result.redirect) {
                        window.location.href = result.redirect;
                    }
                } else {
                    alert('❌ ' + (result.message || 'Registration failed. Please try again.'));
                    captureBtn.disabled = false;
                    captureBtn.innerHTML = originalText;
                    // Re-enable only if face still ready
                    if (faceReady) captureBtn.disabled = false;
                }
            } catch (err) {
                console.error('Save error:', err);
                alert('Network error: Could not save face descriptor.\n' + err.message);
                captureBtn.disabled = false;
                captureBtn.innerHTML = originalText;
                if (faceReady) captureBtn.disabled = false;
            }
        }
        
        captureBtn.addEventListener('click', registerFace);
        
        // Listen for messages from parent
        window.addEventListener('message', function(event) {
            if (event.data && event.data.type === 'face_registered') {
                if (event.data.success) {
                    alert(event.data.message || 'Registration complete!');
                    window.location.reload();
                }
            }
        });
        
        // Helper to detect if face is aligned properly
        let detectionFrameCount = 0;
        
        // Main detection loop
        async function detectionLoop() {
            if (!video || video.paused || video.ended || video.readyState < 2) {
                requestAnimationFrame(detectionLoop);
                return;
            }
            
            // Ensure canvas size matches
            if (canvas.width !== video.videoWidth || canvas.height !== video.videoHeight) {
                resizeCanvasAndOval();
            }
            
            let detections;
            try {
                detections = await faceapi.detectAllFaces(
                    video,
                    new faceapi.SsdMobilenetv1Options({ minConfidence: 0.5 })
                ).withFaceLandmarks().withFaceDescriptors();
            } catch (err) {
                console.warn("Detection error:", err);
                requestAnimationFrame(detectionLoop);
                return;
            }
            
            const resizedDetections = faceapi.resizeResults(detections, {
                width: canvas.width,
                height: canvas.height
            });
            
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            
            // Update center
            ovalCenterX = canvas.width / 2;
            ovalCenterY = canvas.height / 2;
            
            let ovalColor = "#ef4444";
            let detailedStatus = "🧑 position face in oval";
            let isAligned = false;
            let bestFace = null;
            
            // Select the face closest to the center of the oval guide
            if (resizedDetections.length > 0) {
                let minCenterDist = Infinity;
                for (let i = 0; i < resizedDetections.length; i++) {
                    const detBox = resizedDetections[i].detection.box;
                    const faceCenterX = detBox.x + detBox.width / 2;
                    const faceCenterY = detBox.y + detBox.height / 2;
                    const distToCenter = Math.sqrt(
                        Math.pow(faceCenterX - ovalCenterX, 2) +
                        Math.pow(faceCenterY - ovalCenterY, 2)
                    );

                    if (distToCenter < minCenterDist) {
                        minCenterDist = distToCenter;
                        bestFace = resizedDetections[i];
                    }
                }
            }
            
            // Process best face detection
            if (bestFace) {
                const box = bestFace.detection.box;
                const faceCenterX = box.x + box.width / 2;
                const faceCenterY = box.y + box.height / 2;
                
                // Centering tolerance
                const toleranceX = 48;
                const toleranceY = 55;
                
                const centeredX = Math.abs(faceCenterX - ovalCenterX) < toleranceX;
                const centeredY = Math.abs(faceCenterY - ovalCenterY) < toleranceY;
                const isCentered = centeredX && centeredY;
                
                // Size check
                const minWidth = 125;
                const minHeight = 125;
                const maxWidth = ovalWidth + 55;
                const maxHeight = ovalHeight + 60;
                const sizeOk = box.width > minWidth && box.height > minHeight && 
                              box.width < maxWidth && box.height < maxHeight;
                
                if (isCentered && sizeOk) {
                    currentDescriptor = Array.from(bestFace.descriptor);
                    faceReady = true;
                    isAligned = true;
                    ovalColor = "#22c55e";
                    detailedStatus = "✅ ALIGNED - Click Register Now";
                    captureBtn.disabled = false;
                    captureBtn.classList.add('capture-btn-ready');
                } else {
                    faceReady = false;
                    currentDescriptor = null;
                    captureBtn.disabled = true;
                    captureBtn.classList.remove('capture-btn-ready');
                    
                    if (!isCentered) detailedStatus = "🎯 Center your face in oval";
                    else if (box.width <= minWidth || box.height <= minHeight) detailedStatus = "📏 Move closer to camera";
                    else if (box.width >= maxWidth || box.height >= maxHeight) detailedStatus = "🔍 Move slightly back";
                    ovalColor = "#f97316";
                    isAligned = false;
                }
            } else {
                faceReady = false;
                currentDescriptor = null;
                captureBtn.disabled = true;
                captureBtn.classList.remove('capture-btn-ready');
                detailedStatus = "🔍 No face detected - look at camera";
                ovalColor = "#ef4444";
            }
            
            // Update UI status
            if (isAligned) {
                indicatorDot.style.background = "#22c55e";
                indicatorDot.style.boxShadow = "0 0 8px #22c55e";
                statusMsgSpan.innerText = `✨ ${detailedStatus}`;
            } else {
                indicatorDot.style.background = "#f97316";
                indicatorDot.style.boxShadow = "0 0 5px #f97316";
                statusMsgSpan.innerText = detailedStatus;
            }
            
            // DRAW OVAL GUIDE
            ctx.save();
            ctx.shadowBlur = 0;
            
            // Outer glow effect when aligned
            if (isAligned) {
                ctx.shadowBlur = 12;
                ctx.shadowColor = "#22c55e80";
            }
            
            ctx.beginPath();
            ctx.ellipse(ovalCenterX, ovalCenterY, ovalWidth / 2, ovalHeight / 2, 0, 0, 2 * Math.PI);
            ctx.fillStyle = "rgba(59, 130, 246, 0.03)";
            ctx.fill();
            ctx.lineWidth = 4;
            ctx.strokeStyle = ovalColor;
            ctx.stroke();
            
            ctx.shadowBlur = 0;
            
            // Crosshair
            ctx.beginPath();
            ctx.moveTo(ovalCenterX - 35, ovalCenterY);
            ctx.lineTo(ovalCenterX - 12, ovalCenterY);
            ctx.moveTo(ovalCenterX + 12, ovalCenterY);
            ctx.lineTo(ovalCenterX + 35, ovalCenterY);
            ctx.moveTo(ovalCenterX, ovalCenterY - 40);
            ctx.lineTo(ovalCenterX, ovalCenterY - 14);
            ctx.moveTo(ovalCenterX, ovalCenterY + 14);
            ctx.lineTo(ovalCenterX, ovalCenterY + 40);
            ctx.lineWidth = 2;
            ctx.strokeStyle = "#ffffffbb";
            ctx.stroke();
            
            // Corner brackets
            const offset = 22;
            ctx.beginPath();
            ctx.strokeStyle = "#ffffffcc";
            ctx.lineWidth = 2.5;
            // TL
            ctx.moveTo(ovalCenterX - ovalWidth/2 + offset, ovalCenterY - ovalHeight/2);
            ctx.lineTo(ovalCenterX - ovalWidth/2, ovalCenterY - ovalHeight/2);
            ctx.lineTo(ovalCenterX - ovalWidth/2, ovalCenterY - ovalHeight/2 + offset);
            // TR
            ctx.moveTo(ovalCenterX + ovalWidth/2 - offset, ovalCenterY - ovalHeight/2);
            ctx.lineTo(ovalCenterX + ovalWidth/2, ovalCenterY - ovalHeight/2);
            ctx.lineTo(ovalCenterX + ovalWidth/2, ovalCenterY - ovalHeight/2 + offset);
            // BL
            ctx.moveTo(ovalCenterX - ovalWidth/2 + offset, ovalCenterY + ovalHeight/2);
            ctx.lineTo(ovalCenterX - ovalWidth/2, ovalCenterY + ovalHeight/2);
            ctx.lineTo(ovalCenterX - ovalWidth/2, ovalCenterY + ovalHeight/2 - offset);
            // BR
            ctx.moveTo(ovalCenterX + ovalWidth/2 - offset, ovalCenterY + ovalHeight/2);
            ctx.lineTo(ovalCenterX + ovalWidth/2, ovalCenterY + ovalHeight/2);
            ctx.lineTo(ovalCenterX + ovalWidth/2, ovalCenterY + ovalHeight/2 - offset);
            ctx.stroke();
            
            // Status text
            ctx.save();
            ctx.font = "500 14px 'Segoe UI', Inter, system-ui";
            ctx.fillStyle = ovalColor;
            ctx.textAlign = "center";
            ctx.translate(ovalCenterX, ovalCenterY + ovalHeight/2 - 12);
            ctx.scale(-1, 1);
            ctx.fillText(detailedStatus, 0, 0);
            ctx.restore();
            
            // Draw bounding box feedback for the targeted face
            if (bestFace) {
                const box = bestFace.detection.box;
                if (!isAligned) {
                    ctx.beginPath();
                    ctx.rect(box.x, box.y, box.width, box.height);
                    ctx.lineWidth = 2;
                    ctx.strokeStyle = "#facc15cc";
                    ctx.setLineDash([6, 8]);
                    ctx.stroke();
                    ctx.setLineDash([]);
                    // Center indicator
                    const fcX = box.x + box.width/2;
                    const fcY = box.y + box.height/2;
                    ctx.beginPath();
                    ctx.arc(fcX, fcY, 5, 0, 2*Math.PI);
                    ctx.fillStyle = "#facc15aa";
                    ctx.fill();
                } else {
                    ctx.beginPath();
                    ctx.rect(box.x, box.y, box.width, box.height);
                    ctx.lineWidth = 3;
                    ctx.strokeStyle = "#22c55e";
                    ctx.shadowBlur = 6;
                    ctx.shadowColor = "#22c55e";
                    ctx.stroke();
                    ctx.shadowBlur = 0;
                }
            }
            
            ctx.restore();
            
            // Small tip when no face
            if (!bestFace) {
                ctx.save();
                ctx.font = "13px monospace";
                ctx.fillStyle = "#8e9aaf";
                ctx.textAlign = "center";
                ctx.translate(ovalCenterX, ovalCenterY - 60);
                ctx.scale(-1, 1);
                ctx.fillText("👆 Look directly at camera", 0, 0);
                ctx.restore();
            }
            
            requestAnimationFrame(detectionLoop);
        }
        
        // Start detection with initial delay
        setTimeout(() => {
            detectionLoop();
        }, 200);
        
        console.log("Face registration ready - mirrored view");
    })();
</script>
</body>
</html>