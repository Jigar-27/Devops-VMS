@extends('layouts.app')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
                        <div>
                            <h4 class="mb-1">{{ __('scan.scan_visitor_qr') }}</h4>
                            <p class="text-muted mb-0">
                                {{ __('scan.allow_camera_access') }}
                            </p>
                        </div>
                        <a href="{{ route('visitor.index') }}" class="btn btn-outline-secondary">
                            {{__('scan.back')}}
                        </a>
                    </div>

                    <div class="mt-4">
                        <div id="qr-reader" class="qr-reader rounded border bg-light">
                            <div id="qr-stage" class="qr-stage"></div>
                            <div id="scan-overlay" class="scan-overlay d-none">
                                <div class="scan-box">
                                    <div class="scan-line"></div>
                                </div>
                                <div class="scan-label">Scanning...</div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <button id="scan-again" class="btn btn-outline-primary d-none">Scan Another</button>
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="manual-token" class="form-label">{{__('scan.or_enter_qr_token')}}</label>
                        <div class="input-group">
                            <input id="manual-token" type="text" class="form-control"
                                placeholder="Paste or type the QR token">
                            <button id="manual-lookup" class="btn btn-outline-primary">{{__('scan.lookup')}}</button>
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="qr-file" class="form-label">{{__('scan.scan_image1')}}</label>
                        <div class="input-group">
                            <input id="qr-file" type="file" class="form-control" accept="image/*">
                            <button id="scan-file" class="btn btn-outline-primary">{{__('scan.scan_image')}}</button>
                        </div>
                        <div class="small text-muted mt-2">
                            {{__('scan.upload_qr_image')}}
                        </div>
                    </div>

                    <div id="scan-status" class="alert mt-4 d-none" role="alert"></div>

                    <div id="scan-result" class="mt-4 d-none">
                        <div class="card border-success">
                            <div class="card-body">
                                <h5 class="mb-3">Visit Details</h5>
                                <div class="row g-3" id="result-grid"></div>
                            </div>
                        </div>
                    </div>

                    {{-- <div class="mt-4 small text-muted">
                        Tip: QR scanning needs HTTPS (or localhost) to access the camera.
                    </div> --}}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        const lookupUrl = @json(route('visitor.scanQr.lookup'));
        const scanAgainButton = document.getElementById('scan-again');
        const manualTokenInput = document.getElementById('manual-token');
        const manualLookupButton = document.getElementById('manual-lookup');
        const qrFileInput = document.getElementById('qr-file');
        const scanFileButton = document.getElementById('scan-file');
        const statusBox = document.getElementById('scan-status');
        const resultBox = document.getElementById('scan-result');
        const resultGrid = document.getElementById('result-grid');
        const qrReader = document.getElementById('qr-reader');
        const qrStage = document.getElementById('qr-stage');
        const scanOverlay = document.getElementById('scan-overlay');

        let html5QrCode = null;
        let isScanning = false;
        let lastToken = null;
        let activeScanner = null;
        let fallbackStream = null;
        let fallbackTimer = null;
        let fallbackVideo = null;
        let scanTimeoutId = null;

        const uuidRegex = /[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i;

        function setStatus(type, message) {
            statusBox.className = `alert alert-${type} mt-4`;
            statusBox.textContent = message;
            statusBox.classList.remove('d-none');
        }

        function clearStatus() {
            statusBox.classList.add('d-none');
            statusBox.textContent = '';
        }

        function setScanningUI(isActive) {
            if (isActive) {
                scanOverlay.classList.remove('d-none');
            } else {
                scanOverlay.classList.add('d-none');
            }
        }

        function clearScanTimeout() {
            if (scanTimeoutId) {
                clearTimeout(scanTimeoutId);
                scanTimeoutId = null;
            }
        }

        function startScanTimeout() {
            clearScanTimeout();
            scanTimeoutId = setTimeout(async () => {
                if (!isScanning) return;
                await stopScanning();
                setStatus('danger', 'Unable to scan QR within 60 seconds. Try again or upload an image.');
            }, 60000);
        }

        function renderResult(data) {
            const fields = [
                ['Visitor', data.visitor_name],
                ['Official', data.official_name],
                ['Visit Date', data.visit_date],
                ['Purpose', data.purpose],
                ['Visitors', data.visitor_count],
                ['Department', data.department],
                ['Block', data.block],
                ['Floor', data.floor],
                ['Building', data.building],
                ['Pass Number', data.pass_number || '-'],
            ];

            resultGrid.innerHTML = '';

            fields.forEach(([label, value]) => {
                const col = document.createElement('div');
                col.className = 'col-md-6';

                const box = document.createElement('div');
                box.className = 'border rounded p-3 h-100';

                const labelEl = document.createElement('div');
                labelEl.className = 'text-muted small';
                labelEl.textContent = label;

                const valueEl = document.createElement('div');
                valueEl.className = 'fw-semibold';
                valueEl.textContent = value || '-';

                box.append(labelEl, valueEl);
                col.append(box);
                resultGrid.append(col);
            });

            resultBox.classList.remove('d-none');
        }

        function extractToken(rawText) {
            if (!rawText) return '';
            const match = rawText.match(uuidRegex);
            if (match && match[0]) return match[0];
            return rawText.trim();
        }

        function ensureVideoElement() {
            if (!fallbackVideo) {
                fallbackVideo = document.createElement('video');
                fallbackVideo.setAttribute('playsinline', '');
                fallbackVideo.muted = true;
                fallbackVideo.style.width = '100%';
                fallbackVideo.style.height = '100%';
            }

            qrStage.innerHTML = '';
            qrStage.appendChild(fallbackVideo);
            return fallbackVideo;
        }

        function stopFallbackScanner() {
            if (fallbackTimer) {
                clearTimeout(fallbackTimer);
                fallbackTimer = null;
            }

            if (fallbackStream) {
                fallbackStream.getTracks().forEach((track) => track.stop());
                fallbackStream = null;
            }

            if (fallbackVideo) {
                fallbackVideo.pause();
            }
        }

        async function startFallbackScanner() {
            if (!('BarcodeDetector' in window)) {
                setStatus('danger', 'Scanner library failed to load, and this browser does not support BarcodeDetector.');
                return false;
            }

            try {
                const video = ensureVideoElement();
                fallbackStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'environment' }
                });
                video.srcObject = fallbackStream;
                await video.play();

                const detector = new BarcodeDetector({ formats: ['qr_code'] });

                const scan = async () => {
                    if (!isScanning) return;

                    try {
                        const codes = await detector.detect(video);
                        if (codes.length > 0 && codes[0].rawValue) {
                            clearScanTimeout();
                            await lookupToken(codes[0].rawValue);
                            await stopScanning();
                            return;
                        }
                    } catch (error) {
                        console.error('BarcodeDetector error:', error);
                    }

                    fallbackTimer = setTimeout(scan, 250);
                };

                scan();
                return true;
            } catch (error) {
                const message = error && error.message ? error.message : String(error);
                setStatus('danger', `Camera error: ${message}`);
                console.error('Fallback camera error:', error);
                return false;
            }
        }

        async function lookupToken(token) {
            const cleanedToken = extractToken(token);
            if (!cleanedToken) {
                setStatus('warning', 'Please scan a valid QR token.');
                return;
            }

            if (cleanedToken === lastToken) {
                return;
            }

            lastToken = cleanedToken;
            clearStatus();
            resultBox.classList.add('d-none');
            setStatus('info', 'Looking up visit details...');

            try {
                const response = await fetch(`${lookupUrl}?token=${encodeURIComponent(cleanedToken)}`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                const payload = await response.json();

                if (!response.ok || !payload.status) {
                    lastToken = null;
                    setStatus('danger', payload.message || 'Visit not found.');
                    return;
                }

                clearStatus();
                window.location.href =
                    "{{ route('visits.create.fromQr', '__TOKEN__') }}"
                        .replace('__TOKEN__', cleanedToken);
            } catch (error) {
                lastToken = null;
                setStatus('danger', 'Unable to fetch visit details. Please try again.');
            }
        }

        async function startScanning() {
            if (isScanning) return;

            if (!window.isSecureContext) {
                setStatus('danger', 'Camera needs HTTPS or localhost to work.');
                return;
            }

            clearStatus();
            setScanningUI(true);

            if (typeof Html5Qrcode !== 'undefined') {
                if (!html5QrCode) {
                    html5QrCode = new Html5Qrcode('qr-reader');
                }

                try {
                    const cameras = await Html5Qrcode.getCameras();
                    if (!cameras || cameras.length === 0) {
                        setScanningUI(false);
                        setStatus('danger', 'No camera device found.');
                        return;
                    }

                    const cameraId = cameras[0].id;

                    await html5QrCode.start(
                        cameraId,
                        { fps: 10, qrbox: { width: 250, height: 250 } },
                        async (decodedText) => {
                            clearScanTimeout();
                            await lookupToken(decodedText);
                            await stopScanning();
                        },
                        () => { }
                    );

                    activeScanner = 'html5';
                } catch (error) {
                    console.error('QR camera error:', error);
                    const fallbackStarted = await startFallbackScanner();
                    if (fallbackStarted) {
                        activeScanner = 'fallback';
                    }
                }
            } else {
                const fallbackStarted = await startFallbackScanner();
                if (fallbackStarted) {
                    activeScanner = 'fallback';
                }
            }

            if (!activeScanner) {
                setScanningUI(false);
                return;
            }

            isScanning = true;
            scanAgainButton.classList.add('d-none');
            startScanTimeout();
        }

        async function stopScanning() {
            if (!isScanning) return;

            clearScanTimeout();

            if (activeScanner === 'html5' && html5QrCode) {
                try {
                    await html5QrCode.stop();
                } catch (error) {
                    // ignore
                }
            }

            if (activeScanner === 'fallback') {
                stopFallbackScanner();
            }

            activeScanner = null;

            isScanning = false;
            setScanningUI(false);
        }

        scanAgainButton.addEventListener('click', async () => {
            lastToken = null;
            clearStatus();
            resultBox.classList.add('d-none');
            await startScanning();
        });

        manualLookupButton.addEventListener('click', () => {
            const tokenValue = manualTokenInput.value;
            manualTokenInput.value = '';
            lookupToken(tokenValue);
        });
        manualTokenInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                const tokenValue = manualTokenInput.value;
                manualTokenInput.value = '';
                lookupToken(tokenValue);
            }
        });

        async function scanImageFile(file) {
            if (!file) {
                setStatus('warning', 'Please choose an image file.');
                return;
            }

            clearStatus();
            resultBox.classList.add('d-none');
            setStatus('info', 'Scanning image for QR code...');

            if (isScanning) {
                await stopScanning();
            }

            if (typeof Html5Qrcode !== 'undefined') {
                if (!html5QrCode) {
                    html5QrCode = new Html5Qrcode('qr-reader');
                }

                try {
                    const decodedText = await html5QrCode.scanFile(file, true);
                    clearStatus();
                    await lookupToken(decodedText);
                    return;
                } catch (error) {
                    console.error('scanFile error:', error);
                }
            }

            if (!('BarcodeDetector' in window)) {
                setStatus('danger', 'Cannot scan this image on this browser.');
                return;
            }

            try {
                const detector = new BarcodeDetector({ formats: ['qr_code'] });
                const image = new Image();
                const objectUrl = URL.createObjectURL(file);

                image.onload = async () => {
                    URL.revokeObjectURL(objectUrl);

                    const canvas = document.createElement('canvas');
                    canvas.width = image.width;
                    canvas.height = image.height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(image, 0, 0);

                    qrStage.innerHTML = '';
                    qrStage.appendChild(image);

                    const codes = await detector.detect(canvas);
                    if (codes.length === 0 || !codes[0].rawValue) {
                        setStatus('danger', 'No QR code found in this image.');
                        return;
                    }

                    clearStatus();
                    await lookupToken(codes[0].rawValue);
                };

                image.onerror = () => {
                    setStatus('danger', 'Unable to read the image file.');
                };

                image.src = objectUrl;
            } catch (error) {
                const message = error && error.message ? error.message : String(error);
                setStatus('danger', `Image scan error: ${message}`);
            }
        }

        scanFileButton.addEventListener('click', () => {
            const file = qrFileInput.files[0];
            qrFileInput.value = '';
            scanImageFile(file);
        });
    </script>
@endpush