<?php
// Helper functions
if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $decimals = 2) {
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
        <i class="bi bi-people me-2"></i>User Reports
        <small>Bandwidth usage and activity by user</small>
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
                <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= number_format($total ?? 0) ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card success">
                <div class="stat-icon"><i class="bi bi-eye"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= count($topUsers ?? []) ?></div>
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

    <!-- Users Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
            <h5 class="card-title mb-0"><i class="bi bi-bar-chart me-2"></i>Top Bandwidth Users</h5>
            <div class="d-flex align-items-center gap-3">
                <!-- Server-side Search -->
                <form method="get" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="hours" value="<?= $hours ?? 24 ?>">
                    <input type="hidden" name="per_page" value="<?= $perPage ?? 20 ?>">
                    <div class="input-group input-group-sm" style="width: 300px;">
                        <span class="input-group-text bg-dark border-secondary">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text" class="form-control bg-dark border-secondary text-white" 
                               name="search" placeholder="Search users..." 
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
                <table class="table table-hover mb-0" id="usersTable">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Username</th>
                            <th class="text-center">Sessions</th>
                            <th>Categories</th>
                            <th>Apps</th>
                            <th>Duration</th>
                            <th class="text-end">Download</th>
                            <th class="text-end">Upload</th>
                            <th class="text-end">Total</th>
                            <th style="width: 80px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($topUsers)): ?>
                            <?php 
                            $rowNum = (($page ?? 1) - 1) * ($perPage ?? 20);
                            $maxBandwidth = !empty($topUsers) ? max(array_column($topUsers, 'total_bandwidth')) : 1;
                            foreach ($topUsers as $user): 
                                $rowNum++;
                                $totalBandwidth = $user['total_bandwidth'] ?? (($user['total_rcvd'] ?? 0) + ($user['total_sent'] ?? 0));
                                $percentage = $maxBandwidth > 0 ? ($totalBandwidth / $maxBandwidth) * 100 : 0;
                            ?>
                                <tr>
                                    <td>
                                        <div class="stat-icon" style="width: 36px; height: 36px; font-size: 0.9rem; 
                                            <?php if ($rowNum <= 3): ?>
                                                background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%); color: white;
                                            <?php else: ?>
                                                background: rgba(99, 102, 241, 0.15); color: var(--accent-primary);
                                            <?php endif; ?>">
                                            <?= $rowNum ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <a href="<?= base_url('reports/user/' . urlencode($user['user'])) ?>" 
                                               class="fw-bold text-decoration-none">
                                                <?= esc($user['user'] ?: 'Unknown') ?>
                                            </a>
                                            <div class="progress mt-2" style="height: 4px; background: var(--border-color);">
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: <?= $percentage ?>%; background: linear-gradient(90deg, var(--accent-primary), var(--accent-info));">
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= number_format($user['session_count']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?= number_format($user['unique_categories'] ?? 0) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning text-dark"><?= number_format($user['unique_apps'] ?? 0) ?></span>
                                    </td>
                                    <td>
                                        <span class="text-warning">
                                            <i class="bi bi-stopwatch me-1"></i>
                                            <?= formatDuration($user['total_duration'] ?? 0) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-success">
                                            <i class="bi bi-download me-1"></i>
                                            <?= formatBytes($user['total_rcvd']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-info">
                                            <i class="bi bi-upload me-1"></i>
                                            <?= formatBytes($user['total_sent']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <strong><?= formatBytes($totalBandwidth) ?></strong>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?= base_url('reports/user/' . urlencode($user['user'])) ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-arrow-right"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="bi bi-people"></i>
                                        <h4>No user data</h4>
                                        <p>No users found for "<?= esc($search ?? '') ?>"</p>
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
                    of <?= number_format($total) ?> users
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

<script>
function changePerPage(value) {
    const url = new URL(window.location);
    url.searchParams.set('per_page', value);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}
</script>
<?= $this->endSection() ?>
