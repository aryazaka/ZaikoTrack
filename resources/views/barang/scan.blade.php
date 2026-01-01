@extends('layouts.demo')
@section('title', 'Scan Barang dari Pusat')
@section('css')
<style>
    #reader {
        width: 100%;
        border: 2px solid #f8f9fa;
        border-radius: 5px;
    }
    .scanner-controls {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap; /* Allows controls to wrap on smaller screens */
    }
    /* Loading Overlay */
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 9999;
    }
    .loading-spinner {
        border: 8px solid #f3f3f3;
        border-top: 8px solid #3498db;
        border-radius: 50%;
        width: 60px;
        height: 60px;
        animation: spin 2s linear infinite;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>
@endsection
@section('breadcrumb-name')
    Scan Barang
@endsection
@section('content')
<div class="loading-overlay" id="loading-overlay">
    <div class="loading-spinner"></div>
</div>
<div class="container-fluid py-4">
    <div class="row">
        {{-- Scanner Column --}}
        <div class="col-lg-5 col-md-12 mb-4">
            <div class="card h-100">
                <div class="card-header pb-0">
                    <h4 class="card-title">QR Code Scanner</h4>
                </div>
                <div class="card-body">
                    <div class="scanner-controls mb-3">
                        <select id="camera-select" class="form-select" style="width: auto; flex-grow: 1;"></select>
                        <button id="start-scan-btn" class="btn btn-success">Mulai</button>
                        <button id="stop-scan-btn" class="btn btn-danger">Stop</button>
                    </div>
                    <div id="reader"></div>
                    <div id="scan-result" class="mt-3"></div>
                </div>
            </div>
        </div>

        {{-- Form Column --}}
        <div class="col-lg-7 col-md-12 mb-4">
            <div class="card h-100">
                <div class="card-header pb-0">
                    <h4 class="card-title">Detail Barang dari Sarpras Pusat</h4>
                </div>
                <div class="card-body">
                    @if(session('error_message'))
                        <div class="alert alert-danger mb-3" role="alert">
                            {{ session('error_message') }}
                        </div>
                    @endif
                    @if(session('success_message'))
                        <div class="alert alert-success mb-3" role="alert">
                            {{ session('success_message') }}
                        </div>
                    @endif
                    <form id="addBarangForm" action="{{ route('barang.storeFromPusat') }}" method="post">
                        @csrf
                        <input type="hidden" name="is_from_pusat" value="1">
                        <div class="form-group mb-3">
                            <label for="kode_barang">Kode Unik Barang</label>
                            <input type="text" name="kode_barang" id="kode_barang" class="form-control" readonly required>
                        </div>
                        <div class="form-group mb-3">
                            <label for="nama_barang">Nama Barang</label>
                            <input type="text" name="nama_barang" id="nama_barang" class="form-control" readonly required>
                        </div>
                        <div class="form-group mb-3">
                            <label for="merek">Merek</label>
                            <input type="text" name="merek" id="merek" class="form-control" readonly required>
                        </div>
                        <div class="form-group mb-3">
                            <label for="spesifikasi">Spesifikasi</label>
                            <textarea name="spesifikasi" id="spesifikasi" class="form-control" readonly></textarea>
                        </div>
                        <div class="form-group mb-3">
                            <label for="foto_preview">Foto</label>
                            <img id="foto_preview" src="" alt="Foto Barang" class="img-fluid border p-1" style="max-height: 200px; display: none;">
                            <input type="hidden" name="foto" id="foto">
                        </div>
                        <div class="form-group mb-3">
                            <label for="id_jenis_barang">Jenis Barang</label>
                            <select name="id_jenis_barang" id="id_jenis_barang" class="form-select" required>
                                <option value="" disabled selected>Pilih Jenis Barang</option>
                                @foreach($jenisBarang as $jenis)
                                    <option value="{{ $jenis->id_jenis_barang }}">{{ $jenis->nama_jenis_barang }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary" id="submitBtn" disabled>Tambah ke Inventaris</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
{{-- QR Code Scanner Library --}}
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const resultContainer = document.getElementById('scan-result');
    const submitBtn = document.getElementById('submitBtn');
    const startScanBtn = document.getElementById('start-scan-btn');
    const stopScanBtn = document.getElementById('stop-scan-btn');
    const cameraSelect = document.getElementById('camera-select');

    // --- Using the core Html5Qrcode class for more control ---
    const html5QrCode = new Html5Qrcode("reader");

    const onScanSuccess = (decodedText, decodedResult) => {
        // Stop scanning after a success
        stopScanning();
        resultContainer.innerHTML = `<div class="alert alert-success mt-3" role="alert">Scan Berhasil! Mengambil data...</div>`;

        let kodeUnik = '';
        try {
            const match = decodedText.match(/kodeunik=([^/]+)/);
            if (match && match[1]) {
                kodeUnik = match[1];
            } else {
                const urlObj = new URL(decodedText);
                kodeUnik = urlObj.searchParams.get('kodeunik');
            }
            if (!kodeUnik) throw new Error('Parameter "kodeunik" tidak ditemukan di QR code.');
        } catch (e) {
            resultContainer.innerHTML = `<div class="alert alert-danger mt-3" role="alert">Error mem-parsing QR Code. ${e.message}</div>`;
            return;
        }
        
        const loadingOverlay = document.getElementById('loading-overlay');

        // Show loading overlay
        loadingOverlay.style.display = 'flex';

        fetch(`/api/barang-pusat/${kodeUnik}`)
            .then(response => {
                if (!response.ok) throw new Error(`Gagal mengambil data dari server. Status: ${response.status}`);
                return response.json();
            })
            .then(data => {
                // Hide loading overlay
                loadingOverlay.style.display = 'none';

                if (data.success) {
                    resultContainer.innerHTML = `<div class="alert alert-info mt-3" role="alert">Data ditemukan. Silakan periksa form.</div>`;
                    document.getElementById('kode_barang').value = data.data.kodeUnik;
                    document.getElementById('nama_barang').value = data.data.namaBarang;
                    document.getElementById('merek').value = data.data.merk;
                    document.getElementById('spesifikasi').value = data.data.spesifikasi;
                    
                    const fotoPreview = document.getElementById('foto_preview');
                    const fotoInput = document.getElementById('foto');
                    if (data.data.foto) {
                        fotoPreview.src = data.data.foto;
                        fotoPreview.style.display = 'block';
                        fotoInput.value = data.data.foto;
                    } else {
                        fotoPreview.style.display = 'none';
                        fotoInput.value = '';
                    }
                    submitBtn.disabled = false;
                } else {
                    resultContainer.innerHTML = `<div class="alert alert-danger mt-3" role="alert"><strong>Error:</strong> ${data.message || 'Data barang tidak ditemukan.'}</div>`;
                }
            })
            .catch(error => {
                // Hide loading overlay
                loadingOverlay.style.display = 'none';
                resultContainer.innerHTML = `<div class="alert alert-danger mt-3" role="alert"><strong>Error:</strong> ${error.message}</div>`;
            });
    };

    const onScanFailure = (error) => {
        // The library calls this often, so we don't display continuous errors.
        // console.warn(`QR error = ${error}`);
    };
    
    // --- Functions to control scanning ---
    let isScanning = false;
    function startScanning() {
        if(isScanning) return;
        const deviceId = cameraSelect.value;
        if (!deviceId) {
            resultContainer.innerHTML = `<div class="alert alert-warning mt-3" role="alert">Pilih kamera terlebih dahulu.</div>`;
            return;
        }
        isScanning = true;
        resultContainer.innerHTML = '';
        html5QrCode.start(
            deviceId, 
            {
                fps: 10,
                qrbox: (viewfinderWidth, viewfinderHeight) => {
                    let minEdge = Math.min(viewfinderWidth, viewfinderHeight);
                    let qrboxSize = Math.floor(minEdge * 0.7);
                    return { width: qrboxSize, height: qrboxSize };
                }
            },
            onScanSuccess,
            onScanFailure
        ).catch((err) => {
            isScanning = false;
            console.error("Unable to start scanning", err);
            resultContainer.innerHTML = `<div class="alert alert-danger mt-3" role="alert">Gagal memulai scan. Pastikan izin kamera diberikan.</div>`;
        });
    }

    function stopScanning() {
        if (!isScanning) return;
        try {
            html5QrCode.stop().then((ignore) => {
                isScanning = false;
                resultContainer.innerHTML = `<div class="alert alert-secondary mt-3" role="alert">Pemindaian dihentikan.</div>`;
            }).catch((err) => {
                isScanning = false;
                console.error("Unable to stop scanning", err);
            });
        } catch (err) {
            isScanning = false;
            console.error("Unable to stop scanning", err);
        }
    }

    // --- Event Listeners for Custom UI ---
    startScanBtn.addEventListener('click', startScanning);
    stopScanBtn.addEventListener('click', stopScanning);

    // --- Populate Camera Dropdown ---
    Html5Qrcode.getCameras().then(devices => {
        if (devices && devices.length) {
            devices.forEach(device => {
                const option = document.createElement('option');
                option.value = device.id;
                option.textContent = device.label || `Kamera ${cameraSelect.options.length + 1}`;
                cameraSelect.appendChild(option);
            });
        } else {
            resultContainer.innerHTML = `<div class="alert alert-danger mt-3" role="alert">Tidak ada kamera yang ditemukan.</div>`;
        }
    }).catch(err => {
        console.error("Error getting cameras", err);
        resultContainer.innerHTML = `<div class="alert alert-danger mt-3" role="alert">Gagal mendapatkan akses kamera. Harap izinkan akses kamera di browser Anda.</div>`;
    });
});
</script>
@endpush
