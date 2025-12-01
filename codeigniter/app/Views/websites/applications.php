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

if (!function_exists('formatDuration')) {
    function formatDuration($seconds) {
        if (!$seconds || $seconds == 0) return '-';
        $seconds = (int)$seconds;
        if ($seconds < 60) return $seconds . 's';
        if ($seconds < 3600) return floor($seconds / 60) . 'm';
        if ($seconds < 86400) {
            $hours = floor($seconds / 3600);
            $mins = floor(($seconds % 3600) / 60);
            return $hours . 'h ' . $mins . 'm';
        }
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        return $days . 'd ' . $hours . 'h';
    }
}
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Header -->
<header class="main-header">
    <div class="page-title">
        <i class="bi bi-app-indicator me-2"></i>Application Analysis
        <small>Traffic and usage by application</small>
    </div>
    <div class="header-actions">
        <div class="btn-group">
            <?php 
            $currentSearch = $search ?? '';
            $currentPerPage = $perPage ?? 20;
            ?>
            <a href="?hours=1&search=<?= urlencode($currentSearch) ?>&per_page=<?= $currentPerPage ?>" class="btn btn-outline-light btn-sm <?= ($hours ?? 24) == 1 ? 'active' : '' ?>">1H</a>
            <a href="?hours=6&search=<?= urlencode($currentSearch) ?>&per_page=<?= $currentPerPage ?>" class="btn btn-outline-light btn-sm <?= ($hours ?? 24) == 6 ? 'active' : '' ?>">6H</a>
            <a href="?hours=24&search=<?= urlencode($currentSearch) ?>&per_page=<?= $currentPerPage ?>" class="btn btn-outline-light btn-sm <?= ($hours ?? 24) == 24 ? 'active' : '' ?>">24H</a>
            <a href="?hours=168&search=<?= urlencode($currentSearch) ?>&per_page=<?= $currentPerPage ?>" class="btn btn-outline-light btn-sm <?= ($hours ?? 24) == 168 ? 'active' : '' ?>">7D</a>
        </div>
    </div>
</header>

