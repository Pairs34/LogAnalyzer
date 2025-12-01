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
        <i class="bi bi-grid-3x3-gap me-2"></i>Category Analysis
        <small>Traffic and time spent by website category</small>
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
                <div class="stat-icon"><i class="bi bi-grid-3x3"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= number_format($total ?? 0) ?></div>
                    <div class="stat-label">Total Categories</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card success">
                <div class="stat-icon"><i class="bi bi-eye"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= count($categories ?? []) ?></div>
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
        <!-- Chart -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-pie-chart me-2"></i>Traffic Distribution</h5>
                </div>
                <div class="card-body">
                    <div id="categoryPieChart" style="height: 400px;"></div>
                </div>
            </div>
        </div>

        <!-- Categories Table -->
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="card-title mb-0"><i class="bi bi-table me-2"></i>Categories by Traffic</h5>
                    <div class="d-flex align-items-center gap-2">
                        <!-- Server-side Search -->
                        <form method="get" class="d-flex align-items-center gap-2">
                            <input type="hidden" name="hours" value="<?= $hours ?? 24 ?>">
                            <input type="hidden" name="per_page" value="<?= $perPage ?? 20 ?>">
                            <div class="input-group input-group-sm" style="width: 250px;">
                                <span class="input-group-text bg-dark border-secondary">
                                    <i class="bi bi-search text-muted"></i>
                                </span>
                                <input type="text" class="form-control bg-dark border-secondary text-white" 
                                       name="search" placeholder="Search categories..." 
                                       value="<?= esc($search ?? '') ?>">
                                <?php if (!empty($search)): ?>
                                <a href="?hours=<?= $hours ?>&per_page=<?= $perPage ?>" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-lg"></i>
                                </a>
                                <?php endif; ?>
                                <button type="submit" class="btn btn-primary">Go</button>
                            </div>
                        </form>
                        <!-- Per Page -->
                        <select class="form-select form-select-sm bg-dark border-secondary text-white" 
                                style="width: auto;" onchange="changePerPage(this.value)">
                            <option value="20" <?= ($perPage ?? 20) == 20 ? 'selected' : '' ?>>20</option>
                            <option value="50" <?= ($perPage ?? 20) == 50 ? 'selected' : '' ?>>50</option>
                            <option value="100" <?= ($perPage ?? 20) == 100 ? 'selected' : '' ?>>100</option>
                        </select>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 400px;">
                        <table class="table table-hover mb-0">
                            <thead class="sticky-top bg-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Category</th>
                                    <th>Users</th>
                                    <th>Sessions</th>
                                    <th class="text-end">Traffic</th>
                                    <th style="width: 100px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $rowNum = (($page ?? 1) - 1) * ($perPage ?? 20);
                                $maxBytes = !empty($categories) ? max(array_column($categories, 'total_bytes')) : 1;
                                foreach ($categories ?? [] as $cat): 
                                    $rowNum++;
                                    $percentage = $maxBytes > 0 ? ($cat['total_bytes'] / $maxBytes) * 100 : 0;
                                ?>
                                <tr>
                                    <td class="text-muted"><?= $rowNum ?></td>
                                    <td>
                                        <a href="<?= base_url('websites/category/' . urlencode($cat['category'])) ?>?hours=<?= $hours ?>" 
                                           class="text-decoration-none fw-medium">
                                            <?= esc($cat['category']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="javascript:void(0)" class="text-decoration-none user-count-link" 
                                           onclick="showCategoryUsers('<?= esc($cat['category']) ?>', <?= $hours ?? 24 ?>)"
                                           title="Click to see users">
                                            <i class="bi bi-people text-info me-1"></i>
                                            <span class="badge bg-info"><?= number_format($cat['unique_users']) ?></span>
                                        </a>
                                    </td>
                                    <td><?= number_format($cat['session_count']) ?></td>
                                    <td class="text-end fw-bold">
                                        <?= formatBytes($cat['total_bytes']) ?>
                                    </td>
                                    <td>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar bg-primary" style="width: <?= $percentage ?>%"></div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="empty-state">
                                            <i class="bi bi-inbox"></i>
                                            <h4>No category data</h4>
                                            <p>No categorized traffic found for "<?= esc($search ?? '') ?>"</p>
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
                        <div class="text-muted small">
                            <?= (($page - 1) * $perPage) + 1 ?> - <?= min($page * $perPage, $total) ?> 
                            of <?= number_format($total) ?>
                        </div>
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <?php if ($page > 1): ?>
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
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sessions Distribution Chart -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-bar-chart me-2"></i>Sessions by Category</h5>
                </div>
                <div class="card-body">
                    <div id="categoryBarChart" style="height: 350px;"></div>
                </div>
            </div>
        </div>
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
document.addEventListener('DOMContentLoaded', function() {
    const categories = <?= json_encode(array_slice($categories ?? [], 0, 10)) ?>;
    
    // Pie Chart - Traffic
    if (categories.length > 0) {
        new ApexCharts(document.querySelector("#categoryPieChart"), {
            chart: {
                type: 'donut',
                height: 400,
                background: 'transparent'
            },
            series: categories.map(c => parseInt(c.total_bytes)),
            labels: categories.map(c => c.category),
            colors: ['#6366f1', '#22c55e', '#f59e0b', '#ef4444', '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316', '#84cc16'],
            legend: {
                position: 'bottom',
                labels: { colors: '#9ca3af' }
            },
            dataLabels: {
                enabled: true,
                formatter: function(val) {
                    return Math.round(val) + '%';
                }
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
                pie: {
                    donut: {
                        size: '55%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total',
                                color: '#9ca3af',
                                formatter: function(w) {
                                    return formatBytes(w.globals.seriesTotals.reduce((a, b) => a + b, 0));
                                }
                            }
                        }
                    }
                }
            }
        }).render();

        // Bar Chart - Sessions
        new ApexCharts(document.querySelector("#categoryBarChart"), {
            chart: {
                type: 'bar',
                height: 350,
                background: 'transparent',
                toolbar: { show: false }
            },
            series: [{
                name: 'Sessions',
                data: categories.map(c => parseInt(c.session_count))
            }],
            xaxis: {
                categories: categories.map(c => c.category),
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
                bar: {
                    borderRadius: 4,
                    horizontal: false,
                }
            },
            dataLabels: {
                enabled: true,
                formatter: function(val) {
                    if (val >= 1000) return Math.round(val / 1000) + 'K';
                    return val;
                },
                style: { colors: ['#fff'] }
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function(value) {
                        return value.toLocaleString() + ' sessions';
                    }
                }
            },
            grid: {
                borderColor: 'rgba(255,255,255,0.1)'
            }
        }).render();
    }
});

function changePerPage(value) {
    const url = new URL(window.location);
    url.searchParams.set('per_page', value);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

function showCategoryUsers(category, hours) {
    const modal = new bootstrap.Modal(document.getElementById('usersModal'));
    document.getElementById('modalTitle').textContent = 'Users in: ' + category;
    document.getElementById('usersModalBody').innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted">Loading users...</p>
        </div>
    `;
    modal.show();

    fetch('/api/websites/category-users?category=' + encodeURIComponent(category) + '&hours=' + hours)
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
                        <p class="text-muted">No users in this category for the selected period</p>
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
