<?php
// Helper functions
if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $decimals = 2) {
        if ($bytes == 0) return '0 B';
        $k = 1024;
        $sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = floor(log($bytes) / log($k));
        return round($bytes / pow($k, $i), $decimals) . ' ' . $sizes[$i];
    }
}
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Applications Report Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1">Application Reports</h3>
        <p class="text-muted mb-0">Network usage by application</p>
    </div>
</div>

<!-- Applications Table -->
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Top Applications by Bandwidth</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Application</th>
                                <th>Sessions</th>
                                <th>Users</th>
                                <th>Download</th>
                                <th>Upload</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($topApps)): ?>
                                <?php foreach ($topApps as $index => $app): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td>
                                            <i class="bi bi-app me-2"></i>
                                            <strong><?= esc($app['app_name']) ?></strong>
                                        </td>
                                        <td><?= number_format($app['session_count']) ?></td>
                                        <td><?= number_format($app['unique_users'] ?? 0) ?></td>
                                        <td>
                                            <span class="text-success">
                                                <?= formatBytes($app['total_rcvd']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="text-primary">
                                                <?= formatBytes($app['total_sent']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?= formatBytes($app['total_bandwidth']) ?></strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <i class="bi bi-inbox display-4 text-muted"></i>
                                        <p class="text-muted mt-2">No application data available</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Bandwidth Distribution</h5>
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 300px;">
                    <canvas id="appsPieChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const appsData = <?= json_encode($topApps ?? []) ?>;
    const ctx = document.getElementById('appsPieChart').getContext('2d');
    
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: appsData.slice(0, 10).map(d => d.app_name),
            datasets: [{
                data: appsData.slice(0, 10).map(d => d.total_bandwidth),
                backgroundColor: [
                    '#1a73e8', '#28a745', '#ffc107', '#dc3545', '#17a2b8',
                    '#6f42c1', '#fd7e14', '#20c997', '#e83e8c', '#6c757d'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        padding: 8,
                        font: { size: 11 }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + formatBytes(context.raw);
                        }
                    }
                }
            }
        }
    });
});
</script>
<?= $this->endSection() ?>