<div class="main-content">
    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="stat-card primary">
                <div class="stat-icon"><i class="bi bi-grid-3x3-gap"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= number_format($total ?? 0) ?></div>
                    <div class="stat-label">Total Applications</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card success">
                <div class="stat-icon"><i class="bi bi-eye"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= count($applications ?? []) ?></div>
                    <div class="stat-label">Showing on Page</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card warning">
                <div class="stat-icon"><i class="bi bi-file-earmark-text"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= $page ?? 1 ?> / <?= $totalPages ?? 1 ?></div>
                    <div class="stat-label">Current Page</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card info">
                <div class="stat-icon"><i class="bi bi-clock-history"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= $hours ?? 24 ?></div>
                    <div class="stat-label">Hours Range</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Charts -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-pie-chart me-2"></i>Traffic by Application</h5>
                </div>
                <div class="card-body">
                    <div id="appPieChart" style="height: 350px;"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-bar-chart me-2"></i>Sessions by Application</h5>
                </div>
                <div class="card-body">
                    <div id="appBarChart" style="height: 350px;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Applications Table -->
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
            <h5 class="card-title mb-0"><i class="bi bi-table me-2"></i>All Applications</h5>
            <div class="d-flex align-items-center gap-3">
                <!-- Server-side Search -->
                <form method="get" class="d-flex align-items-center gap-2" id="searchForm">
                    <input type="hidden" name="hours" value="<?= $hours ?? 24 ?>">
                    <input type="hidden" name="per_page" value="<?= $perPage ?? 20 ?>">
                    <div class="input-group input-group-sm" style="width: 300px;">
                        <span class="input-group-text bg-dark border-secondary">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text" class="form-control bg-dark border-secondary text-white" 
                               name="search" id="searchInput"
                               placeholder="Search applications..." 
                               value="<?= esc($search ?? '') ?>">
                        <?php if (!empty($search)): ?>
                        <a href="?hours=<?= $hours ?>&per_page=<?= $perPage ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-x-lg"></i>
                        </a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>
                <!-- Per Page Selector -->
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
                <table class="table table-hover mb-0" id="appsTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Application</th>
                            <th>Users</th>
                            <th>Sessions</th>
                            <th class="text-end">Download</th>
                            <th class="text-end">Upload</th>
                            <th class="text-end">Total Traffic</th>
                            <th style="width: 100px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $rowNum = (($page ?? 1) - 1) * ($perPage ?? 20);
                        $maxBytes = !empty($applications) ? max(array_column($applications, 'total_bytes')) : 1;
                        foreach ($applications ?? [] as $app): 
                            $rowNum++;
                            $percentage = $maxBytes > 0 ? ($app['total_bytes'] / $maxBytes) * 100 : 0;
                        ?>
                        <tr>
                            <td class="text-muted"><?= $rowNum ?></td>
                            <td>
                                <span class="badge bg-dark border border-secondary app-name">
                                    <?= esc($app['app_name']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="javascript:void(0)" class="text-decoration-none user-count-link" 
                                   onclick="showAppUsers('<?= esc($app['app_name']) ?>', <?= $hours ?? 24 ?>)"
                                   title="Click to see users">
                                    <i class="bi bi-people text-info me-1"></i>
                                    <span class="badge bg-info"><?= number_format($app['unique_users']) ?></span>
                                </a>
                            </td>
                            <td><?= number_format($app['session_count']) ?></td>
                            <td class="text-end">
                                <span class="text-success"><?= formatBytes($app['total_rcvd']) ?></span>
                            </td>
                            <td class="text-end">
                                <span class="text-info"><?= formatBytes($app['total_sent']) ?></span>
                            </td>
                            <td class="text-end fw-bold">
                                <?= formatBytes($app['total_bytes']) ?>
                            </td>
                            <td>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-primary" style="width: <?= $percentage ?>%"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($applications)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="bi bi-inbox"></i>
                                    <h4>No application data</h4>
                                    <p>No application traffic found for "<?= esc($search ?? '') ?>"</p>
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
                    Showing <?= (($page - 1) * $perPage) + 1 ?> - <?= min($page * $perPage, $total) ?> 
                    of <?= number_format($total) ?> applications
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link bg-dark border-secondary text-white" 
                               href="?page=1&hours=<?= $hours ?>&per_page=<?= $perPage ?>&search=<?= urlencode($search ?? '') ?>">
                                <i class="bi bi-chevron-double-left"></i>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link bg-dark border-secondary text-white" 
                               href="?page=<?= $page - 1 ?>&hours=<?= $hours ?>&per_page=<?= $perPage ?>&search=<?= urlencode($search ?? '') ?>">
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
                               href="?page=<?= $i ?>&hours=<?= $hours ?>&per_page=<?= $perPage ?>&search=<?= urlencode($search ?? '') ?>">
                                <?= $i ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link bg-dark border-secondary text-white" 
                               href="?page=<?= $page + 1 ?>&hours=<?= $hours ?>&per_page=<?= $perPage ?>&search=<?= urlencode($search ?? '') ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link bg-dark border-secondary text-white" 
                               href="?page=<?= $totalPages ?>&hours=<?= $hours ?>&per_page=<?= $perPage ?>&search=<?= urlencode($search ?? '') ?>">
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

<!-- Users Modal -->
<div class="modal fade" id="usersModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content bg-dark text-white">
            <div class="modal-header border-secondary">
                <h5 class="modal-title">
                    <i class="bi bi-people me-2"></i>
                    <span id="modalTitle">Users</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="usersModalBody">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
.user-count-link {
    cursor: pointer;
}
.user-count-link:hover .badge {
    background-color: #0d6efd !important;
}
</style>

<script>
const currentHours = <?= $hours ?? 24 ?>;

document.addEventListener('DOMContentLoaded', function() {
    const apps = <?= json_encode(array_slice($applications ?? [], 0, 10)) ?>;
    
    if (apps.length > 0) {
        // Pie Chart
        new ApexCharts(document.querySelector("#appPieChart"), {
            chart: {
                type: 'donut',
                height: 350,
                background: 'transparent'
            },
            series: apps.map(a => parseInt(a.total_bytes)),
            labels: apps.map(a => a.app_name),
            colors: ['#6366f1', '#22c55e', '#f59e0b', '#ef4444', '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316', '#84cc16'],
            legend: {
                position: 'bottom',
                labels: { colors: '#9ca3af' }
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function(value) {
                        return formatBytes(value);
                    }
                }
            },
            plotOptions: {
                pie: { donut: { size: '55%' } }
            }
        }).render();

        // Bar Chart - Sessions
        new ApexCharts(document.querySelector("#appBarChart"), {
            chart: {
                type: 'bar',
                height: 350,
                background: 'transparent',
                toolbar: { show: false }
            },
            series: [{
                name: 'Sessions',
                data: apps.map(a => parseInt(a.session_count))
            }],
            xaxis: {
                categories: apps.map(a => a.app_name.length > 15 ? a.app_name.substring(0, 15) + '...' : a.app_name),
                labels: { 
                    style: { colors: '#9ca3af' },
                    rotate: -45
                }
            },
            yaxis: {
                title: { text: 'Sessions', style: { color: '#9ca3af' } },
                labels: { style: { colors: '#9ca3af' } }
            },
            colors: ['#22c55e'],
            plotOptions: {
                bar: { borderRadius: 4 }
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function(value) {
                        return value.toLocaleString() + ' sessions';
                    }
                }
            },
            grid: { borderColor: 'rgba(255,255,255,0.1)' }
        }).render();
    }
});

