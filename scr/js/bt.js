const API_URL = 'api.php';

let appState = {
  departments: [],
  labs: [],
  equipment: [],
  borrows: [],
  maintenances: []
};

// ==========================================
// 1. TIỆN ÍCH & GIAO TIẾP API MYSQL (FETCH)
// ==========================================
function ensureHttpProtocol() {
  if (window.location.protocol === 'file:') {
    alert(
      'Bạn đang mở trực tiếp file HTML (file://). Để kết nối PHP & MySQL, hãy mở qua XAMPP theo địa chỉ http://localhost/set_ems/!'
    );
    return false;
  }
  return true;
}

async function apiRequest(action, method = 'GET', payload = null) {
  if (!ensureHttpProtocol()) {
    throw new Error('Cần chạy qua HTTP (XAMPP localhost) để gọi api.php');
  }

  const options = {
    method,
    credentials: 'same-origin',
    headers: {}
  };

  if (payload !== null) {
    options.headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(payload);
  }

  const response = await fetch(`${API_URL}?action=${encodeURIComponent(action)}`, options);
  const result = await response.json().catch(() => ({
    ok: false,
    message: `Máy chủ trả về phản hồi không hợp lệ (HTTP ${response.status}).`
  }));

  if (response.status === 401 && action !== 'login') {
    setAuthUI(false);
  }

  if (!response.ok || !result.ok) {
    throw new Error(result.message || `Lỗi kết nối máy chủ (HTTP ${response.status})`);
  }

  return result;
}

function applyServerData(data) {
  if (!data) return;
  appState = {
    departments: Array.isArray(data.departments) ? data.departments : [],
    labs: Array.isArray(data.labs) ? data.labs : [],
    equipment: Array.isArray(data.equipment) ? data.equipment : [],
    borrows: Array.isArray(data.borrows) ? data.borrows : [],
    maintenances: Array.isArray(data.maintenances) ? data.maintenances : []
  };
  refreshAllViews();
}

async function loadDataFromServer() {
  const res = await apiRequest('bootstrap', 'GET');
  applyServerData(res.data);
}

async function resetSampleData() {
  if (!confirm('Khôi phục toàn bộ dữ liệu mẫu trên MySQL (Remote máy lạnh, Remote TV, Remote máy chiếu, Mic loa)?')) {
    return;
  }
  try {
    const res = await apiRequest('reset_sample', 'POST', {});
    applyServerData(res.data);
    showToast(res.message || 'Đã khôi phục dữ liệu mẫu thành công!');
  } catch (err) {
    alert(err.message);
  }
}

