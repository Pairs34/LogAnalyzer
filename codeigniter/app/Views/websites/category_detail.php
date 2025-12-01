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
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= base_url('websites') ?>">Categories</a></li>
                <li class="breadcrumb-item active"><?= esc($category) ?></li>
            </ol>
        </nav>
        <i class="bi bi-folder me-2"></i><?= esc($category) ?>
        <small>Websites and users in this category</small>
    </div>
    <div class="header-actions">
        <div class="btn-group me-2">
            <a href="?hours=1" class="btn btn-outline-light btn-sm <?= ($hours ?? 24) == 1 ? 'active' : '' ?>">1H</a>
            <a href="?hours=6" class="btn btn-outline-light btn-sm <?= ($hours ?? 24) == 6 ? 'active' : '' ?>">6H</a>
            <a href="?hours=24" class="btn btn-outline-light btn-sm <?= ($hours ?? 24) == 24 ? 'active' : '' ?>">24H</a>
            <a href="?hours=168" class="btn btn-outline-light btn-sm <?= ($hours ?? 24) == 168 ? 'active' : '' ?>">7D</a>
        </div>
        <a href="<?= base_url('websites') ?>?hours=<?= $hours ?>" class="btn btn-outline-light">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </div>
</header>

<div class="main-content">
    <!-- Summary -->
    <div class="row g-4 mb-4">
        <?php 
        $totalBytes = array_sum(array_column($websites ?? [], 'total_bytes'));
        $totalDuration = array_sum(array_column($websites ?? [], 'total_duration'));
        $totalVisits = array_sum(array_column($websites ?? [], 'visit_count'));
        $totalUsers = count($users ?? []);
        ?>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card primary">
                <div class="stat-icon"><i class="bi bi-globe2"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= count($websites ?? []) ?></div>
                    <div class="stat-label">Websites</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card success">
                <div class="stat-icon"><i class="bi bi-people"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= $totalUsers ?></div>
                    <div class="stat-label">Users</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card warning">
                <div class="stat-icon"><i class="bi bi-clock-history"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= formatDuration($totalDuration) ?></div>
                    <div class="stat-label">Total Time</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card info">
                <div class="stat-icon"><i class="bi bi-hdd-network"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?= formatBytes($totalBytes) ?></div>
                    <div class="stat-label">Total Traffic</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Websites in Category -->
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-globe me-2"></i>Websites</h5>
                    <span class="badge bg-primary"><?= count($websites ?? []) ?></span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 500px;">
                        <table class="table table-hover mb-0">
                            <thead class="sticky-top bg-dark">
                                <tr>
                                    <th>Hostname</th>
                                    <th>Visitors</th>
                                    <th>Visits</th>
                                    <th>Duration</th>
                                    <th class="text-end">Traffic</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($websites ?? [] as $site): ?>
                                <tr>
                                    <td>
                                        <i class="bi bi-link-45deg text-info me-1"></i>
                                        <?= esc($site['hostname']) ?>
                                    </td>
                                    <td><?= number_format($site['unique_users']) ?></td>
                                    <td><?= number_format($site['visit_count']) ?></td>
                                    <td>
                                        <span class="text-warning"><?= formatDuration($site['total_duration']) ?></span>
                                    </td>
                                    <td class="text-end">
                                        <span class="fw-bold"><?= formatBytes($site['total_bytes']) ?></span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($websites)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No websites found</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Users in Category -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-people me-2"></i>Users</h5>
                    <span class="badge bg-success"><?= count($users ?? []) ?></span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 500px;">
                        <table class="table table-hover mb-0">
                            <thead class="sticky-top bg-dark">
                                <tr>
                                    <th>User</th>
                                    <th>Time Spent</th>
                                    <th class="text-end">Traffic</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $maxDuration = max(array_column($users ?? [['total_duration' => 1]], 'total_duration'));
                                foreach ($users ?? [] as $user): 
                                    $percentage = $maxDuration > 0 ? ($user['total_duration'] / $maxDuration) * 100 : 0;
                                ?>
                                <tr>
                                    <td>
                                        <a href="<?= base_url('reports/user/' . urlencode($user['user'])) ?>" 
                                           class="text-decoration-none">
                                            <i class="bi bi-person-fill text-muted me-1"></i>
                                            <?= esc($user['user']) ?>
                                        </a>
                                    </td>
                                    <td style="width: 160px;">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <div class="progress-bar bg-warning" style="width: <?= $percentage ?>%"></div>
                                            </div>
                                            <small class="text-warning"><?= formatDuration($user['total_duration']) ?></small>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <?= formatBytes($user['total_rcvd'] + $user['total_sent']) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted">No users found</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