function changePerPage(value) {
    const url = new URL(window.location);
    url.searchParams.set('per_page', value);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

function showAppUsers(appName, hours) {
    const modal = new bootstrap.Modal(document.getElementById('usersModal'));
    document.getElementById('modalTitle').textContent = 'Users using: ' + appName;
    document.getElementById('usersModalBody').innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted">Loading users...</p>
        </div>
    `;
    modal.show();

    fetch('/api/websites/app-users?app=' + encodeURIComponent(appName) + '&hours=' + hours)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data.length > 0) {
                let html = `
                    <div class="table-responsive">
                        <table class="table table-dark table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>User</th>
                                    <th>Sessions</th>
                                    <th>Duration</th>
                                    <th class="text-end">Traffic</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                data.data.forEach((user, idx) => {
                    html += `
                        <tr>
                            <td class="text-muted">${idx + 1}</td>
                            <td>
                                <a href="/reports/user/${encodeURIComponent(user.user)}" class="text-info">
                                    <i class="bi bi-person me-1"></i>${escapeHtml(user.user)}
                                </a>
                            </td>
                            <td>${Number(user.session_count).toLocaleString()}</td>
                            <td><span class="text-warning">${user.duration_formatted}</span></td>
                            <td class="text-end fw-bold">${user.total_bytes_formatted}</td>
                            <td>
                                <a href="/reports/user/${encodeURIComponent(user.user)}" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                    `;
                });
                html += '</tbody></table></div>';
                html += `<div class="text-muted mt-3 small">Total ${data.data.length} users found in the last ${hours} hours</div>`;
                document.getElementById('usersModalBody').innerHTML = html;
            } else {
                document.getElementById('usersModalBody').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-people fs-1 text-muted"></i>
                        <h5 class="mt-3 text-muted">No users found</h5>
                        <p class="text-muted">No users used this application in the selected period</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            document.getElementById('usersModalBody').innerHTML = `
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    Error loading users: ${error.message}
                </div>
            `;
        });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatBytes(bytes) {
    if (!bytes || bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

function formatDuration(seconds) {
    if (!seconds || seconds === 0) return '0s';
    seconds = parseInt(seconds);
    if (seconds < 60) return seconds + 's';
    if (seconds < 3600) return Math.floor(seconds / 60) + 'm';
    if (seconds < 86400) {
        const hours = Math.floor(seconds / 3600);
        const mins = Math.floor((seconds % 3600) / 60);
        return hours + 'h ' + mins + 'm';
    }
    const days = Math.floor(seconds / 86400);
    const hours = Math.floor((seconds % 86400) / 3600);
    const mins = Math.floor((seconds % 3600) / 60);
    return days + 'd ' + hours + 'h ' + mins + 'm';
}
</script>
<?= $this->endSection() ?>
