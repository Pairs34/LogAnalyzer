<!DOCTYPE html>
<html lang="tr" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Forti-Sentinel') ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        :root {
            --sidebar-width: 280px;
            --header-height: 70px;
            --accent-primary: #6366f1;
            --accent-success: #10b981;
            --accent-warning: #f59e0b;
            --accent-danger: #ef4444;
            --accent-info: #3b82f6;
            --bg-primary: #0f0f23;
            --bg-secondary: #1a1a2e;
            --bg-card: #16213e;
            --bg-card-hover: #1f2b4d;
            --border-color: rgba(255,255,255,0.08);
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, var(--bg-secondary) 0%, var(--bg-primary) 100%);
            border-right: 1px solid var(--border-color);
            z-index: 1000;
            display: flex;
            flex-direction: column;
        }

        .sidebar-brand {
            padding: 24px;
            border-bottom: 1px solid var(--border-color);
        }

        .sidebar-brand .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .sidebar-brand .logo-icon {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, var(--accent-primary) 0%, #8b5cf6 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: white;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }

        .sidebar-brand .logo-text {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            letter-spacing: -0.5px;
        }

        .sidebar-brand .logo-subtitle {
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sidebar-nav {
            flex: 1;
            padding: 20px 16px;
            overflow-y: auto;
        }

        .nav-section {
            margin-bottom: 28px;
        }

        .nav-section-title {
            font-size: 0.65rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--text-muted);
            padding: 0 12px;
            margin-bottom: 10px;
        }

        .nav-item {
            margin-bottom: 4px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .nav-link:hover {
            background: rgba(255,255,255,0.05);
            color: var(--text-primary);
        }

        .nav-link.active {
            background: linear-gradient(135deg, var(--accent-primary) 0%, #8b5cf6 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.25);
        }

        .nav-link i {
            font-size: 1.15rem;
            width: 24px;
            text-align: center;
        }

        .nav-link .badge {
            margin-left: auto;
            font-size: 0.65rem;
            padding: 4px 8px;
        }

        /* Status indicator */
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid var(--border-color);
        }

        .status-card {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            border-radius: 12px;
            padding: 14px;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            background: var(--accent-success);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Main Content */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            background: var(--bg-primary);
        }

        .main-header {
            position: sticky;
            top: 0;
            background: rgba(15, 15, 35, 0.8);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-color);
            padding: 16px 32px;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
        }

        .page-title small {
            display: block;
            font-size: 0.8rem;
            font-weight: 400;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .main-content {
            padding: 32px;
        }

        /* Cards */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .card:hover {
            border-color: rgba(99, 102, 241, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border-color);
            padding: 20px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-title {
            font-size: 1rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i {
            color: var(--accent-primary);
        }

        .card-body {
            padding: 24px;
        }

        /* Stat Cards */
        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 24px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--card-accent) 0%, transparent 100%);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.4);
        }

        .stat-card.primary { --card-accent: var(--accent-primary); }
        .stat-card.success { --card-accent: var(--accent-success); }
        .stat-card.warning { --card-accent: var(--accent-warning); }
        .stat-card.danger { --card-accent: var(--accent-danger); }
        .stat-card.info { --card-accent: var(--accent-info); }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 16px;
        }

        .stat-card.primary .stat-icon { background: rgba(99, 102, 241, 0.15); color: var(--accent-primary); }
        .stat-card.success .stat-icon { background: rgba(16, 185, 129, 0.15); color: var(--accent-success); }
        .stat-card.warning .stat-icon { background: rgba(245, 158, 11, 0.15); color: var(--accent-warning); }
        .stat-card.danger .stat-icon { background: rgba(239, 68, 68, 0.15); color: var(--accent-danger); }
        .stat-card.info .stat-icon { background: rgba(59, 130, 246, 0.15); color: var(--accent-info); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 6px;
        }

        .stat-label {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .stat-change {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 6px;
            margin-top: 12px;
        }

        .stat-change.up { background: rgba(16, 185, 129, 0.15); color: var(--accent-success); }
        .stat-change.down { background: rgba(239, 68, 68, 0.15); color: var(--accent-danger); }

        /* Tables */
        .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--text-primary);
            margin: 0;
        }

        .table thead th {
            background: rgba(255,255,255,0.03);
            border-bottom: 1px solid var(--border-color);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            padding: 14px 16px;
            white-space: nowrap;
        }

        .table tbody td {
            border-bottom: 1px solid var(--border-color);
            padding: 14px 16px;
            font-size: 0.875rem;
            vertical-align: middle;
        }

        .table tbody tr {
            transition: background 0.2s;
        }

        .table tbody tr:hover {
            background: rgba(255,255,255,0.03);
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Badges */
        .badge {
            font-weight: 500;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
        }

        .badge-severity-critical { 
            background: rgba(239, 68, 68, 0.15); 
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        .badge-severity-high { 
            background: rgba(249, 115, 22, 0.15); 
            color: #fb923c;
            border: 1px solid rgba(249, 115, 22, 0.3);
        }
        .badge-severity-medium { 
            background: rgba(245, 158, 11, 0.15); 
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        .badge-severity-low { 
            background: rgba(16, 185, 129, 0.15); 
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .badge-severity-info { 
            background: rgba(59, 130, 246, 0.15); 
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }

        .badge-action-accept, .badge-action-pass, .badge-action-allow, .badge-action-passthrough { 
            background: rgba(16, 185, 129, 0.15); 
            color: #34d399;
        }
        .badge-action-deny, .badge-action-drop, .badge-action-block, .badge-action-blocked { 
            background: rgba(239, 68, 68, 0.15); 
            color: #f87171;
        }
        .badge-action-close, .badge-action-server-rst, .badge-action-client-rst, .badge-action-timeout {
            background: rgba(148, 163, 184, 0.15);
            color: #94a3b8;
        }
        .badge-action-login, .badge-action-fsso-logon, .badge-action-auth-logon {
            background: rgba(59, 130, 246, 0.15);
            color: #60a5fa;
        }
        .badge-action-logout, .badge-action-fsso-logoff, .badge-action-auth-logout {
            background: rgba(249, 115, 22, 0.15);
            color: #fb923c;
        }
        .badge-action-dns {
            background: rgba(139, 92, 246, 0.15);
            color: #a78bfa;
        }
        .badge-action-dhcp {
            background: rgba(6, 182, 212, 0.15);
            color: #22d3ee;
        }
        .badge-action-wireless {
            background: rgba(236, 72, 153, 0.15);
            color: #f472b6;
        }
        .badge-action-info {
            background: rgba(148, 163, 184, 0.1);
            color: #64748b;
        }

        .badge-type-traffic { background: rgba(59, 130, 246, 0.15); color: #60a5fa; }
        .badge-type-utm { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
        .badge-type-event { background: rgba(139, 92, 246, 0.15); color: #a78bfa; }

        /* Code/IP styling */
        code, .mono {
            font-family: 'JetBrains Mono', 'Fira Code', monospace;
            font-size: 0.8rem;
            background: rgba(255,255,255,0.05);
            padding: 3px 8px;
            border-radius: 5px;
            color: #e2e8f0;
        }

        /* Chart Container */
        .chart-container {
            position: relative;
            height: 320px;
        }

        /* Buttons */
        .btn {
            font-weight: 500;
            border-radius: 10px;
            padding: 10px 20px;
            transition: all 0.2s;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent-primary) 0%, #8b5cf6 100%);
            border: none;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.25);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.35);
        }

        .btn-outline-light {
            border-color: var(--border-color);
            color: var(--text-secondary);
        }

        .btn-outline-light:hover {
            background: rgba(255,255,255,0.05);
            border-color: var(--text-muted);
            color: var(--text-primary);
        }

        /* Forms */
        .form-control, .form-select {
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            border-radius: 10px;
            padding: 10px 16px;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255,255,255,0.08);
            border-color: var(--accent-primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
            color: var(--text-primary);
        }

        .form-control::placeholder {
            color: var(--text-muted);
        }

        .input-group-text {
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--border-color);
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--text-muted);
        }

        /* DataTables Custom */
        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            background: rgba(255,255,255,0.05) !important;
            border: 1px solid var(--border-color) !important;
            color: var(--text-primary) !important;
            border-radius: 8px !important;
            padding: 6px 12px !important;
        }

        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_length label,
        .dataTables_wrapper .dataTables_filter label {
            color: var(--text-muted) !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            color: var(--text-secondary) !important;
            border: 1px solid var(--border-color) !important;
            border-radius: 8px !important;
            margin: 0 2px !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: var(--accent-primary) !important;
            border-color: var(--accent-primary) !important;
            color: white !important;
        }

        /* Alert */
        .alert {
            border-radius: 12px;
            border: none;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
        }

        /* Log detail modal */
        .log-detail-row {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .log-detail-row:last-child {
            border-bottom: none;
        }

        .log-detail-label {
            width: 140px;
            min-width: 140px;
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .log-detail-value {
            flex: 1;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.85rem;
            word-break: break-all;
        }

        /* All Fields grid in modal */
        .all-fields-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 12px;
        }

        .field-card {
            background: rgba(255,255,255,0.02);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .field-card .field-name {
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .field-card .field-value {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.8rem;
            color: var(--text-primary);
            word-break: break-all;
            line-height: 1.4;
        }

        /* Metric cards for network stats */
        .metric-card {
            background: rgba(255,255,255,0.02);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 16px;
            text-align: center;
        }

        .metric-card .metric-label {
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .metric-card .metric-value {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        /* Raw log display */
        .raw-log-container {
            background: #0d1117;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 16px;
            font-family: 'JetBrains Mono', 'Fira Code', monospace;
            font-size: 0.8rem;
            line-height: 1.6;
            color: #c9d1d9;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-all;
        }

        /* Live indicator */
        .live-indicator {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            color: var(--accent-success);
        }

        .live-indicator .dot {
            width: 8px;
            height: 8px;
            background: var(--accent-success);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--text-muted);
            margin-bottom: 20px;
        }

        .empty-state h4 {
            color: var(--text-secondary);
            margin-bottom: 10px;
        }

        .empty-state p {
            color: var(--text-muted);
        }

        /* Clickable row */
        .table-clickable tbody tr {
            cursor: pointer;
        }

        /* Modal styling */
        .modal-content {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
        }

        .modal-header {
            border-bottom: 1px solid var(--border-color);
            padding: 20px 24px;
        }

        .modal-body {
            padding: 24px;
        }

        .modal-footer {
            border-top: 1px solid var(--border-color);
            padding: 16px 24px;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .sidebar {
                width: 80px;
            }
            .sidebar .logo-text,
            .sidebar .logo-subtitle,
            .sidebar .nav-section-title,
            .sidebar .nav-link span,
            .sidebar .status-card {
                display: none;
            }
            .sidebar .nav-link {
                justify-content: center;
                padding: 14px;
            }
            .sidebar .nav-link i {
                margin: 0;
                font-size: 1.3rem;
            }
            .main-wrapper {
                margin-left: 80px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <a href="<?= base_url('/') ?>" class="logo">
                <div class="logo-icon">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <div>
                    <div class="logo-text">Forti-Sentinel</div>
                    <div class="logo-subtitle">Log Analyzer</div>
                </div>
            </a>
        </div>
        
        <nav class="sidebar-nav">
            <div class="nav-section">
                <div class="nav-section-title">Overview</div>
                <div class="nav-item">
                    <a href="<?= base_url('/') ?>" class="nav-link <?= uri_string() === '' || uri_string() === 'dashboard' ? 'active' : '' ?>">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
            </div>
            
            <div class="nav-section">
                <div class="nav-section-title">Analytics</div>
                <div class="nav-item">
                    <a href="<?= base_url('websites') ?>" class="nav-link <?= uri_string() === 'websites' || uri_string() === 'websites/categories' ? 'active' : '' ?>">
                        <i class="bi bi-grid-3x3"></i>
                        <span>Categories</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="<?= base_url('websites/sites') ?>" class="nav-link <?= uri_string() === 'websites/sites' ? 'active' : '' ?>">
                        <i class="bi bi-globe"></i>
                        <span>Websites</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="<?= base_url('websites/applications') ?>" class="nav-link <?= uri_string() === 'websites/applications' ? 'active' : '' ?>">
                        <i class="bi bi-app-indicator"></i>
                        <span>Applications</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="<?= base_url('reports') ?>" class="nav-link <?= str_starts_with(uri_string(), 'reports') ? 'active' : '' ?>">
                        <i class="bi bi-people-fill"></i>
                        <span>User Reports</span>
                    </a>
                </div>
            </div>
            
            <div class="nav-section">
                <div class="nav-section-title">Security</div>
                <div class="nav-item">
                    <a href="<?= base_url('security') ?>" class="nav-link <?= uri_string() === 'security' ? 'active' : '' ?>">
                        <i class="bi bi-shield-exclamation"></i>
                        <span>Threat Events</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="<?= base_url('security/blocked') ?>" class="nav-link <?= uri_string() === 'security/blocked' ? 'active' : '' ?>">
                        <i class="bi bi-x-octagon-fill"></i>
                        <span>Blocked Traffic</span>
                    </a>
                </div>
            </div>
            
            <div class="nav-section">
                <div class="nav-section-title">Data</div>
                <div class="nav-item">
                    <a href="<?= base_url('logs') ?>" class="nav-link <?= uri_string() === 'logs' ? 'active' : '' ?>">
                        <i class="bi bi-terminal-fill"></i>
                        <span>Log Explorer</span>
                    </a>
                </div>
            </div>
        </nav>
        
        <div class="sidebar-footer">
            <div class="status-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="status-dot"></div>
                    <div>
                        <div class="small fw-medium">System Online</div>
                        <div class="text-muted" style="font-size: 0.7rem;">Collecting logs...</div>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="main-wrapper">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger m-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= esc($error) ?>
            </div>
        <?php endif; ?>
        
        <?= $this->renderSection('content') ?>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.44.0/dist/apexcharts.min.js"></script>
    
    <script>
        // Chart.js global defaults
        Chart.defaults.color = '#94a3b8';
        Chart.defaults.borderColor = 'rgba(255,255,255,0.08)';
        Chart.defaults.font.family = "'Inter', sans-serif";
        
        // Utility functions
        function formatBytes(bytes, decimals = 2) {
            if (!bytes || bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(decimals)) + ' ' + sizes[i];
        }

        function formatNumber(num) {
            if (!num) return '0';
            if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
            if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
            return num.toString();
        }

        function timeAgo(date) {
            const seconds = Math.floor((new Date() - new Date(date)) / 1000);
            const intervals = {
                year: 31536000, month: 2592000, week: 604800,
                day: 86400, hour: 3600, minute: 60
            };
            for (const [name, secs] of Object.entries(intervals)) {
                const interval = Math.floor(seconds / secs);
                if (interval >= 1) return interval + ' ' + name + (interval > 1 ? 's' : '') + ' ago';
            }
            return 'Just now';
        }

        // Initialize DataTables with custom styling
        function initDataTable(selector, options = {}) {
            return $(selector).DataTable({
                pageLength: 25,
                order: [[0, 'desc']],
                language: {
                    search: "",
                    searchPlaceholder: "Search...",
                    lengthMenu: "Show _MENU_",
                    info: "Showing _START_ to _END_ of _TOTAL_",
                    paginate: { previous: "←", next: "→" }
                },
                dom: '<"d-flex justify-content-between align-items-center mb-3"lf>rt<"d-flex justify-content-between align-items-center mt-3"ip>',
                ...options
            });
        }
    </script>
    
    <?= $this->renderSection('scripts') ?>
</body>
</html>