function getTodayLocalISO() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, '0');
  const day = String(now.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function isOverdue(dueDateStr, status) {
  if (status === 'returned' || !dueDateStr) return false;
  return dueDateStr < getTodayLocalISO();
}

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function switchTab(tabId) {
  const targetTab = document.getElementById(`tab-${tabId}`);
  const targetNav = document.querySelector(`.nav-item[data-tab="${tabId}"]`);
  if (!targetTab || !targetNav) return;

  document.querySelectorAll('.tab-section').forEach(sec => sec.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(btn => btn.classList.remove('active'));

  targetTab.classList.add('active');
  targetNav.classList.add('active');

  const titles = {
    dashboard: 'Tổng quan hệ thống',
    equipment: 'Danh mục Thiết bị (Remote, Mic, Loa)',
    borrow: 'Quản lý Mượn - Trả Thiết bị',
    maintenance: 'Danh sách Báo hỏng Thiết bị',
    labs: 'Danh sách Phòng học & Thực hành'
  };
  document.getElementById('pageTitle').textContent = titles[tabId] || 'SET-EMS';
  document.getElementById('sidebar').classList.remove('show');
}

function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('show');
}

function openModal(id) {
  const modal = document.getElementById(id);
  if (modal) modal.classList.add('open');
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (modal) modal.classList.remove('open');
}

function showToast(msg) {
  const container = document.getElementById('toastContainer');
  if (!container) return;
  const toast = document.createElement('div');
  toast.className = 'toast';
  toast.textContent = msg;
  container.appendChild(toast);
  setTimeout(() => toast.remove(), 3000);
}

// ==========================================
// 2. RENDER DASHBOARD
// ==========================================
function renderDashboard() {
  const eqs = appState.equipment;
  const readyCount = eqs.filter(e => e.status === 'ready').length;
  const borrowedCount = eqs.filter(e => e.status === 'borrowed').length;
  const brokenCount = eqs.filter(e => e.status === 'broken').length;

  const activeBorrows = appState.borrows.filter(b => b.status === 'borrowing');
  const overdueBorrows = activeBorrows.filter(b => isOverdue(b.dueDate, b.status));

  document.getElementById('kpiTotal').textContent = eqs.length;
  document.getElementById('kpiReady').textContent = readyCount;
  document.getElementById('kpiBorrowed').textContent = borrowedCount;
  document.getElementById('kpiMaint').textContent = brokenCount;
  document.getElementById('kpiOverdueSub').textContent = `${overdueBorrows.length} phiếu quá hạn`;

  document.getElementById('navEquipmentCount').textContent = eqs.length;
  document.getElementById('navBorrowCount').textContent = activeBorrows.length;
  document.getElementById('navMaintCount').textContent = brokenCount;

  const departments = appState.departments.length
    ? appState.departments
    : [...new Set(eqs.map(e => e.dept).filter(Boolean))];

  const deptHtml = departments.map(dept => {
    const items = eqs.filter(e => e.dept === dept);
    const percent = eqs.length ? Math.round((items.length / eqs.length) * 100) : 0;
    return `
      <div class="dept-row">
        <div class="dept-meta">
          <span>${escapeHtml(dept)}</span>
          <span><strong>${items.length}</strong> thiết bị</span>
        </div>
        <div class="progress-track">
          <div class="progress-fill" style="width: ${percent}%"></div>
        </div>
      </div>
    `;
  }).join('');
  document.getElementById('deptDistributionList').innerHTML = deptHtml;

  const alerts = [];
  overdueBorrows.forEach(b => {
    alerts.push(`
      <div class="alert-item danger">
        <i class="ri-alarm-warning-fill"></i>
        <div>
          <strong>Quá hạn trả thiết bị: ${escapeHtml(b.eqName)} (${escapeHtml(b.eqCode)})</strong>
          <p class="text-muted">Người mượn: ${escapeHtml(b.borrowerName)} (${escapeHtml(b.borrowerCode)}) - Hạn trả: ${escapeHtml(b.dueDate)}</p>
        </div>
      </div>
    `);
  });

  appState.maintenances
    .filter(m => m.status === 'processing')
    .forEach(m => {
      alerts.push(`
        <div class="alert-item danger">
          <i class="ri-error-warning-fill"></i>
          <div>
            <strong>Báo hỏng (${escapeHtml(m.type)}): ${escapeHtml(m.eqName)} (${escapeHtml(m.eqCode)})</strong>
            <p class="text-muted">${escapeHtml(m.issue)}</p>
          </div>
        </div>
      `);
    });

  document.getElementById('dashboardAlerts').innerHTML = alerts.length
    ? alerts.join('')
    : '<p class="text-muted">Tất cả thiết bị đang vận hành ổn định, không có cảnh báo hỏng hóc hoặc quá hạn.</p>';
}

// ==========================================
// 3. QUẢN LÝ THIẾT BỊ
// ==========================================
function getStatusBadge(status) {
  const map = {
    ready: '<span class="badge ready">Sẵn sàng</span>',
    borrowed: '<span class="badge borrowed">Đang mượn</span>',
    broken: '<span class="badge broken">Báo hỏng</span>'
  };
  return map[status] || escapeHtml(status);
}

function getStatusText(status) {
  const map = {
    ready: 'Sẵn sàng',
    borrowed: 'Đang mượn',
    broken: 'Báo hỏng'
  };
  return map[status] || status;
}

function renderEquipmentTable() {
  const keyword = document.getElementById('searchEq').value.toLowerCase().trim();
  const dept = document.getElementById('filterDept').value;
  const status = document.getElementById('filterStatus').value;

  const filtered = appState.equipment.filter(e => {
    const matchKw =
      e.code.toLowerCase().includes(keyword) ||
      e.name.toLowerCase().includes(keyword) ||
      e.serial.toLowerCase().includes(keyword) ||
      e.lab.toLowerCase().includes(keyword);
    const matchDept = dept === 'ALL' || e.dept === dept;
    const matchStatus = status === 'ALL' || e.status === status;
    return matchKw && matchDept && matchStatus;
  });

  const tbody = document.getElementById('equipmentTableBody');
  if (!filtered.length) {
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;">Không tìm thấy thiết bị phù hợp.</td></tr>';
    return;
  }

  tbody.innerHTML = filtered.map(e => `
    <tr>
      <td><span class="code-badge">${escapeHtml(e.code)}</span></td>
      <td>
        <strong>${escapeHtml(e.name)}</strong>
        <div class="text-muted">S/N: ${escapeHtml(e.serial)}${e.specs ? ' | ' + escapeHtml(e.specs) : ''}</div>
      </td>
      <td>${escapeHtml(e.dept)}</td>
      <td>${escapeHtml(e.lab)}</td>
      <td>${getStatusBadge(e.status)}</td>
      <td class="text-right">
        <button type="button" class="btn-icon" title="Xem mã QR" onclick="openQRModal('${escapeHtml(e.id)}')"><i class="ri-qr-code-line"></i></button>
        <button type="button" class="btn-icon" title="Chỉnh sửa" onclick="openEquipmentModal('${escapeHtml(e.id)}')"><i class="ri-edit-line"></i></button>
        <button type="button" class="btn-icon" title="Xóa" onclick="deleteEquipment('${escapeHtml(e.id)}')"><i class="ri-delete-bin-line"></i></button>
      </td>
    </tr>
  `).join('');
}

function populateLabSelect(selectedDept = null, selectedLabName = null) {
  const select = document.getElementById('eqLab');
  const dept = selectedDept ?? document.getElementById('eqDept')?.value;
  const matchingLabs = dept
    ? appState.labs.filter(l => l.dept === dept)
    : appState.labs;
  const labs = matchingLabs.length ? matchingLabs : appState.labs;

  select.innerHTML = labs
    .map(l => `<option value="${escapeHtml(l.name)}" data-lab-id="${escapeHtml(l.id)}">${escapeHtml(l.name)}</option>`)
    .join('');

  if (selectedLabName && labs.some(l => l.name === selectedLabName)) {
    select.value = selectedLabName;
  }
}

function openEquipmentModal(editId = null) {
  const form = document.getElementById('equipmentForm');
  form.reset();

  if (editId) {
    const eq = appState.equipment.find(x => x.id === editId);
    if (!eq) return;
    document.getElementById('eqModalTitle').textContent = 'Cập Nhật Thiết Bị';
    document.getElementById('eqEditId').value = eq.id;
    document.getElementById('eqCode').value = eq.code;
    document.getElementById('eqSerial').value = eq.serial;
    document.getElementById('eqName').value = eq.name;
    document.getElementById('eqDept').value = eq.dept;
    populateLabSelect(eq.dept, eq.lab);
    document.getElementById('eqStatus').value = eq.status;
    document.getElementById('eqSpecs').value = eq.specs || '';
  } else {
    document.getElementById('eqModalTitle').textContent = 'Thêm Thiết Bị Mới';
    document.getElementById('eqEditId').value = '';
    populateLabSelect(document.getElementById('eqDept').value);
  }
  openModal('equipmentModal');
}

async function saveEquipment(e) {
  e.preventDefault();
  const labSelect = document.getElementById('eqLab');
  const selectedOption = labSelect.options[labSelect.selectedIndex];

  const payload = {
    id: document.getElementById('eqEditId').value.trim(),
    code: document.getElementById('eqCode').value.trim(),
    serial: document.getElementById('eqSerial').value.trim(),
    name: document.getElementById('eqName').value.trim(),
    lab: labSelect.value,
    labId: selectedOption ? (selectedOption.dataset.labId || '') : '',
    status: document.getElementById('eqStatus').value,
    specs: document.getElementById('eqSpecs').value.trim()
  };

  try {
    const res = await apiRequest('save_equipment', 'POST', payload);
    closeModal('equipmentModal');
    applyServerData(res.data);
    showToast(res.message || 'Đã lưu thiết bị thành công!');
  } catch (err) {
    alert(err.message);
  }
}

async function deleteEquipment(id) {
  const eq = appState.equipment.find(x => x.id === id);
  if (!eq) return;

  if (eq.status === 'borrowed') {
    alert(`Thiết bị "${eq.name}" (${eq.code}) đang được cho mượn. Vui lòng nhận trả thiết bị trước khi xóa!`);
    return;
  }

  if (!confirm(`Bạn có chắc muốn xóa thiết bị "${eq.name}" (${eq.code})?`)) {
    return;
  }

  try {
    const res = await apiRequest('delete_equipment', 'POST', { id });
    applyServerData(res.data);
    showToast(res.message || 'Đã xóa thiết bị.');
  } catch (err) {
    alert(err.message);
  }
}

function openQRModal(id) {
  const eq = appState.equipment.find(x => x.id === id);
  if (!eq) return;
  const qrData = encodeURIComponent(`SET-EMS|${eq.code}|${eq.name}|${eq.lab}`);
  const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=${qrData}`;

  document.getElementById('qrModalContent').innerHTML = `
    <div class="qr-ticket">
      <h4>TRƯỜNG KỸ THUẬT &amp; CÔNG NGHỆ</h4>
      <p class="text-muted">${escapeHtml(eq.dept)}</p>
      <img src="${qrUrl}" alt="QR Code ${escapeHtml(eq.code)}" />
      <p><span class="code-badge">${escapeHtml(eq.code)}</span></p>
      <h4 style="margin-top:6px;">${escapeHtml(eq.name)}</h4>
      <p class="text-muted">S/N: ${escapeHtml(eq.serial)} | ${escapeHtml(eq.lab)}</p>
    </div>
  `;
  openModal('qrModal');
}

// ==========================================
// 4. QUẢN LÝ MƯỢN - TRẢ
// ==========================================
function renderBorrowTable() {
  const filter = document.getElementById('filterBorrowStatus').value;
  const list = appState.borrows.filter(b => {
    const overdue = isOverdue(b.dueDate, b.status);
    if (filter === 'ALL') return true;
    if (filter === 'overdue') return overdue;
    if (filter === 'borrowing') return b.status === 'borrowing' && !overdue;
    return b.status === filter;
  });

  const tbody = document.getElementById('borrowTableBody');
  if (!list.length) {
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:24px;">Chưa có phiếu mượn nào trong danh sách.</td></tr>';
    return;
  }

  tbody.innerHTML = list.map(b => {
    const overdue = isOverdue(b.dueDate, b.status);
    let badge = '<span class="badge ready">Đã hoàn trả</span>';
    if (b.status === 'borrowing') {
      badge = overdue
        ? '<span class="badge overdue">Quá hạn trả</span>'
        : '<span class="badge borrowed">Đang mượn</span>';
    }

    return `
      <tr>
        <td><span class="code-badge">${escapeHtml(b.id)}</span></td>
        <td><strong>${escapeHtml(b.eqName)}</strong><div class="text-muted">${escapeHtml(b.eqCode)}</div></td>
        <td><strong>${escapeHtml(b.borrowerName)}</strong><div class="text-muted">${escapeHtml(b.borrowerCode)} (${escapeHtml(b.role)})</div></td>
        <td>${escapeHtml(b.purpose)}</td>
        <td>${escapeHtml(b.borrowDate)}</td>
        <td>${escapeHtml(b.dueDate)}</td>
        <td>${badge}</td>
        <td class="text-right">
          ${b.status === 'borrowing'
            ? `<button type="button" class="btn btn-success btn-sm" onclick="returnEquipment('${escapeHtml(b.id)}')"><i class="ri-check-line"></i> Nhận trả</button>`
            : '<span class="text-muted">Hoàn tất</span>'}
        </td>
      </tr>
    `;
  }).join('');
}

function openBorrowModal() {
  const readyEqs = appState.equipment.filter(e => e.status === 'ready');
  const select = document.getElementById('borrowEqId');
  if (!readyEqs.length) {
    alert('Hiện không có thiết bị nào ở trạng thái Sẵn sàng để cho mượn!');
    return;
  }
  select.innerHTML = readyEqs
    .map(e => `<option value="${escapeHtml(e.id)}">${escapeHtml(e.code)} - ${escapeHtml(e.name)}</option>`)
    .join('');
  document.getElementById('borrowForm').reset();
  document.getElementById('borrowDueDate').value = getTodayLocalISO();
  openModal('borrowModal');
}

async function saveBorrow(e) {
  e.preventDefault();
  const payload = {
    eqId: document.getElementById('borrowEqId').value,
    borrowerName: document.getElementById('borrowerName').value.trim(),
    borrowerCode: document.getElementById('borrowerCode').value.trim(),
    role: document.getElementById('borrowerRole').value,
    purpose: document.getElementById('borrowPurpose').value.trim(),
    dueDate: document.getElementById('borrowDueDate').value
  };

  try {
    const res = await apiRequest('save_borrow', 'POST', payload);
    closeModal('borrowModal');
    applyServerData(res.data);
    showToast(res.message || 'Đã lập phiếu mượn thiết bị thành công!');
  } catch (err) {
    alert(err.message);
  }
}

async function returnEquipment(borrowId) {
  try {
    const res = await apiRequest('return_borrow', 'POST', { id: borrowId });
    applyServerData(res.data);
    showToast(res.message || 'Đã nhận trả thiết bị!');
  } catch (err) {
    alert(err.message);
  }
}

// ==========================================
// 5. QUẢN LÝ BÁO HỎNG THIẾT BỊ
// ==========================================
function renderMaintenanceTable() {
  const tbody = document.getElementById('maintenanceTableBody');
  if (!appState.maintenances.length) {
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:24px;">Chưa có phiếu báo hỏng nào.</td></tr>';
    return;
  }

  tbody.innerHTML = appState.maintenances.map(m => `
    <tr>
      <td><span class="code-badge">${escapeHtml(m.id)}</span></td>
      <td><strong>${escapeHtml(m.eqName)}</strong><div class="text-muted">${escapeHtml(m.eqCode)}</div></td>
      <td>${escapeHtml(m.type)}</td>
      <td>${escapeHtml(m.issue)}</td>
      <td>${escapeHtml(m.date)}</td>
      <td>
        ${m.status === 'processing'
          ? '<span class="badge broken">Đang báo hỏng</span>'
          : '<span class="badge ready">Đã khắc phục</span>'}
      </td>
      <td class="text-right">
        ${m.status === 'processing'
          ? `<button type="button" class="btn btn-primary btn-sm" onclick="completeMaintenance('${escapeHtml(m.id)}')"><i class="ri-check-line"></i> Đã sửa / Thay pin</button>`
          : '<span class="text-muted">Đã xong</span>'}
      </td>
    </tr>
  `).join('');
}

function openMaintenanceModal() {
  const select = document.getElementById('maintEqId');
  const availableEqs = appState.equipment.filter(e => e.status !== 'broken');
  if (!availableEqs.length) {
    alert('Tất cả thiết bị hiện đã nằm trong danh sách báo hỏng!');
    return;
  }
  select.innerHTML = availableEqs
    .map(e => `<option value="${escapeHtml(e.id)}">${escapeHtml(e.code)} - ${escapeHtml(e.name)}</option>`)
    .join('');
  document.getElementById('maintenanceForm').reset();
  openModal('maintenanceModal');
}

async function saveMaintenance(e) {
  e.preventDefault();
  const payload = {
    eqId: document.getElementById('maintEqId').value,
    type: document.getElementById('maintType').value,
    issue: document.getElementById('maintIssue').value.trim()
  };

  try {
    const res = await apiRequest('save_maintenance', 'POST', payload);
    closeModal('maintenanceModal');
    applyServerData(res.data);
    showToast(res.message || 'Đã ghi nhận báo hỏng thiết bị!');
  } catch (err) {
    alert(err.message);
  }
}

async function completeMaintenance(maintId) {
  try {
    const res = await apiRequest('complete_maintenance', 'POST', { id: maintId });
    applyServerData(res.data);
    showToast(res.message || 'Đã khắc phục sự cố thiết bị!');
  } catch (err) {
    alert(err.message);
  }
}

// ==========================================
// 6. PHÒNG HỌC & XUẤT CSV
// ==========================================
function renderLabsGrid() {
  const grid = document.getElementById('labsGrid');
  grid.innerHTML = appState.labs.map(lab => {
    const items = appState.equipment.filter(e => e.lab === lab.name);
    const ready = items.filter(e => e.status === 'ready').length;
    const broken = items.filter(e => e.status === 'broken').length;

    return `
      <div class="lab-card">
        <span class="code-badge">${escapeHtml(lab.room)}</span>
        <h4 style="margin-top:8px;">${escapeHtml(lab.name)}</h4>
        <p class="text-muted">${escapeHtml(lab.dept)}</p>
        <p class="text-muted" style="margin-top:4px;"><i class="ri-user-star-line"></i> Phụ trách: <strong>${escapeHtml(lab.manager)}</strong></p>
        <div class="lab-stats">
          <div class="lab-stat-box">
            <strong>${items.length}</strong>
            <span class="text-muted">Tổng TB</span>
          </div>
          <div class="lab-stat-box">
            <strong style="color:var(--success)">${ready}</strong>
            <span class="text-muted">Sẵn sàng</span>
          </div>
          <div class="lab-stat-box">
            <strong style="color:var(--danger)">${broken}</strong>
            <span class="text-muted">Báo hỏng</span>
          </div>
        </div>
      </div>
    `;
  }).join('');
}

function exportEquipmentCSV() {
  const headers = ['Mã Thiết Bị', 'Tên Thiết Bị', 'Serial', 'Khoa Quản Lý', 'Phòng Học', 'Trạng Thái', 'Thông Số / Ghi Chú'];
  const csvEscape = val => `"${String(val ?? '').replace(/"/g, '""')}"`;

  const rows = appState.equipment.map(e => [
    csvEscape(e.code),
    csvEscape(e.name),
    csvEscape(e.serial),
    csvEscape(e.dept),
    csvEscape(e.lab),
    csvEscape(getStatusText(e.status)),
    csvEscape(e.specs)
  ]);

  const csvContent = '\uFEFF' + [headers.map(csvEscape).join(','), ...rows.map(r => r.join(','))].join('\n');
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = `Danh_Muc_Thiet_Bi_SET_${getTodayLocalISO()}.csv`;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
  showToast('Đã xuất file Excel (CSV) thành công!');
}

