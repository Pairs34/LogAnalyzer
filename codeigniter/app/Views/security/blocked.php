<?php
if (!function_exists('buildBlockedUrl')) {
    function buildBlockedUrl($pageNum) {
        global $filters, $perPage;
        $params = array_filter($filters ?? []);
        $params['page'] = $pageNum;
        $params['per_page'] = $perPage ?? 20;
        return '?' . http_build_query($params);
    }
}
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Header -->
<header class="main-header">
    <div class="page-title">
        <i class="bi bi-shield-x me-2"></i>Blocked Traffic
        <small>Denied, dropped, and blocked connections</small>
    </div>
    <div class="header-actions">
        <a href="<?= base_url('security') ?>" class="btn btn-outline-light">
            <i class="bi bi-arrow-left me-1"></i> Back to Security
        </a>
    </div>
</header>

<div class="main-content">
    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="stat-card danger">
                <div class="stat-icon"><i class="bi bi-shield-x"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= number_format($total ?? 0) ?></div>
                    <div class="stat-label">Total Blocked</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <a href="?action=deny" class="text-decoration-none">
                <div class="stat-card warning">
                    <div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div>
                    <div class="stat-content">
                        <div class="stat-value">Deny</div>
                        <div class="stat-label">Filter by Action</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-lg-3 col-md-6">
            <a href="?action=drop" class="text-decoration-none">
                <div class="stat-card secondary">
                    <div class="stat-icon"><i class="bi bi-trash"></i></div>
                    <div class="stat-content">
                        <div class="stat-value">Drop</div>
                        <div class="stat-label">Filter by Action</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-lg-3 col-md-6">
            <a href="?action=blocked" class="text-decoration-none">
                <div class="stat-card info">
                    <div class="stat-icon"><i class="bi bi-slash-circle"></i></div>
                    <div class="stat-content">
                        <div class="stat-value">Blocked</div>
                        <div class="stat-label">Filter by Action</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title"><i class="bi bi-funnel me-2"></i>Filters</h5>
        </div>
        <div class="card-body">
            <form method="get" class="row g-3">
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small text-muted">Action</label>
                    <select name="action" class="form-select">
                        <option value="">All Actions</option>
                        <option value="deny" <?= ($filters['action'] ?? '') === 'deny' ? 'selected' : '' ?>>Deny</option>
                        <option value="drop" <?= ($filters['action'] ?? '') === 'drop' ? 'selected' : '' ?>>Drop</option>
                        <option value="block" <?= ($filters['action'] ?? '') === 'block' ? 'selected' : '' ?>>Block</option>
                        <option value="blocked" <?= ($filters['action'] ?? '') === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small text-muted">Source IP</label>
                    <input type="text" name="src_ip" class="form-control" placeholder="e.g., 192.168.1.1" 
                           value="<?= esc($filters['src_ip'] ?? '') ?>">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small text-muted">User</label>
                    <input type="text" name="user" class="form-control" placeholder="Username" 
                           value="<?= esc($filters['user'] ?? '') ?>">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small text-muted">Service</label>
                    <input type="text" name="service" class="form-control" placeholder="e.g., HTTPS, DNS" 
                           value="<?= esc($filters['service'] ?? '') ?>">
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small text-muted">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Message, hostname, app..." 
                           value="<?= esc($filters['search'] ?? '') ?>">
                </div>
                <div class="col-lg-1 col-md-2 d-flex align-items-end">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i>
                        </button>
                        <a href="<?= base_url('security/blocked') ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Blocked Logs Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title"><i class="bi bi-table me-2"></i>Blocked Connections</h5>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small">
                    <?php if ($total > 0): ?>
                    Showing <?= number_format(($page - 1) * $perPage + 1) ?>-<?= number_format(min($page * $perPage, $total)) ?> 
                    of <?= number_format($total) ?>
                    <?php endif; ?>
                </span>
                <select class="form-select form-select-sm bg-dark border-secondary text-white" 
                        style="width: auto;" onchange="changePerPage(this.value)">
                    <option value="20" <?= ($perPage ?? 20) == 20 ? 'selected' : '' ?>>20 / page</option>
                    <option value="50" <?= ($perPage ?? 20) == 50 ? 'selected' : '' ?>>50 / page</option>
                    <option value="100" <?= ($perPage ?? 20) == 100 ? 'selected' : '' ?>>100 / page</option>
                </select>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 140px;">Timestamp</th>
                            <th>Source IP</th>
                            <th>Destination</th>
                            <th>Service</th>
                            <th>Application</th>
                            <th>User</th>
                            <th style="width: 100px;">Action</th>
                            <th>Reason</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($blockedLogs)): ?>
                            <?php foreach ($blockedLogs as $index => $log): ?>
                                <tr onclick="showBlockedDetail(<?= $index ?>)" style="cursor: pointer;">
                                    <td>
                                        <span class="text-muted"><?= date('m-d H:i:s', strtotime($log['timestamp'])) ?></span>
                                    </td>
                                    <td>
                                        <code class="mono"><?= esc($log['src_ip']) ?></code>
                                        <span class="text-muted small">:<?= $log['src_port'] ?? '' ?></span>
                                    </td>
                                    <td>
                                        <code class="mono"><?= esc($log['dst_ip']) ?></code>
                                        <span class="text-muted">:<?= $log['dst_port'] ?></span>
                                    </td>
                                    <td>
                                        <?php if (!empty($log['service'])): ?>
                                            <span class="text-muted small"><?= esc($log['service']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($log['app_name'])): ?>
                                            <span class="badge bg-secondary"><?= esc($log['app_name']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($log['user'])): ?>
                                            <a href="<?= base_url('reports/user/' . urlencode($log['user'])) ?>" 
                                               class="text-decoration-none" onclick="event.stopPropagation()">
                                                <i class="bi bi-person-fill me-1 text-muted"></i><?= esc($log['user']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-action-deny">
                                            <i class="bi bi-slash-circle me-1"></i><?= esc(ucfirst($log['action'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($log['msg'])): ?>
                                            <small class="text-muted" title="<?= esc($log['msg']) ?>">
                                                <?= esc(strlen($log['msg']) > 40 ? substr($log['msg'], 0, 40) . '...' : $log['msg']) ?>
                                            </small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-light" onclick="event.stopPropagation(); showBlockedDetail(<?= $index ?>)">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="bi bi-check-circle"></i>
                                        <h4>No blocked traffic</h4>
                                        <p>No denied, dropped, or blocked connections found</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if (($totalPages ?? 0) > 1): ?>
        <div class="card-footer bg-dark border-top border-secondary">
            <div class="d-flex justify-content-between align-items-center">
                <div class="text-muted">
                    Page <?= $page ?> of <?= number_format($totalPages) ?>
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link bg-dark border-secondary text-white" href="<?= buildBlockedUrl(1) ?>">
                                <i class="bi bi-chevron-double-left"></i>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link bg-dark border-secondary text-white" href="<?= buildBlockedUrl($page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        for ($i = $startPage; $i <= $endPage; $i++):
                        ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link <?= $i === $page ? 'bg-primary border-primary' : 'bg-dark border-secondary text-white' ?>" 
                               href="<?= buildBlockedUrl($i) ?>">
                                <?= $i ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link bg-dark border-secondary text-white" href="<?= buildBlockedUrl($page + 1) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link bg-dark border-secondary text-white" href="<?= buildBlockedUrl($totalPages) ?>">
                                <i class="bi bi-chevron-double-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Blocked Detail Modal -->
<div class="modal fade" id="blockedDetailModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content bg-dark text-white">
            <div class="modal-header border-secondary">
                <h5 class="modal-title">
                    <i class="bi bi-shield-x me-2"></i>
                    Blocked Connection Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="stat-card danger p-3" style="transform: none;">
                            <div class="small text-muted text-uppercase">Action</div>
                            <div id="blockedAction" class="fw-bold mt-1"></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card info p-3" style="transform: none;">
                            <div class="small text-muted text-uppercase">Service</div>
                            <div id="blockedService" class="fw-bold mt-1"></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card warning p-3" style="transform: none;">
                            <div class="small text-muted text-uppercase">Application</div>
                            <div id="blockedApp" class="fw-bold mt-1"></div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3"><i class="bi bi-diagram-3 me-2"></i>Connection Info</h6>
                        <div id="blockedConnection"></div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3"><i class="bi bi-info-circle me-2"></i>Details</h6>
                        <div id="blockedInfo"></div>
                    </div>
                </div>

                <div class="mt-4">
                    <h6 class="text-muted mb-3"><i class="bi bi-card-text me-2"></i>Message</h6>
                    <div class="p-3 bg-black rounded" id="blockedMessage" style="font-family: monospace; font-size: 0.85rem;">-</div>
                </div>

                <div class="mt-4">
                    <h6 class="text-muted mb-3"><i class="bi bi-code-square me-2"></i>Raw Log</h6>
                    <div class="p-3 bg-black rounded" id="blockedRawLog" 
                         style="font-family: monospace; font-size: 0.75rem; max-height: 200px; overflow-y: auto; word-break: break-all;">-</div>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-outline-light" id="btnPrevBlocked" onclick="navigateBlocked(-1)">
                    <i class="bi bi-chevron-left"></i> Previous
                </button>
                <button type="button" class="btn btn-outline-light" id="btnNextBlocked" onclick="navigateBlocked(1)">
                    Next <i class="bi bi-chevron-right"></i>
                </button>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
const blockedData = <?= json_encode($blockedLogs ?? []) ?>;
let currentBlockedIndex = 0;

function changePerPage(value) {
    const url = new URL(window.location);
    url.searchParams.set('per_page', value);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

function showBlockedDetail(index) {
    currentBlockedIndex = index;
    const log = blockedData[index];
    if (!log) return;

    // Quick info
    document.getElementById('blockedAction').innerHTML = `<span class="badge badge-action-deny">${(log.action || '-').toUpperCase()}</span>`;
    document.getElementById('blockedService').textContent = log.service || '-';
    document.getElementById('blockedApp').textContent = log.app_name || '-';

    // Connection info
    document.getElementById('blockedConnection').innerHTML = `
        <div class="log-detail-row">
            <div class="log-detail-label">Source IP</div>
            <div class="log-detail-value">${log.src_ip || '-'}:${log.src_port || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Destination IP</div>
            <div class="log-detail-value">${log.dst_ip || '-'}:${log.dst_port || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Hostname</div>
            <div class="log-detail-value">${log.hostname || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Category</div>
            <div class="log-detail-value">${log.category || '-'}</div>
        </div>
    `;

    // Details
    document.getElementById('blockedInfo').innerHTML = `
        <div class="log-detail-row">
            <div class="log-detail-label">Timestamp</div>
            <div class="log-detail-value">${log.timestamp}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">User</div>
            <div class="log-detail-value">${log.user || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Policy ID</div>
            <div class="log-detail-value">${log.policy_id || '-'}</div>
        </div>
    `;

    // Message
    document.getElementById('blockedMessage').textContent = log.msg || 'No message available';
    
    // Raw Log
    document.getElementById('blockedRawLog').textContent = log.raw_log || 'Raw log not available';

    // Navigation
    document.getElementById('btnPrevBlocked').disabled = index <= 0;
    document.getElementById('btnNextBlocked').disabled = index >= blockedData.length - 1;

    // Show modal
    new bootstrap.Modal(document.getElementById('blockedDetailModal')).show();
}

function navigateBlocked(direction) {
    const newIndex = currentBlockedIndex + direction;
    if (newIndex >= 0 && newIndex < blockedData.length) {
        showBlockedDetail(newIndex);
    }
}
</script>
<?= $this->endSection() ?>