<?php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Invoices - E-Bills Extraction</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        /* Hidden file input trick */
        #fileInput {
            display: none;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
  <div class="container-fluid px-4">
    <a class="navbar-brand" href="dashboard.php">
        <i class="bi bi-receipt"></i> E-Bills AI
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarText" aria-controls="navbarText" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarText">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link" href="dashboard.php">Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="upload.php">Upload Invoices</a>
        </li>
      </ul>
      <span class="navbar-text">
        <span class="me-3">Welcome, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
        <a href="logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
      </span>
    </div>
  </div>
</nav>

<div class="container mt-5 fade-in" style="max-width: 800px;">
    <div class="glass-panel p-5">
        <div class="text-center mb-4">
            <h2 class="fw-bold">Upload Invoices</h2>
            <p class="text-muted">Upload PNG, JPG, or PDF (if supported via Ghostscript) to automatically extract data via Tesseract OCR.</p>
        </div>

        <form action="process.php" method="POST" enctype="multipart/form-data" id="uploadForm">
            <div class="upload-dropzone mb-4" id="dropzone">
                <i class="bi bi-cloud-arrow-up upload-icon"></i>
                <h4 class="fw-bold">Drag & Drop Files Here</h4>
                <p class="text-muted mb-0">or click to browse from your computer</p>
                <p><small>(You can select multiple files)</small></p>
                <input type="file" name="invoices[]" id="fileInput" multiple accept=".png, .jpg, .jpeg, .pdf" required>
            </div>
            
            <div id="fileList" class="mb-4 text-start"></div>

            <button type="submit" class="btn btn-primary-custom btn-lg w-100 text-white" id="uploadBtn" disabled>
                <i class="bi bi-magic"></i> Extract Data
            </button>
        </form>
    </div>
</div>

<script>
    const dropzone = document.getElementById('dropzone');
    const fileInput = document.getElementById('fileInput');
    const fileList = document.getElementById('fileList');
    const uploadBtn = document.getElementById('uploadBtn');

    // Click to open file dialog
    dropzone.addEventListener('click', () => fileInput.click());

    // Highlight on drag
    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });

    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('dragover');
    });

    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            updateFileList();
        }
    });

    fileInput.addEventListener('change', updateFileList);

    function updateFileList() {
        fileList.innerHTML = '';
        if (fileInput.files.length > 0) {
            uploadBtn.disabled = false;
            let list = '<ul class="list-group">';
            Array.from(fileInput.files).forEach(file => {
                list += `<li class="list-group-item d-flex justify-content-between align-items-center bg-transparent">
                            <span><i class="bi bi-file-image me-2"></i> ${file.name}</span>
                            <span class="badge bg-primary rounded-pill">${(file.size/1024/1024).toFixed(2)} MB</span>
                         </li>`;
            });
            list += '</ul>';
            fileList.innerHTML = list;
        } else {
            uploadBtn.disabled = true;
        }
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
