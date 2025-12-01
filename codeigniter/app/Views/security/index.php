<?php
// Helper function for pagination
if (!function_exists('buildUrl')) {
    function buildUrl($pageNum) {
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
        <i class="bi bi-shield-exclamation me-2"></i>Security Events
        <small>UTM events, threats detection and security monitoring</small>
    </div>
    <div class="header-actions">
        <a href="<?= base_url('security/blocked') ?>" class="btn btn-outline-light">
            <i class="bi bi-x-octagon me-1"></i> Blocked Traffic
        </a>
    </div>
</header>

<div class="main-content">
    <!-- Severity Stats -->
    <div class="row g-4 mb-4">
        <?php
        $severityConfig = [
            'critical' => ['color' => 'danger', 'icon' => 'bi-exclamation-octagon-fill', 'bg' => 'rgba(239, 68, 68, 0.15)'],
            'high' => ['color' => 'warning', 'icon' => 'bi-exclamation-triangle-fill', 'bg' => 'rgba(249, 115, 22, 0.15)'],
            'medium' => ['color' => 'info', 'icon' => 'bi-exclamation-circle-fill', 'bg' => 'rgba(59, 130, 246, 0.15)'],
            'low' => ['color' => 'success', 'icon' => 'bi-info-circle-fill', 'bg' => 'rgba(16, 185, 129, 0.15)'],
            'info' => ['color' => 'secondary', 'icon' => 'bi-info-circle', 'bg' => 'rgba(148, 163, 184, 0.15)']
        ];
        ?>
        
        <!-- Total Events Card -->
        <div class="col-xl-2 col-md-4 col-6">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="bi bi-shield-exclamation"></i>
                </div>
                <div class="stat-value"><?= number_format($total ?? 0) ?></div>
                <div class="stat-label">Total Events</div>
            </div>
        </div>
        
        <?php if (!empty($severityStats)): ?>
            <?php foreach ($severityStats as $stat): 
                $config = $severityConfig[$stat['severity']] ?? $severityConfig['info'];
            ?>
                <div class="col-xl-2 col-md-4 col-6">
                    <a href="?severity=<?= esc($stat['severity']) ?>" class="text-decoration-none">
                        <div class="stat-card" style="--card-accent: var(--accent-<?= $config['color'] ?>);">
                            <div class="stat-icon" style="background: <?= $config['bg'] ?>; color: var(--accent-<?= $config['color'] ?>);">
                                <i class="bi <?= $config['icon'] ?>"></i>
                            </div>
                            <div class="stat-value"><?= number_format($stat['count']) ?></div>
                            <div class="stat-label"><?= ucfirst(esc($stat['severity'])) ?></div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title"><i class="bi bi-funnel me-2"></i>Filters</h5>
        </div>
        <div class="card-body">
            <form method="get" class="row g-3">
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small text-muted">Severity</label>
                    <select name="severity" class="form-select">
                        <option value="">All Severities</option>
                        <option value="critical" <?= ($filters['severity'] ?? '') === 'critical' ? 'selected' : '' ?>>Critical</option>
                        <option value="high" <?= ($filters['severity'] ?? '') === 'high' ? 'selected' : '' ?>>High</option>
                        <option value="medium" <?= ($filters['severity'] ?? '') === 'medium' ? 'selected' : '' ?>>Medium</option>
                        <option value="low" <?= ($filters['severity'] ?? '') === 'low' ? 'selected' : '' ?>>Low</option>
                        <option value="info" <?= ($filters['severity'] ?? '') === 'info' ? 'selected' : '' ?>>Info</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small text-muted">Action</label>
                    <select name="action" class="form-select">
                        <option value="">All Actions</option>
                        <option value="blocked" <?= ($filters['action'] ?? '') === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                        <option value="deny" <?= ($filters['action'] ?? '') === 'deny' ? 'selected' : '' ?>>Deny</option>
                        <option value="drop" <?= ($filters['action'] ?? '') === 'drop' ? 'selected' : '' ?>>Drop</option>
                        <option value="pass" <?= ($filters['action'] ?? '') === 'pass' ? 'selected' : '' ?>>Pass</option>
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
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small text-muted">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Attack name, message, hostname..." 
                           value="<?= esc($filters['search'] ?? '') ?>">
                </div>
                <div class="col-lg-1 col-md-2 d-flex align-items-end">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i>
                        </button>
                        <a href="<?= base_url('security') ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Threats Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title"><i class="bi bi-shield-x me-2"></i>Security Events</h5>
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
                <table class="table table-hover mb-0" id="threatsTable">
                    <thead>
                        <tr>
                            <th style="width: 140px;">Timestamp</th>
                            <th style="width: 80px;">Type</th>
                            <th>Source IP</th>
                            <th>Destination</th>
                            <th>Severity</th>
                            <th>Attack / Threat</th>
                            <th>User</th>
                            <th style="width: 100px;">Action</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($threats)): ?>
                            <?php foreach ($threats as $index => $threat): ?>
                                <tr onclick="showThreatDetail(<?= $index ?>)" style="cursor: pointer;"
                                    class="<?= ($threat['severity'] ?? '') === 'critical' ? 'border-start border-danger border-3' : '' ?>">
                                    <td>
                                        <span class="text-muted"><?= date('m-d H:i:s', strtotime($threat['timestamp'])) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-type-utm">
                                            <?= esc(strtoupper($threat['subtype'] ?? $threat['log_type'])) ?>
                                        </span>
                                    </td>
                                    <td><code class="mono"><?= esc($threat['src_ip']) ?></code></td>
                                    <td><code class="mono"><?= esc($threat['dst_ip']) ?></code></td>
                                    <td>
                                        <span class="badge badge-severity-<?= esc($threat['severity'] ?? 'info') ?>">
                                            <?= esc(ucfirst($threat['severity'] ?? 'info')) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($threat['attack_name'])): ?>
                                            <strong class="text-danger"><?= esc($threat['attack_name']) ?></strong>
                                        <?php elseif (!empty($threat['msg'])): ?>
                                            <span class="text-truncate d-inline-block" style="max-width: 200px;">
                                                <?= esc($threat['msg']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($threat['user'])): ?>
                                            <a href="<?= base_url('reports/user/' . urlencode($threat['user'])) ?>" 
                                               class="text-decoration-none" onclick="event.stopPropagation()">
                                                <?= esc($threat['user']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                            $actionLower = strtolower($threat['action'] ?? '');
                                            $actionClass = match(true) {
                                                in_array($actionLower, ['accept', 'pass', 'allow', 'passthrough']) => 'badge-action-accept',
                                                in_array($actionLower, ['deny', 'drop', 'block', 'blocked']) => 'badge-action-deny',
                                                default => 'bg-secondary'
                                            };
                                        ?>
                                        <span class="badge <?= $actionClass ?>">
                                            <?= esc(ucfirst($threat['action'] ?? '-')) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-light" onclick="event.stopPropagation(); showThreatDetail(<?= $index ?>)">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="bi bi-shield-check"></i>
                                        <h4>No events found</h4>
                                        <p>No security events match your filters</p>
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
                            <a class="page-link bg-dark border-secondary text-white" href="<?= buildUrl(1) ?>">
                                <i class="bi bi-chevron-double-left"></i>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link bg-dark border-secondary text-white" href="<?= buildUrl($page - 1) ?>">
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
                               href="<?= buildUrl($i) ?>">
                                <?= $i ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link bg-dark border-secondary text-white" href="<?= buildUrl($page + 1) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link bg-dark border-secondary text-white" href="<?= buildUrl($totalPages) ?>">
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

<!-- Threat Detail Modal -->
<div class="modal fade" id="threatDetailModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content bg-dark text-white">
            <div class="modal-header border-secondary">
                <h5 class="modal-title">
                    <i class="bi bi-shield-exclamation me-2"></i>
                    Threat Details
                    <span id="modalSeverity" class="badge ms-2"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="stat-card danger p-3" style="transform: none;">
                            <div class="small text-muted text-uppercase">Attack Name</div>
                            <div id="threatName" class="fw-bold mt-1 text-danger"></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card warning p-3" style="transform: none;">
                            <div class="small text-muted text-uppercase">Action Taken</div>
                            <div id="threatAction" class="fw-bold mt-1"></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card info p-3" style="transform: none;">
                            <div class="small text-muted text-uppercase">Type</div>
                            <div id="threatType" class="fw-bold mt-1"></div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3"><i class="bi bi-diagram-3 me-2"></i>Connection Info</h6>
                        <div id="threatConnection"></div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3"><i class="bi bi-info-circle me-2"></i>Event Info</h6>
                        <div id="threatInfo"></div>
                    </div>
                </div>

                <div class="mt-4">
                    <h6 class="text-muted mb-3"><i class="bi bi-card-text me-2"></i>Message</h6>
                    <div class="raw-log-container p-3 bg-black rounded" id="threatMessage" style="font-family: monospace; font-size: 0.85rem;">-</div>
                </div>

                <div class="mt-4">
                    <h6 class="text-muted mb-3"><i class="bi bi-code-square me-2"></i>Raw Log</h6>
                    <div class="raw-log-container p-3 bg-black rounded" id="threatRawLog" 
                         style="font-family: monospace; font-size: 0.75rem; max-height: 200px; overflow-y: auto; word-break: break-all;">-</div>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-outline-light" id="btnPrevThreat" onclick="navigateThreat(-1)">
                    <i class="bi bi-chevron-left"></i> Previous
                </button>
                <button type="button" class="btn btn-outline-light" id="btnNextThreat" onclick="navigateThreat(1)">
                    Next <i class="bi bi-chevron-right"></i>
                </button>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
const threatsData = <?= json_encode($threats ?? []) ?>;
let currentThreatIndex = 0;

function changePerPage(value) {
    const url = new URL(window.location);
    url.searchParams.set('per_page', value);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

function showThreatDetail(index) {
    currentThreatIndex = index;
    const threat = threatsData[index];
    if (!threat) return;

    // Severity badge
    const severityEl = document.getElementById('modalSeverity');
    severityEl.className = 'badge ms-2 badge-severity-' + (threat.severity || 'info');
    severityEl.textContent = (threat.severity || 'info').toUpperCase();

    // Quick info
    document.getElementById('threatName').textContent = threat.attack_name || threat.msg || 'Unknown Threat';
    document.getElementById('threatAction').innerHTML = `<span class="badge badge-action-${threat.action}">${(threat.action || '-').toUpperCase()}</span>`;
    document.getElementById('threatType').textContent = (threat.subtype || threat.log_type || '-').toUpperCase();

    // Connection info
    const protoNames = {6: 'TCP', 17: 'UDP', 1: 'ICMP'};
    document.getElementById('threatConnection').innerHTML = `
        <div class="log-detail-row">
            <div class="log-detail-label">Source IP</div>
            <div class="log-detail-value">${threat.src_ip || '-'}:${threat.src_port || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Destination IP</div>
            <div class="log-detail-value">${threat.dst_ip || '-'}:${threat.dst_port || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Protocol</div>
            <div class="log-detail-value">${protoNames[threat.proto] || threat.proto || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Service</div>
            <div class="log-detail-value">${threat.service || '-'}</div>
        </div>
    `;

    // Event info
    document.getElementById('threatInfo').innerHTML = `
        <div class="log-detail-row">
            <div class="log-detail-label">Timestamp</div>
            <div class="log-detail-value">${threat.timestamp}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">User</div>
            <div class="log-detail-value">${threat.user || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Device</div>
            <div class="log-detail-value">${threat.device_name || '-'}</div>
        </div>
        <div class="log-detail-row">
            <div class="log-detail-label">Policy ID</div>
            <div class="log-detail-value">${threat.policy_id || '-'}</div>
        </div>
    `;

    // Message
    document.getElementById('threatMessage').textContent = threat.msg || threat.attack_name || 'No message available';
    
    // Raw Log
    document.getElementById('threatRawLog').textContent = threat.raw_log || 'Raw log not available';

    // Navigation
    document.getElementById('btnPrevThreat').disabled = index <= 0;
    document.getElementById('btnNextThreat').disabled = index >= threatsData.length - 1;

    // Show modal
    new bootstrap.Modal(document.getElementById('threatDetailModal')).show();
}

function navigateThreat(direction) {
    const newIndex = currentThreatIndex + direction;
    if (newIndex >= 0 && newIndex < threatsData.length) {
        showThreatDetail(newIndex);
    }
}
</script>
<?= $this->endSection() ?>