function refreshAllViews() {
  renderDashboard();
  renderEquipmentTable();
  renderBorrowTable();
  renderMaintenanceTable();
  renderLabsGrid();
}

// ==========================================
// 7. QUẢN LÝ ĐĂNG NHẬP / ĐĂNG XUẤT
// ==========================================
function setAuthUI(isLoggedIn) {
  const loginOverlay = document.getElementById('loginOverlay');
  const appContainer = document.querySelector('.app-container');
  const sidebar = document.getElementById('sidebar');

  if (isLoggedIn) {
    if (loginOverlay) loginOverlay.style.display = 'none';
    if (appContainer) appContainer.style.display = 'flex';
  } else {
    if (sidebar) sidebar.classList.remove('show');
    if (appContainer) appContainer.style.display = 'none';
    if (loginOverlay) loginOverlay.style.display = 'flex';
  }
}

async function checkAuth() {
  try {
    const res = await apiRequest('auth_check', 'GET');
    if (res.loggedIn) {
      setAuthUI(true);
      await loadDataFromServer();
    } else {
      setAuthUI(false);
    }
  } catch (err) {
    setAuthUI(false);
  }
}

async function handleLogin(e) {
  e.preventDefault();
  const userInput = document.getElementById('loginUser');
  const passInput = document.getElementById('loginPass');
  const username = userInput.value.trim().toLowerCase();
  const password = passInput.value.trim();

  try {
    const res = await apiRequest('login', 'POST', { username, password });
    setAuthUI(true);
    applyServerData(res.data);
    e.target.reset();
    showToast(res.message || 'Đăng nhập hệ thống thành công!');
  } catch (err) {
    alert(err.message + ' (Tài khoản mặc định: 110124170@st.tvu.edu.vn / Mật khẩu: 12345)');
    passInput.value = '';
    passInput.focus();
  }
}

