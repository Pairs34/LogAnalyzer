<?php
// Helper functions
if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $decimals = 1) {
        if (!$bytes || $bytes == 0) return '0 B';
        $k = 1024;
        $sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = floor(log($bytes) / log($k));
        return round($bytes / pow($k, $i), $decimals) . ' ' . $sizes[$i];
    }
}

if (!function_exists('buildPaginationUrl')) {
    function buildPaginationUrl($page, $filters, $perPage = null) {
        global $pagination, $searchQuery;
        $params = array_merge($filters, ['page' => $page]);
        if (!empty($searchQuery)) {
            $params['q'] = $searchQuery;
        }
        if ($perPage || !empty($pagination['per_page'])) {
            $params['per_page'] = $perPage ?? $pagination['per_page'];
        }
        return base_url('logs') . '?' . http_build_query($params);
    }
}
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Header -->
<header class="main-header">
    <div class="page-title">
        Log Explorer
        <small>Browse, filter and analyze raw log entries</small>
    </div>
    <div class="header-actions">
        <?php if (!empty($pagination)): ?>
        <div class="live-indicator">
            <span class="dot"></span>
            <?= number_format($pagination['total_count']) ?> total logs
        </div>
        <?php endif; ?>
    </div>
</header>

<div class="main-content">
    <!-- Full-text Search -->
    <div class="card mb-4">
        <div class="card-body py-3">
            <form action="<?= base_url('logs') ?>" method="get" class="d-flex gap-3 align-items-center">
                <div class="flex-grow-1">
                    <div class="input-group input-group-lg">
                        <span class="input-group-text bg-dark border-secondary">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text" name="q" class="form-control bg-dark border-secondary" 
                               placeholder="Search logs... (hostname, user, app, category, message, raw log)" 
                               value="<?= esc($searchQuery ?? '') ?>">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-search me-1"></i> Search
                        </button>
                    </div>
                </div>
                <?php if (!empty($searchQuery)): ?>
                <a href="<?= base_url('logs') ?>" class="btn btn-outline-light">
                    <i class="bi bi-x-lg"></i> Clear
                </a>
                <?php endif; ?>
            </form>
            <?php if (!empty($searchQuery)): ?>
            <div class="mt-2">
                <span class="badge bg-primary">
                    <i class="bi bi-search me-1"></i>
                    Search: "<?= esc($searchQuery) ?>" 
                    (<?= number_format($pagination['total_count'] ?? 0) ?> results)
                </span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title"><i class="bi bi-funnel"></i> Advanced Filters</h5>
            <button class="btn btn-outline-light btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#filterPanel">
                <i class="bi bi-chevron-down"></i>
            </button>
        </div>
        <div class="collapse <?= empty($filters) ? '' : 'show' ?>" id="filterPanel">
            <div class="card-body">
                <form action="<?= base_url('logs') ?>" method="get" id="filterForm">
                    <div class="row g-3">
                        <!-- Log Type -->
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label small text-muted">Log Type</label>
                            <select name="log_type" class="form-select" id="logTypeSelect" onchange="updateSubtypeOptions()">
                                <option value="">All Types</option>
                                <option value="traffic" <?= ($filters['log_type'] ?? '') === 'traffic' ? 'selected' : '' ?>>🔀 Traffic</option>
                                <option value="utm" <?= ($filters['log_type'] ?? '') === 'utm' ? 'selected' : '' ?>>🛡️ UTM</option>
                                <option value="event" <?= ($filters['log_type'] ?? '') === 'event' ? 'selected' : '' ?>>📋 Event</option>
                            </select>
                        </div>
                        <!-- Subtype -->
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label small text-muted">Subtype</label>
                            <select name="subtype" class="form-select" id="subtypeSelect">
                                <option value="">All Subtypes</option>
                                <!-- Traffic subtypes -->
                                <optgroup label="Traffic" class="subtype-traffic" <?= ($filters['log_type'] ?? '') !== 'traffic' && !empty($filters['log_type']) ? 'hidden' : '' ?>>
                                    <option value="forward" <?= ($filters['subtype'] ?? '') === 'forward' ? 'selected' : '' ?>>Forward</option>
                                    <option value="local" <?= ($filters['subtype'] ?? '') === 'local' ? 'selected' : '' ?>>Local</option>
                                    <option value="multicast" <?= ($filters['subtype'] ?? '') === 'multicast' ? 'selected' : '' ?>>Multicast</option>
                                    <option value="sniffer" <?= ($filters['subtype'] ?? '') === 'sniffer' ? 'selected' : '' ?>>Sniffer</option>
                                    <option value="ztna" <?= ($filters['subtype'] ?? '') === 'ztna' ? 'selected' : '' ?>>ZTNA</option>
                                </optgroup>
                                <!-- UTM subtypes -->
                                <optgroup label="UTM" class="subtype-utm" <?= ($filters['log_type'] ?? '') !== 'utm' && !empty($filters['log_type']) ? 'hidden' : '' ?>>
                                    <option value="app-ctrl" <?= ($filters['subtype'] ?? '') === 'app-ctrl' ? 'selected' : '' ?>>Application Control</option>
                                    <option value="webfilter" <?= ($filters['subtype'] ?? '') === 'webfilter' ? 'selected' : '' ?>>Web Filter</option>
                                    <option value="virus" <?= ($filters['subtype'] ?? '') === 'virus' ? 'selected' : '' ?>>Antivirus</option>
                                    <option value="ips" <?= ($filters['subtype'] ?? '') === 'ips' ? 'selected' : '' ?>>IPS</option>
                                    <option value="ssl" <?= ($filters['subtype'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL Inspection</option>
                                    <option value="dns" <?= ($filters['subtype'] ?? '') === 'dns' ? 'selected' : '' ?>>DNS</option>
                                    <option value="emailfilter" <?= ($filters['subtype'] ?? '') === 'emailfilter' ? 'selected' : '' ?>>Email Filter</option>
                                    <option value="dlp" <?= ($filters['subtype'] ?? '') === 'dlp' ? 'selected' : '' ?>>DLP</option>
                                    <option value="anomaly" <?= ($filters['subtype'] ?? '') === 'anomaly' ? 'selected' : '' ?>>Anomaly</option>
                                </optgroup>
                                <!-- Event subtypes -->
                                <optgroup label="Event" class="subtype-event" <?= ($filters['log_type'] ?? '') !== 'event' && !empty($filters['log_type']) ? 'hidden' : '' ?>>
                                    <option value="system" <?= ($filters['subtype'] ?? '') === 'system' ? 'selected' : '' ?>>System</option>
                                    <option value="vpn" <?= ($filters['subtype'] ?? '') === 'vpn' ? 'selected' : '' ?>>VPN</option>
                                    <option value="user" <?= ($filters['subtype'] ?? '') === 'user' ? 'selected' : '' ?>>User</option>
                                    <option value="router" <?= ($filters['subtype'] ?? '') === 'router' ? 'selected' : '' ?>>Router</option>
                                    <option value="wireless" <?= ($filters['subtype'] ?? '') === 'wireless' ? 'selected' : '' ?>>Wireless</option>
                                    <option value="ha" <?= ($filters['subtype'] ?? '') === 'ha' ? 'selected' : '' ?>>HA</option>
                                    <option value="sdwan" <?= ($filters['subtype'] ?? '') === 'sdwan' ? 'selected' : '' ?>>SD-WAN</option>
                                    <option value="switch-controller" <?= ($filters['subtype'] ?? '') === 'switch-controller' ? 'selected' : '' ?>>Switch Controller</option>
                                </optgroup>
                            </select>
                        </div>
                        <!-- Action -->
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label small text-muted">Action</label>
                            <select name="action" class="form-select">
                                <option value="">All Actions</option>
                                <optgroup label="Allowed">
                                    <option value="accept" <?= ($filters['action'] ?? '') === 'accept' ? 'selected' : '' ?>>✅ Accept</option>
                                    <option value="pass" <?= ($filters['action'] ?? '') === 'pass' ? 'selected' : '' ?>>✅ Pass</option>
                                    <option value="passthrough" <?= ($filters['action'] ?? '') === 'passthrough' ? 'selected' : '' ?>>✅ Passthrough</option>
                                </optgroup>
                                <optgroup label="Blocked">
                                    <option value="deny" <?= ($filters['action'] ?? '') === 'deny' ? 'selected' : '' ?>>❌ Deny</option>
                                    <option value="drop" <?= ($filters['action'] ?? '') === 'drop' ? 'selected' : '' ?>>❌ Drop</option>
                                    <option value="blocked" <?= ($filters['action'] ?? '') === 'blocked' ? 'selected' : '' ?>>❌ Blocked</option>
                                </optgroup>
                                <optgroup label="Session End">
                                    <option value="close" <?= ($filters['action'] ?? '') === 'close' ? 'selected' : '' ?>>🔒 Close</option>
                                    <option value="timeout" <?= ($filters['action'] ?? '') === 'timeout' ? 'selected' : '' ?>>⏱️ Timeout</option>
                                    <option value="client-rst" <?= ($filters['action'] ?? '') === 'client-rst' ? 'selected' : '' ?>>🔄 Client RST</option>
                                    <option value="server-rst" <?= ($filters['action'] ?? '') === 'server-rst' ? 'selected' : '' ?>>🔄 Server RST</option>
                                </optgroup>
                                <optgroup label="Other">
                                    <option value="ip-conn" <?= ($filters['action'] ?? '') === 'ip-conn' ? 'selected' : '' ?>>🔗 IP-Conn</option>
                                    <option value="dns" <?= ($filters['action'] ?? '') === 'dns' ? 'selected' : '' ?>>🌐 DNS</option>
                                </optgroup>
                            </select>
                        </div>
                        <!-- Source IP -->
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label small text-muted">Source IP</label>
                            <input type="text" name="src_ip" class="form-control" 
                                   placeholder="e.g., 192.168.1.1" value="<?= esc($filters['src_ip'] ?? '') ?>">
                        </div>
                        <!-- User -->
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label small text-muted">User</label>
                            <input type="text" name="user" class="form-control" 
                                   placeholder="Username" value="<?= esc($filters['user'] ?? '') ?>">
                        </div>
                        <!-- Service -->
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label small text-muted">Service</label>
                            <input type="text" name="service" class="form-control" 
                                   placeholder="e.g., HTTPS, DNS, SSL" value="<?= esc($filters['service'] ?? '') ?>">
                        </div>
                        <!-- Date Range -->
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label small text-muted">Start Date</label>
                            <input type="datetime-local" name="start_date" class="form-control" 
                                   value="<?= esc($filters['start_date'] ?? '') ?>">
                        </div>
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label small text-muted">End Date</label>
                            <input type="datetime-local" name="end_date" class="form-control" 
                                   value="<?= esc($filters['end_date'] ?? '') ?>">
                        </div>
                    </div>
                    <!-- Active Filters Display -->
                    <?php if (!empty($filters)): ?>
                    <div class="mt-3">
                        <span class="text-muted small me-2">Active filters:</span>
                        <?php foreach ($filters as $key => $value): ?>
                            <span class="badge bg-primary me-1">
                                <?= esc($key) ?>: <?= esc($value) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search me-1"></i> Apply Filters
                        </button>
                        <a href="<?= base_url('logs') ?>" class="btn btn-outline-light">
                            <i class="bi bi-x-circle me-1"></i> Clear All
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title"><i class="bi bi-terminal"></i> Log Entries</h5>
            <div class="d-flex align-items-center gap-3">
                <?php if (!empty($pagination)): ?>
                <span class="text-muted small">
                    Showing <?= number_format($pagination['offset'] + 1) ?>-<?= number_format(min($pagination['offset'] + $pagination['per_page'], $pagination['total_count'])) ?> 
                    of <?= number_format($pagination['total_count']) ?>
                </span>
                <!-- Per Page Selector -->
                <select class="form-select form-select-sm bg-dark border-secondary text-white" 
                        style="width: auto;" onchange="changePerPage(this.value)">
                    <option value="20" <?= ($pagination['per_page'] ?? 20) == 20 ? 'selected' : '' ?>>20 / page</option>
                    <option value="50" <?= ($pagination['per_page'] ?? 20) == 50 ? 'selected' : '' ?>>50 / page</option>
                    <option value="100" <?= ($pagination['per_page'] ?? 20) == 100 ? 'selected' : '' ?>>100 / page</option>
                </select>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-clickable mb-0" id="logsTable">
                    <thead>
                        <tr>
                            <th style="width: 140px;">Timestamp</th>
                            <th style="width: 80px;">Type</th>
                            <th>Source</th>
                            <th>Destination</th>
                            <th>Service</th>
                            <th>Application</th>
                            <th>User</th>
                            <th class="text-end">Transfer</th>
                            <th style="width: 100px;">Action</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($logs)): ?>
                            <?php foreach ($logs as $index => $log): ?>
                                <tr onclick="showLogDetail(<?= $index ?>)" data-log-index="<?= $index ?>">
                                    <td>
                                        <span class="text-muted"><?= date('m-d H:i:s', strtotime($log['timestamp'])) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-type-<?= esc($log['log_type']) ?>">
                                            <?= esc(strtoupper($log['log_type'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <code class="mono"><?= esc($log['src_ip']) ?></code>
                                        <span class="text-muted">:<?= $log['src_port'] ?></span>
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
                                    <td class="text-end">
                                        <span class="text-success">
                                            <i class="bi bi-download"></i> <?= formatBytes($log['rcvd_byte']) ?>
                                        </span>
                                        <span class="text-info ms-2">
                                            <i class="bi bi-upload"></i> <?= formatBytes($log['sent_byte']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                            $actionLower = strtolower($log['action'] ?? '');
                                            $actionClass = match(true) {
                                                in_array($actionLower, ['accept', 'pass', 'allow', 'passthrough']) => 'badge-action-accept',
                                                in_array($actionLower, ['deny', 'drop', 'block', 'blocked']) => 'badge-action-deny',
                                                in_array($actionLower, ['close', 'server-rst', 'client-rst', 'timeout']) => 'badge-action-close',
                                                in_array($actionLower, ['login', 'fsso-logon', 'auth-logon', 'authentication']) => 'badge-action-login',
                                                in_array($actionLower, ['logout', 'fsso-logoff', 'auth-logout', 'deauth']) => 'badge-action-logout',
                                                in_array($actionLower, ['dns', 'dns-server-failure', 'dns-no-domain']) => 'badge-action-dns',
                                                str_starts_with($actionLower, 'dhcp') => 'badge-action-dhcp',
                                                str_starts_with($actionLower, 'wpa') || in_array($actionLower, ['assoc-req', 'assoc-resp', 'reassoc-req', 'reassoc-resp', 'disassoc']) => 'badge-action-wireless',
                                                in_array($actionLower, ['info', 'ip-conn', 'perf-stats']) => 'badge-action-info',
                                                default => 'bg-secondary'
                                            };
                                        ?>
                                        <span class="badge <?= $actionClass ?>">
                                            <?= esc(ucfirst($log['action'] ?? '-')) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-light" onclick="event.stopPropagation(); showLogDetail(<?= $index ?>)">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="bi bi-inbox"></i>
                                        <h4>No logs found</h4>
                                        <p>Try adjusting your filters or wait for new logs to arrive</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if (!empty($pagination) && $pagination['total_pages'] > 1): ?>
        <div class="card-footer">
            <nav>
                <ul class="pagination justify-content-center mb-0">
                    <!-- First Page -->
                    <li class="page-item <?= $pagination['current_page'] <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= buildPaginationUrl(1, $filters) ?>">
                            <i class="bi bi-chevron-double-left"></i>
                        </a>
                    </li>
                    
                    <!-- Previous -->
                    <li class="page-item <?= !$pagination['has_prev'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= buildPaginationUrl($pagination['current_page'] - 1, $filters) ?>">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                    
                    <!-- Page Numbers -->
                    <?php
                    $start = max(1, $pagination['current_page'] - 2);
                    $end = min($pagination['total_pages'], $pagination['current_page'] + 2);
                    
                    if ($start > 1): ?>
                        <li class="page-item disabled"><span class="page-link">...</span></li>
                    <?php endif;
                    
                    for ($i = $start; $i <= $end; $i++): ?>
                        <li class="page-item <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
                            <a class="page-link" href="<?= buildPaginationUrl($i, $filters) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor;
                    
                    if ($end < $pagination['total_pages']): ?>
                        <li class="page-item disabled"><span class="page-link">...</span></li>
                    <?php endif; ?>
                    
                    <!-- Next -->
                    <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= buildPaginationUrl($pagination['current_page'] + 1, $filters) ?>">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                    
                    <!-- Last Page -->
                    <li class="page-item <?= $pagination['current_page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= buildPaginationUrl($pagination['total_pages'], $filters) ?>">
                            <i class="bi bi-chevron-double-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Log Detail Modal -->
<div class="modal fade" id="logDetailModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-file-text me-2"></i>
                    Log Details
                    <span id="modalLogType" class="badge ms-2"></span>
                    <span id="modalSubType" class="badge bg-secondary ms-1"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Log Type Info Banner -->
                <div id="logTypeInfo" class="alert alert-info d-flex align-items-center mb-4" style="background: linear-gradient(135deg, rgba(13, 110, 253, 0.1), rgba(13, 110, 253, 0.05)); border: 1px solid rgba(13, 110, 253, 0.2);">
                    <i class="bi bi-info-circle-fill me-3 fs-4"></i>
                    <div>
                        <strong id="logTypeTitle">Log Type</strong>
                        <div id="logTypeDesc" class="small text-muted"></div>
                    </div>
                </div>

                <!-- Quick Info Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-2">
                        <div class="stat-card primary p-3" style="transform: none;">
                            <div class="small text-muted text-uppercase">Timestamp</div>
                            <div id="detailTimestamp" class="fw-bold mt-1" style="font-size: 0.85rem;"></div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card success p-3" style="transform: none;">
                            <div class="small text-muted text-uppercase">Action</div>
                            <div id="detailAction" class="fw-bold mt-1"></div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card warning p-3" style="transform: none;">
                            <div class="small text-muted text-uppercase">Duration</div>
                            <div id="detailDuration" class="fw-bold mt-1"></div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card info p-3" style="transform: none;">
                            <div class="small text-muted text-uppercase">Downloaded</div>
                            <div id="detailDownload" class="fw-bold mt-1"></div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card p-3" style="transform: none; background: linear-gradient(135deg, rgba(111, 66, 193, 0.1), rgba(111, 66, 193, 0.05));">
                            <div class="small text-muted text-uppercase">Uploaded</div>
                            <div id="detailUpload" class="fw-bold mt-1"></div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card p-3" style="transform: none; background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(220, 53, 69, 0.05));">
                            <div class="small text-muted text-uppercase">Severity</div>
                            <div id="detailSeverity" class="fw-bold mt-1"></div>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabOverview">
                            <i class="bi bi-grid me-1"></i> Overview
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabNetwork">
                            <i class="bi bi-diagram-3 me-1"></i> Network
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabSecurity">
                            <i class="bi bi-shield me-1"></i> Security
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabAllFields">
                            <i class="bi bi-list-ul me-1"></i> All Fields
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabRaw">
                            <i class="bi bi-code me-1"></i> Raw Log
                        </button>
                    </li>
                </ul>

                <div class="tab-content mt-3">
                    <!-- Overview Tab -->
                    <div class="tab-pane fade show active" id="tabOverview">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-muted mb-3"><i class="bi bi-person me-2"></i>Identity</h6>
                                <div id="detailIdentity"></div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted mb-3"><i class="bi bi-hdd-network me-2"></i>Session</h6>
                                <div id="detailSession"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Network Tab -->
                    <div class="tab-pane fade" id="tabNetwork">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-muted mb-3"><i class="bi bi-arrow-up-right me-2"></i>Source</h6>
                                <div id="detailSource"></div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted mb-3"><i class="bi bi-arrow-down-left me-2"></i>Destination</h6>
                                <div id="detailDestination"></div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <h6 class="text-muted mb-3"><i class="bi bi-bar-chart me-2"></i>Traffic Metrics</h6>
                            <div id="detailMetrics"></div>
                        </div>
                    </div>

                    <!-- Security Tab -->
                    <div class="tab-pane fade" id="tabSecurity">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-muted mb-3"><i class="bi bi-shield-check me-2"></i>Policy</h6>
                                <div id="detailPolicy"></div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted mb-3"><i class="bi bi-exclamation-triangle me-2"></i>Threat Info</h6>
                                <div id="detailThreat"></div>
                            </div>
                        </div>
                    </div>

                    <!-- All Fields Tab -->
                    <div class="tab-pane fade" id="tabAllFields">
                        <div id="detailAllFields" class="all-fields-grid"></div>
                    </div>

                    <!-- Raw Log Tab -->
                    <div class="tab-pane fade" id="tabRaw">
                        <div class="raw-log-container" id="detailRawLog">
                            Loading...
                        </div>
                        <div class="mt-3">
                            <button class="btn btn-outline-light btn-sm" onclick="copyRawLog()">
                                <i class="bi bi-clipboard me-1"></i> Copy to Clipboard
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-light" id="btnPrevLog" onclick="navigateLog(-1)">
                    <i class="bi bi-chevron-left"></i> Previous
                </button>
                <button type="button" class="btn btn-outline-light" id="btnNextLog" onclick="navigateLog(1)">
                    Next <i class="bi bi-chevron-right"></i>
                </button>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Store logs data for modal
const logsData = <?= json_encode($logs ?? []) ?>;
let currentLogIndex = 0;

// FortiGate Log Type Definitions
const LOG_TYPE_INFO = {
    traffic: {
        forward: { title: 'Traffic Forward', desc: 'Traffic passing through the FortiGate between interfaces', icon: 'arrow-left-right' },
        local: { title: 'Traffic Local', desc: 'Traffic destined to or originating from the FortiGate itself', icon: 'hdd' },
        multicast: { title: 'Multicast Traffic', desc: 'Multicast traffic forwarding', icon: 'broadcast' },
        sniffer: { title: 'Sniffer Traffic', desc: 'Traffic captured by sniffer interface', icon: 'eye' },
        ztna: { title: 'ZTNA Traffic', desc: 'Zero Trust Network Access traffic', icon: 'shield-lock' }
    },
    utm: {
        'app-ctrl': { title: 'Application Control', desc: 'Application identification and control events', icon: 'app-indicator' },
        webfilter: { title: 'Web Filter', desc: 'Web filtering and URL categorization events', icon: 'globe' },
        virus: { title: 'Antivirus', desc: 'Virus and malware detection events', icon: 'bug' },
        ips: { title: 'Intrusion Prevention', desc: 'IPS signature matches and attack detection', icon: 'shield-exclamation' },
        ssl: { title: 'SSL Inspection', desc: 'SSL/TLS deep inspection events', icon: 'lock' },
        dns: { title: 'DNS Filter', desc: 'DNS filtering and security events', icon: 'server' },
        emailfilter: { title: 'Email Filter', desc: 'Email filtering and spam detection', icon: 'envelope' },
        dlp: { title: 'Data Loss Prevention', desc: 'Sensitive data detection and blocking', icon: 'file-earmark-lock' },
        anomaly: { title: 'DoS Anomaly', desc: 'Denial of Service attack detection', icon: 'exclamation-triangle' },
        voip: { title: 'VoIP', desc: 'Voice over IP protocol inspection', icon: 'telephone' },
        waf: { title: 'Web Application Firewall', desc: 'Web application attack prevention', icon: 'shield' }
    },
    event: {
        system: { title: 'System Event', desc: 'FortiGate system events and configuration changes', icon: 'gear' },
        vpn: { title: 'VPN Event', desc: 'VPN tunnel and connection events', icon: 'shield-lock' },
        user: { title: 'User Event', desc: 'User authentication and login events', icon: 'person' },
        router: { title: 'Router Event', desc: 'Routing protocol and table events', icon: 'diagram-3' },
        wireless: { title: 'Wireless Event', desc: 'WiFi controller and AP events', icon: 'wifi' },
        ha: { title: 'HA Event', desc: 'High Availability cluster events', icon: 'hdd-stack' },
        'security-rating': { title: 'Security Rating', desc: 'Security posture assessment events', icon: 'graph-up' },
        sdwan: { title: 'SD-WAN Event', desc: 'SD-WAN health check and failover events', icon: 'cloud' },
        'switch-controller': { title: 'Switch Controller', desc: 'FortiSwitch management events', icon: 'ethernet' },
        connector: { title: 'Connector Event', desc: 'External connector and integration events', icon: 'plug' }
    }
};

// Action descriptions
const ACTION_INFO = {
    accept: 'Traffic allowed by firewall policy',
    deny: 'Traffic blocked by firewall policy',
    drop: 'Traffic silently dropped',
    close: 'Session closed normally',
    timeout: 'Session timed out due to inactivity',
    'client-rst': 'Client initiated connection reset',
    'server-rst': 'Server initiated connection reset',
    'ip-conn': 'IP connection established',
    dns: 'DNS query processed',
    blocked: 'Content blocked by security profile',
    detected: 'Threat detected but not blocked',
    quarantine: 'File quarantined for analysis',
    pass: 'Traffic passed security inspection',
    passthrough: 'Traffic passed without inspection'
};

// Severity colors and descriptions
const SEVERITY_INFO = {
    critical: { color: '#dc3545', desc: 'Immediate action required' },
    high: { color: '#fd7e14', desc: 'High priority issue' },
    medium: { color: '#ffc107', desc: 'Medium priority issue' },
    low: { color: '#20c997', desc: 'Low priority, informational' },
    info: { color: '#6c757d', desc: 'Informational message' }
};

function showLogDetail(index) {
    currentLogIndex = index;
    const log = logsData[index];
    if (!log) return;

    const logType = (log.log_type || 'traffic').toLowerCase();
    const subType = (log.subtype || '').toLowerCase();
    
    // Update modal header badges
    const typeClass = logType === 'utm' ? 'badge-type-utm' : 
                      logType === 'event' ? 'badge-type-event' : 'badge-type-traffic';
    document.getElementById('modalLogType').className = 'badge ms-2 ' + typeClass;
    document.getElementById('modalLogType').textContent = logType.toUpperCase();
    document.getElementById('modalSubType').textContent = subType || '-';

    // Log Type Info Banner
    const typeInfo = LOG_TYPE_INFO[logType]?.[subType] || { 
        title: `${logType} / ${subType}`, 
        desc: 'FortiGate log entry',
        icon: 'file-text'
    };
    document.getElementById('logTypeTitle').innerHTML = `<i class="bi bi-${typeInfo.icon} me-2"></i>${typeInfo.title}`;
    document.getElementById('logTypeDesc').textContent = typeInfo.desc;

    // Quick Info Cards
    document.getElementById('detailTimestamp').textContent = log.timestamp;
    
    const action = (log.action || '-').toLowerCase();
    const actionClass = getActionClass(action);
    const actionDesc = ACTION_INFO[action] || '';
    document.getElementById('detailAction').innerHTML = `
        <span class="badge ${actionClass}" title="${actionDesc}">${action.toUpperCase()}</span>
    `;
    
    document.getElementById('detailDuration').textContent = log.duration ? formatDuration(log.duration) : '-';
    document.getElementById('detailDownload').textContent = formatBytes(log.rcvd_byte || 0);
    document.getElementById('detailUpload').textContent = formatBytes(log.sent_byte || 0);
    
    const severity = (log.severity || log.level || 'info').toLowerCase();
    const sevInfo = SEVERITY_INFO[severity] || SEVERITY_INFO.info;
    document.getElementById('detailSeverity').innerHTML = `
        <span class="badge" style="background: ${sevInfo.color}" title="${sevInfo.desc}">${severity.toUpperCase()}</span>
    `;

    // Identity Info
    document.getElementById('detailIdentity').innerHTML = `
        <div class="log-detail-row">
            <div class="log-detail-label">User</div>
            <div class="log-detail-value">${log.user || '<span class="text-muted">-</span>'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">User Group</div>
            <div class="log-detail-value">${log.user_group || '<span class="text-muted">-</span>'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Source Name</div>
            <div class="log-detail-value">${log.src_name || '<span class="text-muted">-</span>'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Device Type</div>
            <div class="log-detail-value">${log.dev_type || '<span class="text-muted">-</span>'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">OS</div>
            <div class="log-detail-value">${log.os_name || '<span class="text-muted">-</span>'}</div>
        </div>
    `;

    // Session Info
    document.getElementById('detailSession').innerHTML = `
        <div class="log-detail-row">
            <div class="log-detail-label">Session ID</div>
            <div class="log-detail-value"><code>${log.session_id || '-'}</code></div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Device</div>
            <div class="log-detail-value">${log.device_name || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Virtual Domain</div>
            <div class="log-detail-value">${log.vd || 'root'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Application</div>
            <div class="log-detail-value">${log.app_name || '<span class="text-muted">-</span>'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">App Category</div>
            <div class="log-detail-value">${log.app_cat || log.category || '<span class="text-muted">-</span>'}</div>
        </div>
    `;

    // Source Info
    document.getElementById('detailSource').innerHTML = `
        <div class="log-detail-row">
            <div class="log-detail-label">IP Address</div>
            <div class="log-detail-value"><code>${log.src_ip || '-'}</code></div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Port</div>
            <div class="log-detail-value">${log.src_port || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Interface</div>
            <div class="log-detail-value">${log.src_intf || '<span class="text-muted">-</span>'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Country</div>
            <div class="log-detail-value">${log.src_country || '<span class="text-muted">-</span>'}</div>
        </div>
    `;

    // Destination Info
    document.getElementById('detailDestination').innerHTML = `
        <div class="log-detail-row">
            <div class="log-detail-label">IP Address</div>
            <div class="log-detail-value"><code>${log.dst_ip || '-'}</code></div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Port</div>
            <div class="log-detail-value">${log.dst_port || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Interface</div>
            <div class="log-detail-value">${log.dst_intf || '<span class="text-muted">-</span>'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Country</div>
            <div class="log-detail-value">${log.dst_country || '<span class="text-muted">-</span>'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Hostname</div>
            <div class="log-detail-value">${log.hostname || log.sni || '<span class="text-muted">-</span>'}</div>
        </div>
    `;

    // Traffic Metrics
    document.getElementById('detailMetrics').innerHTML = `
        <div class="row">
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-label">Sent Bytes</div>
                    <div class="metric-value">${formatBytes(log.sent_byte || 0)}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-label">Received Bytes</div>
                    <div class="metric-value">${formatBytes(log.rcvd_byte || 0)}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-label">Sent Packets</div>
                    <div class="metric-value">${(log.sent_pkt || 0).toLocaleString()}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-label">Received Packets</div>
                    <div class="metric-value">${(log.rcvd_pkt || 0).toLocaleString()}</div>
                </div>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-md-4">
                <div class="metric-card">
                    <div class="metric-label">Protocol</div>
                    <div class="metric-value">${getProtocolName(log.proto)}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="metric-card">
                    <div class="metric-label">Service</div>
                    <div class="metric-value">${log.service || '-'}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="metric-card">
                    <div class="metric-label">Duration</div>
                    <div class="metric-value">${formatDuration(log.duration)}</div>
                </div>
            </div>
        </div>
    `;

    // Policy Info
    document.getElementById('detailPolicy').innerHTML = `
        <div class="log-detail-row">
            <div class="log-detail-label">Policy ID</div>
            <div class="log-detail-value"><code>${log.policy_id || '-'}</code></div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Policy Name</div>
            <div class="log-detail-value">${log.policy_name || '<span class="text-muted">-</span>'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Action</div>
            <div class="log-detail-value">
                <span class="badge ${actionClass}">${(log.action || '-').toUpperCase()}</span>
                <small class="text-muted ms-2">${ACTION_INFO[action] || ''}</small>
            </div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Profile</div>
            <div class="log-detail-value">${log.profile || '<span class="text-muted">-</span>'}</div>
        </div>
    `;

    // Threat Info
    const hasThreat = log.attack_name || log.virus_name || log.msg;
    document.getElementById('detailThreat').innerHTML = hasThreat ? `
        ${log.attack_name ? `
        <div class="log-detail-row">
            <div class="log-detail-label">Attack Name</div>
            <div class="log-detail-value text-danger">${log.attack_name}</div>
        </div>` : ''}
        ${log.virus_name ? `
        <div class="log-detail-row">
            <div class="log-detail-label">Virus Name</div>
            <div class="log-detail-value text-danger">${log.virus_name}</div>
        </div>` : ''}
        ${log.url ? `
        <div class="log-detail-row">
            <div class="log-detail-label">URL</div>
            <div class="log-detail-value text-break">${escapeHtml(log.url)}</div>
        </div>` : ''}
        ${log.msg ? `
        <div class="log-detail-row">
            <div class="log-detail-label">Message</div>
            <div class="log-detail-value">${escapeHtml(log.msg)}</div>
        </div>` : ''}
        ${log.app_risk ? `
        <div class="log-detail-row">
            <div class="log-detail-label">App Risk</div>
            <div class="log-detail-value">${getRiskBadge(log.app_risk)}</div>
        </div>` : ''}
    ` : '<div class="text-muted text-center py-3"><i class="bi bi-shield-check me-2"></i>No threats detected</div>';

    // All Fields
    let allFieldsHtml = '';
    const excludeFields = ['id', 'raw_log'];
    const sortedEntries = Object.entries(log).sort((a, b) => a[0].localeCompare(b[0]));
    
    for (const [key, value] of sortedEntries) {
        if (!excludeFields.includes(key) && value !== null && value !== '' && value !== 0) {
            allFieldsHtml += `
                <div class="field-card">
                    <div class="field-name">${key}</div>
                    <div class="field-value">${escapeHtml(String(value))}</div>
                </div>
            `;
        }
    }
    document.getElementById('detailAllFields').innerHTML = allFieldsHtml;

    // Raw Log
    document.getElementById('detailRawLog').textContent = log.raw_log || 'Raw log not available';

    // Update navigation buttons
    document.getElementById('btnPrevLog').disabled = index <= 0;
    document.getElementById('btnNextLog').disabled = index >= logsData.length - 1;

    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('logDetailModal'));
    modal.show();
}

function getProtocolName(proto) {
    const protocols = {
        1: 'ICMP', 6: 'TCP', 17: 'UDP', 47: 'GRE', 50: 'ESP', 51: 'AH', 89: 'OSPF'
    };
    return protocols[proto] || proto || '-';
}

function getRiskBadge(risk) {
    const colors = {
        'critical': 'danger', 'high': 'warning', 'medium': 'info', 'low': 'success', 'elevated': 'warning'
    };
    return `<span class="badge bg-${colors[risk?.toLowerCase()] || 'secondary'}">${risk}</span>`;
}

function getActionClass(action) {
    if (!action) return 'bg-secondary';
    action = action.toLowerCase();
    if (['accept', 'pass', 'allow', 'passthrough'].includes(action)) return 'badge-action-accept';
    if (['deny', 'drop', 'block', 'blocked'].includes(action)) return 'badge-action-deny';
    if (['close', 'server-rst', 'client-rst', 'timeout'].includes(action)) return 'badge-action-close';
    if (['login', 'fsso-logon', 'auth-logon', 'authentication'].includes(action)) return 'badge-action-login';
    if (['logout', 'fsso-logoff', 'auth-logout', 'deauth'].includes(action)) return 'badge-action-logout';
    if (['dns', 'dns-server-failure', 'dns-no-domain'].includes(action)) return 'badge-action-dns';
    if (action.startsWith('dhcp')) return 'badge-action-dhcp';
    if (action.startsWith('wpa') || ['assoc-req', 'assoc-resp', 'reassoc-req', 'reassoc-resp', 'disassoc'].includes(action)) return 'badge-action-wireless';
    if (['info', 'ip-conn', 'perf-stats'].includes(action)) return 'badge-action-info';
    return 'bg-secondary';
}

function formatBytes(bytes) {
    if (!bytes || bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

function formatDuration(seconds) {
    if (!seconds) return '-';
    seconds = parseInt(seconds);
    if (seconds < 60) return seconds + ' sec';
    if (seconds < 3600) return Math.floor(seconds / 60) + ' min ' + (seconds % 60) + ' sec';
    if (seconds < 86400) {
        const hours = Math.floor(seconds / 3600);
        const mins = Math.floor((seconds % 3600) / 60);
        return hours + ' hr ' + mins + ' min';
    }
    const days = Math.floor(seconds / 86400);
    const hours = Math.floor((seconds % 86400) / 3600);
    const mins = Math.floor((seconds % 3600) / 60);
    return days + 'd ' + hours + 'h ' + mins + 'm';
}

function navigateLog(direction) {
    const newIndex = currentLogIndex + direction;
    if (newIndex >= 0 && newIndex < logsData.length) {
        showLogDetail(newIndex);
    }
}

function copyRawLog() {
    const rawLog = document.getElementById('detailRawLog').textContent;
    navigator.clipboard.writeText(rawLog).then(() => {
        const btn = event.target.closest('button');
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="bi bi-check me-1"></i> Copied!';
        btn.classList.add('btn-success');
        btn.classList.remove('btn-outline-light');
        setTimeout(() => {
            btn.innerHTML = originalHtml;
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-light');
        }, 2000);
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function changePerPage(value) {
    const url = new URL(window.location);
    url.searchParams.set('per_page', value);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

// Keyboard navigation for modal
document.addEventListener('keydown', function(e) {
    const modal = document.getElementById('logDetailModal');
    if (modal.classList.contains('show')) {
        if (e.key === 'ArrowLeft') navigateLog(-1);
        if (e.key === 'ArrowRight') navigateLog(1);
        if (e.key === 'Escape') bootstrap.Modal.getInstance(modal).hide();
    }
});

// Update subtype options based on selected log type
function updateSubtypeOptions() {
    const logType = document.getElementById('logTypeSelect').value;
    const subtypeSelect = document.getElementById('subtypeSelect');
    const optgroups = subtypeSelect.querySelectorAll('optgroup');
    
    // Show/hide optgroups based on log type
    optgroups.forEach(group => {
        if (!logType) {
            // Show all if no log type selected
            group.style.display = '';
        } else if (group.classList.contains('subtype-' + logType)) {
            group.style.display = '';
        } else {
            group.style.display = 'none';
            // Deselect options in hidden groups
            group.querySelectorAll('option').forEach(opt => opt.selected = false);
        }
    });
    
    // Reset to "All Subtypes" if current selection is hidden
    const selectedOption = subtypeSelect.options[subtypeSelect.selectedIndex];
    if (selectedOption && selectedOption.parentElement.style.display === 'none') {
        subtypeSelect.value = '';
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', updateSubtypeOptions);
</script>
<?= $this->endSection() ?>