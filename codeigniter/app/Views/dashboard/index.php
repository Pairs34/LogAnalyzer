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

if (!function_exists('formatNumber')) {
    function formatNumber($num) {
        if (!$num) return '0';
        if ($num >= 1000000) return round($num / 1000000, 1) . 'M';
        if ($num >= 1000) return round($num / 1000, 1) . 'K';
        return number_format($num);
    }
}
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Header -->
<header class="main-header">
    <div class="page-title">
        Dashboard
        <small>Real-time network traffic and security overview</small>
    </div>
    <div class="header-actions">
        <div class="live-indicator">
            <span class="dot"></span>
            Live
        </div>
        <button class="btn btn-outline-light btn-sm" onclick="location.reload()">
            <i class="bi bi-arrow-clockwise me-1"></i> Refresh
        </button>
    </div>
</header>

<div class="main-content">
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="bi bi-journal-text"></i>
                </div>
                <div class="stat-value"><?= formatNumber($stats['total_logs'] ?? 0) ?></div>
                <div class="stat-label">Total Logs (24h)</div>
                <div class="stat-change up">
                    <i class="bi bi-arrow-up"></i>
                    Real-time
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="bi bi-arrow-down-up"></i>
                </div>
                <div class="stat-value"><?= formatBytes(($stats['total_sent'] ?? 0) + ($stats['total_rcvd'] ?? 0)) ?></div>
                <div class="stat-label">Total Bandwidth (24h)</div>
                <div class="stat-change up">
                    <i class="bi bi-download me-1"></i><?= formatBytes($stats['total_rcvd'] ?? 0) ?>
                    <i class="bi bi-upload ms-2 me-1"></i><?= formatBytes($stats['total_sent'] ?? 0) ?>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="bi bi-shield-exclamation"></i>
                </div>
                <div class="stat-value"><?= formatNumber($stats['threat_count'] ?? 0) ?></div>
                <div class="stat-label">Security Events</div>
                <div class="stat-change <?= ($stats['threat_count'] ?? 0) > 0 ? 'down' : 'up' ?>">
                    <i class="bi bi-<?= ($stats['threat_count'] ?? 0) > 0 ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                    <?= ($stats['threat_count'] ?? 0) > 0 ? 'Needs attention' : 'All clear' ?>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card danger">
                <div class="stat-icon">
                    <i class="bi bi-x-octagon"></i>
                </div>
                <div class="stat-value"><?= formatNumber($stats['blocked_count'] ?? 0) ?></div>
                <div class="stat-label">Blocked Connections</div>
                <div class="stat-change down">
                    <i class="bi bi-shield-check"></i>
                    Protected
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <!-- Traffic Trend Chart -->
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-graph-up"></i> Traffic Trend (24h)</h5>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-light btn-sm active" data-hours="24">24h</button>
                        <button class="btn btn-outline-light btn-sm" data-hours="12">12h</button>
                        <button class="btn btn-outline-light btn-sm" data-hours="6">6h</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="trafficTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Top Applications -->
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-pie-chart"></i> Top Applications</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="height: 280px;">
                        <canvas id="topAppsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Row -->
    <div class="row g-4">
        <!-- Top Users -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-people"></i> Top Bandwidth Users</h5>
                    <a href="<?= base_url('reports') ?>" class="btn btn-primary btn-sm">
                        View All <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th class="text-center">Sessions</th>
                                <th class="text-end">Download</th>
                                <th class="text-end">Upload</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($topUsers)): ?>
                                <?php foreach (array_slice($topUsers, 0, 5) as $index => $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="stat-icon" style="width: 36px; height: 36px; font-size: 0.9rem; background: rgba(99, 102, 241, 0.15); color: var(--accent-primary);">
                                                    <?= $index + 1 ?>
                                                </div>
                                                <a href="<?= base_url('reports/user/' . urlencode($user['user'])) ?>" class="text-decoration-none fw-medium">
                                                    <?= esc($user['user'] ?: 'Unknown') ?>
                                                </a>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary"><?= formatNumber($user['session_count']) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <span class="text-success"><i class="bi bi-download me-1"></i><?= formatBytes($user['total_rcvd']) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <span class="text-info"><i class="bi bi-upload me-1"></i><?= formatBytes($user['total_sent']) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5">
                                        <div class="empty-state">
                                            <i class="bi bi-people opacity-50" style="font-size: 2rem;"></i>
                                            <p class="text-muted mt-2 mb-0">No user data available</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Recent Threats -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-shield-exclamation"></i> Recent Security Events</h5>
                    <a href="<?= base_url('security') ?>" class="btn btn-primary btn-sm">
                        View All <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Source IP</th>
                                <th>Destination</th>
                                <th>Severity</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentThreats)): ?>
                                <?php foreach (array_slice($recentThreats, 0, 5) as $threat): ?>
                                    <tr>
                                        <td>
                                            <span class="text-muted"><?= date('H:i:s', strtotime($threat['timestamp'])) ?></span>
                                        </td>
                                        <td><code class="mono"><?= esc($threat['src_ip']) ?></code></td>
                                        <td><code class="mono"><?= esc($threat['dst_ip'] ?? '-') ?></code></td>
                                        <td>
                                            <span class="badge badge-severity-<?= esc($threat['severity'] ?? 'info') ?>">
                                                <?= esc(ucfirst($threat['severity'] ?? 'info')) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-action-<?= esc($threat['action']) ?>">
                                                <?= esc(ucfirst($threat['action'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="empty-state">
                                            <i class="bi bi-shield-check opacity-50 text-success" style="font-size: 2rem;"></i>
                                            <p class="text-muted mt-2 mb-0">No threats detected - System is secure</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Traffic Trend Chart with ApexCharts for modern look
    const trendData = <?= json_encode($trend ?? []) ?>;
    
    const trendOptions = {
        series: [
            {
                name: 'Download',
                data: trendData.map(d => ({ x: new Date(d.hour).getTime(), y: d.rcvd || 0 }))
            },
            {
                name: 'Upload',
                data: trendData.map(d => ({ x: new Date(d.hour).getTime(), y: d.sent || 0 }))
            }
        ],
        chart: {
            type: 'area',
            height: 300,
            background: 'transparent',
            toolbar: { show: false },
            fontFamily: 'Inter, sans-serif',
            animations: {
                enabled: true,
                easing: 'easeinout',
                speed: 800
            }
        },
        colors: ['#10b981', '#6366f1'],
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.4,
                opacityTo: 0.05,
                stops: [0, 95, 100]
            }
        },
        stroke: {
            curve: 'smooth',
            width: 3
        },
        dataLabels: { enabled: false },
        grid: {
            borderColor: 'rgba(255,255,255,0.08)',
            strokeDashArray: 4
        },
        xaxis: {
            type: 'datetime',
            labels: {
                style: { colors: '#94a3b8' },
                datetimeFormatter: { hour: 'HH:mm' }
            },
            axisBorder: { show: false },
            axisTicks: { show: false }
        },
        yaxis: {
            labels: {
                style: { colors: '#94a3b8' },
                formatter: val => formatBytes(val)
            }
        },
        legend: {
            position: 'top',
            horizontalAlign: 'right',
            labels: { colors: '#94a3b8' }
        },
        tooltip: {
            theme: 'dark',
            x: { format: 'dd MMM HH:mm' },
            y: { formatter: val => formatBytes(val) }
        }
    };
    
    if (trendData.length > 0) {
        new ApexCharts(document.querySelector("#trafficTrendChart").parentElement, trendOptions)
            .render()
            .then(() => {
                document.getElementById('trafficTrendChart').style.display = 'none';
            });
    }

    // Top Applications - Donut Chart
    const appsData = <?= json_encode($topApps ?? []) ?>;
    
    if (appsData.length > 0) {
        const donutOptions = {
            series: appsData.map(d => d.total_bandwidth || 0),
            labels: appsData.map(d => d.app_name || 'Unknown'),
            chart: {
                type: 'donut',
                height: 280,
                background: 'transparent',
                fontFamily: 'Inter, sans-serif'
            },
            colors: ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6'],
            plotOptions: {
                pie: {
                    donut: {
                        size: '70%',
                        labels: {
                            show: true,
                            name: { color: '#f8fafc' },
                            value: {
                                color: '#f8fafc',
                                formatter: val => formatBytes(parseInt(val))
                            },
                            total: {
                                show: true,
                                label: 'Total',
                                color: '#94a3b8',
                                formatter: w => formatBytes(w.globals.seriesTotals.reduce((a, b) => a + b, 0))
                            }
                        }
                    }
                }
            },
            dataLabels: { enabled: false },
            legend: {
                position: 'right',
                labels: { colors: '#94a3b8' },
                markers: { radius: 4 }
            },
            stroke: { show: false },
            tooltip: {
                theme: 'dark',
                y: { formatter: val => formatBytes(val) }
            }
        };
        
        new ApexCharts(document.querySelector("#topAppsChart").parentElement, donutOptions)
            .render()
            .then(() => {
                document.getElementById('topAppsChart').style.display = 'none';
            });
    }
});
</script>
<?= $this->endSection() ?>