async function handleLogout() {
  try {
    await apiRequest('logout', 'POST', {});
  } catch (err) {
    // Vẫn đưa giao diện về màn hình đăng nhập nếu phiên đã hết hạn
  }

  document.querySelectorAll('.modal-overlay.open').forEach(modal => modal.classList.remove('open'));
  const loginForm = document.querySelector('#loginOverlay form');
  if (loginForm) loginForm.reset();

  appState = { departments: [], labs: [], equipment: [], borrows: [], maintenances: [] };
  setAuthUI(false);
  showToast('Đã đăng xuất khỏi hệ thống!');
}

// ==========================================
// 8. KHỞI TẠO HỆ THỐNG
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
  const dateDisplay = document.getElementById('currentDateDisplay');
  if (dateDisplay) {
    dateDisplay.textContent =
      'Hôm nay: ' + new Date().toLocaleDateString('vi-VN', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
  }

  const eqDeptSelect = document.getElementById('eqDept');
  if (eqDeptSelect) {
    eqDeptSelect.addEventListener('change', () => populateLabSelect(eqDeptSelect.value));
  }

  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', evt => {
      if (evt.target === overlay) {
        overlay.classList.remove('open');
      }
    });
  });

  document.addEventListener('keydown', evt => {
    if (evt.key === 'Escape') {
      document.querySelectorAll('.modal-overlay.open').forEach(modal => modal.classList.remove('open'));
    }
  });

  checkAuth();
});
