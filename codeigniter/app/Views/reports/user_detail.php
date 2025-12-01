<?php
// Helper functions
if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $decimals = 1) {
        if ($bytes == 0) return '0 B';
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
<div class="main-header">
    <div>
        <h1 class="page-title">
            <i class="bi bi-person-circle me-2" style="color: var(--accent-primary);"></i>
            <?= esc($username) ?>
        </h1>
        <small>Son aktivite: <?= !empty($history) ? date('d.m.Y H:i', strtotime($history[0]['timestamp'])) : 'Bilinmiyor' ?></small>
    </div>
    <div class="header-actions">
        <a href="<?= base_url('reports') ?>" class="btn btn-outline-light">
            <i class="bi bi-arrow-left me-1"></i> Kullanıcılara Dön
        </a>
    </div>
</div>

<div class="main-content">
    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="bi bi-globe2"></i>
                </div>
                <div class="stat-value"><?= number_format($summary['total_sites'] ?? 0) ?></div>
                <div class="stat-label">Ziyaret Edilen Site</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div class="stat-value"><?= formatDuration($summary['total_duration'] ?? 0) ?></div>
                <div class="stat-label">Toplam Süre</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card info">
                <div class="stat-icon">
                    <i class="bi bi-cloud-upload"></i>
                </div>
                <div class="stat-value"><?= formatBytes($summary['total_sent'] ?? 0) ?></div>
                <div class="stat-label">Gönderilen Veri</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="bi bi-cloud-download"></i>
                </div>
                <div class="stat-value"><?= formatBytes($summary['total_rcvd'] ?? 0) ?></div>
                <div class="stat-label">Alınan Veri</div>
            </div>
        </div>
    </div>

    <!-- Tabs Navigation -->
    <div class="card mb-4">
        <div class="card-header" style="padding: 0; border-bottom: none; background: transparent;">
            <div class="user-tabs-container">
                <ul class="nav user-modern-tabs" id="userTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button" role="tab">
                            <span class="tab-icon"><i class="bi bi-clock-history"></i></span>
                            <span class="tab-text">Geçmiş</span>
                            <span class="tab-badge"><?= count($history ?? []) ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="websites-tab" data-bs-toggle="tab" data-bs-target="#websites" type="button" role="tab">
                            <span class="tab-icon"><i class="bi bi-globe"></i></span>
                            <span class="tab-text">Siteler</span>
                            <span class="tab-badge"><?= count($websiteStats ?? []) ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="categories-tab" data-bs-toggle="tab" data-bs-target="#categories" type="button" role="tab">
                            <span class="tab-icon"><i class="bi bi-folder"></i></span>
                            <span class="tab-text">Kategoriler</span>
                            <span class="tab-badge"><?= count($categoryStats ?? []) ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="apps-tab" data-bs-toggle="tab" data-bs-target="#apps" type="button" role="tab">
                            <span class="tab-icon"><i class="bi bi-app-indicator"></i></span>
                            <span class="tab-text">Uygulamalar</span>
                            <span class="tab-badge"><?= count($appStats ?? []) ?></span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>
        <div class="card-body">
            <div class="tab-content" id="userTabContent">
                
                <!-- History Tab -->
                <div class="tab-pane fade show active" id="history" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table" id="historyTable">
                            <thead>
                                <tr>
                                    <th>Zaman</th>
                                    <th>Site / SNI</th>
                                    <th>Kategori</th>
                                    <th>Uygulama</th>
                                    <th>Hedef</th>
                                    <th>Ülke</th>
                                    <th>Süre</th>
                                    <th>Trafik</th>
                                    <th>Durum</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $log): ?>
                                <tr>
                                    <td>
                                        <span class="mono" style="font-size: 0.75rem;"><?= date('d.m.Y H:i:s', strtotime($log['timestamp'])) ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $displayHost = !empty($log['sni']) ? $log['sni'] : (!empty($log['hostname']) ? $log['hostname'] : '-');
                                        ?>
                                        <span title="<?= esc($displayHost) ?>" style="max-width: 200px; display: inline-block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            <?= esc($displayHost) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($log['category'])): ?>
                                            <span class="badge" style="background: rgba(139, 92, 246, 0.15); color: #a78bfa;"><?= esc($log['category']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($log['app_name'] ?? '-') ?></td>
                                    <td>
                                        <code style="font-size: 0.7rem;"><?= esc($log['dst_ip'] ?? '') ?>:<?= esc($log['dst_port'] ?? '') ?></code>
                                    </td>
                                    <td>
                                        <?php if (!empty($log['dst_country'])): ?>
                                            <span class="badge" style="background: rgba(59, 130, 246, 0.15); color: #60a5fa;"><?= esc($log['dst_country']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= formatDuration($log['duration'] ?? 0) ?></td>
                                    <td>
                                        <div style="font-size: 0.75rem;">
                                            <span style="color: var(--accent-success);"><i class="bi bi-arrow-up"></i> <?= formatBytes($log['sent_byte'] ?? 0) ?></span>
                                            <br>
                                            <span style="color: var(--accent-info);"><i class="bi bi-arrow-down"></i> <?= formatBytes($log['rcvd_byte'] ?? 0) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $action = strtolower($log['action'] ?? '');
                                        $actionClass = match(true) {
                                            in_array($action, ['allow', 'accept', 'pass', 'passthrough']) => 'badge-action-accept',
                                            in_array($action, ['deny', 'block', 'drop', 'blocked']) => 'badge-action-deny',
                                            default => 'badge-action-info'
                                        };
                                        ?>
                                        <span class="badge <?= $actionClass ?>"><?= esc($log['action'] ?? 'N/A') ?></span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Websites Tab -->
                <div class="tab-pane fade" id="websites" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table" id="websitesTable">
                            <thead>
                                <tr>
                                    <th>Site</th>
                                    <th>Kategori</th>
                                    <th>Ziyaret</th>
                                    <th>Süre</th>
                                    <th>Toplam Trafik</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($websiteStats as $site): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bi bi-globe2" style="color: var(--accent-primary);"></i>
                                            <span><?= esc($site['hostname'] ?? '-') ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($site['category'])): ?>
                                            <span class="badge" style="background: rgba(139, 92, 246, 0.15); color: #a78bfa;"><?= esc($site['category']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: rgba(99, 102, 241, 0.15); color: #818cf8;"><?= number_format($site['visit_count'] ?? 0) ?></span>
                                    </td>
                                    <td><?= formatDuration($site['total_duration'] ?? 0) ?></td>
                                    <td><?= formatBytes(($site['total_sent'] ?? 0) + ($site['total_rcvd'] ?? 0)) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Categories Tab -->
                <div class="tab-pane fade" id="categories" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="table-responsive">
                                <table class="table" id="categoriesTable">
                                    <thead>
                                        <tr>
                                            <th>Kategori</th>
                                            <th>Site Sayısı</th>
                                            <th>Ziyaret</th>
                                            <th>Süre</th>
                                            <th>Toplam Trafik</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categoryStats as $cat): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="bi bi-folder-fill" style="color: var(--accent-warning);"></i>
                                                    <span><?= esc($cat['category'] ?? 'Bilinmiyor') ?></span>
                                                </div>
                                            </td>
                                            <td><?= number_format($cat['site_count'] ?? 0) ?></td>
                                            <td>
                                                <span class="badge" style="background: rgba(99, 102, 241, 0.15); color: #818cf8;"><?= number_format($cat['visit_count'] ?? 0) ?></span>
                                            </td>
                                            <td><?= formatDuration($cat['total_duration'] ?? 0) ?></td>
                                            <td><?= formatBytes(($cat['total_sent'] ?? 0) + ($cat['total_rcvd'] ?? 0)) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="bi bi-pie-chart me-2"></i>Kategori Dağılımı</h6>
                                </div>
                                <div class="card-body d-flex align-items-center justify-content-center">
                                    <canvas id="categoryChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Apps Tab -->
                <div class="tab-pane fade" id="apps" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="table-responsive">
                                <table class="table" id="appsTable">
                                    <thead>
                                        <tr>
                                            <th>Uygulama</th>
                                            <th>Kategori</th>
                                            <th>Kullanım</th>
                                            <th>Süre</th>
                                            <th>Toplam Trafik</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($appStats as $app): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="bi bi-app-indicator" style="color: var(--accent-info);"></i>
                                                    <span><?= esc($app['app_name'] ?? 'Bilinmiyor') ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if (!empty($app['app_cat'])): ?>
                                                    <span class="badge" style="background: rgba(139, 92, 246, 0.15); color: #a78bfa;"><?= esc($app['app_cat']) ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge" style="background: rgba(99, 102, 241, 0.15); color: #818cf8;"><?= number_format($app['usage_count'] ?? 0) ?></span>
                                            </td>
                                            <td><?= formatDuration($app['total_duration'] ?? 0) ?></td>
                                            <td><?= formatBytes(($app['total_sent'] ?? 0) + ($app['total_rcvd'] ?? 0)) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="bi bi-pie-chart me-2"></i>Uygulama Dağılımı</h6>
                                </div>
                                <div class="card-body d-flex align-items-center justify-content-center">
                                    <canvas id="appChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<style>
    /* Modern Tab Styles */
    .user-tabs-container {
        padding: 20px 24px 0;
        background: linear-gradient(180deg, rgba(99, 102, 241, 0.03) 0%, transparent 100%);
    }
    
    .user-modern-tabs {
        display: flex;
        gap: 8px;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 0;
    }
    
    .user-modern-tabs .nav-item {
        margin-bottom: -1px;
    }
    
    .user-modern-tabs .nav-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 14px 20px;
        background: transparent;
        border: none;
        border-bottom: 3px solid transparent;
        border-radius: 12px 12px 0 0;
        color: var(--text-muted);
        font-weight: 500;
        font-size: 0.9rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }
    
    .user-modern-tabs .nav-link::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(139, 92, 246, 0.05) 100%);
        opacity: 0;
        transition: opacity 0.3s ease;
        border-radius: 12px 12px 0 0;
    }
    
    .user-modern-tabs .nav-link:hover {
        color: var(--text-primary);
        background: rgba(99, 102, 241, 0.05);
    }
    
    .user-modern-tabs .nav-link:hover::before {
        opacity: 1;
    }
    
    .user-modern-tabs .nav-link.active {
        color: var(--text-primary);
        background: rgba(99, 102, 241, 0.08);
        border-bottom-color: var(--accent-primary);
        box-shadow: 0 -2px 10px rgba(99, 102, 241, 0.15);
    }
    
    .user-modern-tabs .nav-link.active::before {
        opacity: 1;
    }
    
    .user-modern-tabs .nav-link.active .tab-icon {
        color: var(--accent-primary);
        transform: scale(1.1);
    }
    
    .user-modern-tabs .tab-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        background: rgba(99, 102, 241, 0.1);
        border-radius: 8px;
        color: var(--text-muted);
        transition: all 0.3s ease;
    }
    
    .user-modern-tabs .nav-link:hover .tab-icon {
        background: rgba(99, 102, 241, 0.15);
        color: var(--accent-primary);
    }
    
    .user-modern-tabs .tab-text {
        position: relative;
        z-index: 1;
    }
    
    .user-modern-tabs .tab-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 24px;
        height: 22px;
        padding: 0 8px;
        background: rgba(99, 102, 241, 0.15);
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--accent-primary);
        transition: all 0.3s ease;
    }
    
    .user-modern-tabs .nav-link.active .tab-badge {
        background: var(--accent-primary);
        color: white;
        box-shadow: 0 2px 8px rgba(99, 102, 241, 0.4);
    }
    
    .user-modern-tabs .nav-link:hover .tab-badge {
        background: rgba(99, 102, 241, 0.25);
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .user-modern-tabs {
            overflow-x: auto;
            flex-wrap: nowrap;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        
        .user-modern-tabs::-webkit-scrollbar {
            display: none;
        }
        
        .user-modern-tabs .nav-link {
            padding: 12px 16px;
            white-space: nowrap;
        }
        
        .user-modern-tabs .tab-text {
            display: none;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    // Initialize DataTables
    $('#historyTable').DataTable({
        order: [[0, 'desc']],
        pageLength: 25,
        language: {
            search: "",
            searchPlaceholder: "Ara...",
            lengthMenu: "Göster _MENU_",
            info: "_START_ - _END_ / _TOTAL_",
            paginate: { previous: "←", next: "→" }
        }
    });

    $('#websitesTable').DataTable({
        order: [[2, 'desc']],
        pageLength: 25,
        language: {
            search: "",
            searchPlaceholder: "Ara...",
            lengthMenu: "Göster _MENU_",
            info: "_START_ - _END_ / _TOTAL_",
            paginate: { previous: "←", next: "→" }
        }
    });

    $('#categoriesTable').DataTable({
        order: [[2, 'desc']],
        pageLength: 25,
        language: {
            search: "",
            searchPlaceholder: "Ara...",
            lengthMenu: "Göster _MENU_",
            info: "_START_ - _END_ / _TOTAL_",
            paginate: { previous: "←", next: "→" }
        }
    });

    $('#appsTable').DataTable({
        order: [[2, 'desc']],
        pageLength: 25,
        language: {
            search: "",
            searchPlaceholder: "Ara...",
            lengthMenu: "Göster _MENU_",
            info: "_START_ - _END_ / _TOTAL_",
            paginate: { previous: "←", next: "→" }
        }
    });

    // Chart colors
    const chartColors = [
        '#6366f1', '#8b5cf6', '#a855f7', '#d946ef', '#ec4899',
        '#f43f5e', '#f97316', '#eab308', '#22c55e', '#14b8a6'
    ];

    // Category Chart
    const categoryData = <?= json_encode(array_slice($categoryStats ?? [], 0, 10)) ?>;
    if (categoryData.length > 0 && document.getElementById('categoryChart')) {
        new Chart(document.getElementById('categoryChart'), {
            type: 'doughnut',
            data: {
                labels: categoryData.map(c => c.category || 'Bilinmiyor'),
                datasets: [{
                    data: categoryData.map(c => parseInt(c.visit_count) || 0),
                    backgroundColor: chartColors,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { 
                            color: '#94a3b8',
                            padding: 15,
                            font: { size: 11 }
                        }
                    }
                },
                cutout: '65%'
            }
        });
    }

    // App Chart
    const appData = <?= json_encode(array_slice($appStats ?? [], 0, 10)) ?>;
    if (appData.length > 0 && document.getElementById('appChart')) {
        new Chart(document.getElementById('appChart'), {
            type: 'doughnut',
            data: {
                labels: appData.map(a => a.app_name || 'Bilinmiyor'),
                datasets: [{
                    data: appData.map(a => parseInt(a.usage_count) || 0),
                    backgroundColor: chartColors.slice().reverse(),
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { 
                            color: '#94a3b8',
                            padding: 15,
                            font: { size: 11 }
                        }
                    }
                },
                cutout: '65%'
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
