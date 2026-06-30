<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
$PAGE_TITLE = 'Attendance Dashboard';
include __DIR__ . '/includes/header.php';
?>

<ul class="nav nav-tabs mb-4" role="tablist">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-in">
    <i class="bi bi-box-arrow-in-right"></i> Attendance In</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-out">
    <i class="bi bi-box-arrow-right"></i> Attendance Out</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-manual">
    <i class="bi bi-pencil-square"></i> Manual Out-Time</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-search">
    <i class="bi bi-search"></i> Search & Report</button></li>
</ul>

<div class="tab-content">

  <!-- ================= IN ================= -->
  <div class="tab-pane fade show active" id="tab-in">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="card-title fw-bold">Mark Attendance — IN</h5>
        <form id="form-in" class="row g-3 mt-1" enctype="multipart/form-data">
          <input type="hidden" name="type" value="in">
          <div class="col-md-6">
            <label class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" list="user-names" class="form-control" required>
            <datalist id="user-names"></datalist>
          </div>
          <div class="col-md-6">
            <label class="form-label">Role <span class="text-danger">*</span></label>
            <select name="role" class="form-select" required>
              <option value="">— select —</option>
              <option>Mistry</option><option>Helper</option><option>General</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Selfie / Photo (camera or upload)</label>
            <input type="file" name="photo_file" accept="image/*" capture="user" class="form-control photo-input">
            <input type="hidden" name="photo_data" class="photo-data">
            <div class="mt-2"><img class="photo-preview img-thumbnail d-none" style="max-height:160px"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Location (auto)</label>
            <input type="text" class="form-control loc-display" placeholder="Detecting..." readonly>
            <input type="hidden" name="latitude" class="lat">
            <input type="hidden" name="longitude" class="lng">
          </div>
          <div class="col-12">
            <button class="btn btn-success btn-lg"><i class="bi bi-check-circle"></i> Save IN-Time</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ================= OUT ================= -->
  <div class="tab-pane fade" id="tab-out">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="card-title fw-bold">Mark Attendance — OUT</h5>
        <form id="form-out" class="row g-3 mt-1" enctype="multipart/form-data">
          <input type="hidden" name="type" value="out">
          <div class="col-md-6">
            <label class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" list="user-names" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Hazri</label>
            <select name="hazri" class="form-select">
              <option value="1">1</option><option value="2">2</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Selfie / Photo</label>
            <input type="file" name="photo_file" accept="image/*" capture="user" class="form-control photo-input">
            <input type="hidden" name="photo_data" class="photo-data">
            <div class="mt-2"><img class="photo-preview img-thumbnail d-none" style="max-height:160px"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Location (auto)</label>
            <input type="text" class="form-control loc-display" placeholder="Detecting..." readonly>
            <input type="hidden" name="latitude" class="lat">
            <input type="hidden" name="longitude" class="lng">
          </div>
          <div class="col-12">
            <button class="btn btn-danger btn-lg"><i class="bi bi-check-circle"></i> Save OUT-Time</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ================= MANUAL ================= -->
  <div class="tab-pane fade" id="tab-manual">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="card-title fw-bold">Manual Out-Time Entry</h5>
        <p class="text-muted small">Use this when worker forgot to mark Out — no photo required.</p>
        <form id="form-manual" class="row g-3 mt-1">
          <input type="hidden" name="type" value="manual">
          <div class="col-md-4">
            <label class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" list="user-names" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Role</label>
            <select name="role" class="form-select">
              <option>Mistry</option><option>Helper</option><option>General</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Date <span class="text-danger">*</span></label>
            <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Out-Time</label>
            <input type="time" name="out_time" class="form-control" value="<?= date('H:i') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Hazri <span class="text-danger">*</span></label>
            <select name="hazri" class="form-select" required>
              <option value="1">1</option><option value="2">2</option>
            </select>
          </div>
          <div class="col-12">
            <button class="btn btn-primary btn-lg"><i class="bi bi-save"></i> Save Manual Entry</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ================= SEARCH ================= -->
  <div class="tab-pane fade" id="tab-search">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="card-title fw-bold">Search & Generate Report</h5>
        <form id="form-search" class="row g-3 mt-1">
          <div class="col-md-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" placeholder="Any part of name">
          </div>
          <div class="col-md-2">
            <label class="form-label">Role</label>
            <select name="role" class="form-select">
              <option value="">All</option>
              <option>Mistry</option><option>Helper</option><option>General</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">From</label>
            <input type="date" name="from" class="form-control" value="<?= date('Y-m-01') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">To</label>
            <input type="date" name="to" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="col-md-1 d-grid">
            <label class="form-label">&nbsp;</label>
            <button class="btn btn-dark"><i class="bi bi-search"></i></button>
          </div>
        </form>

        <div class="d-flex gap-2 mt-3">
          <button id="btn-excel" class="btn btn-outline-success btn-sm" disabled>
            <i class="bi bi-file-earmark-excel"></i> Export Excel</button>
          <button id="btn-pdf" class="btn btn-outline-danger btn-sm" disabled>
            <i class="bi bi-file-earmark-pdf"></i> Export PDF</button>
        </div>

        <div class="table-responsive mt-3">
          <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-dark">
              <tr>
                <th>#</th><th>Date</th><th>Name</th><th>Role</th>
                <th>In-Time</th><th>Out-Time</th><th>Hazri</th>
                <th>In Photo</th><th>Out Photo</th>
              </tr>
            </thead>
            <tbody id="search-tbody">
              <tr><td colspan="9" class="text-center text-muted">Run a search to see results</td></tr>
            </tbody>
            <tfoot>
              <tr class="fw-bold table-warning">
                <td colspan="6" class="text-end">Total Hazri:</td>
                <td colspan="3" id="total-hazri">0</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- Toast -->
<div class="position-fixed top-0 end-0 p-3" style="z-index:1080">
  <div id="toast" class="toast align-items-center text-bg-dark border-0" role="alert">
    <div class="d-flex"><div class="toast-body" id="toast-body"></div>
      <button class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
