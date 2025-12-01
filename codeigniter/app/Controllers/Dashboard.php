<?php

namespace App\Controllers;

use App\Libraries\ClickHouseClient;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Dashboard Controller
 * 
 * Main dashboard with statistics and traffic visualizations
 */
class Dashboard extends BaseController
{
    protected ClickHouseClient $clickhouse;

    public function __construct()
    {
        $this->clickhouse = new ClickHouseClient();
    }

    /**
     * Main dashboard view
     */
    public function index(): string
    {
        try {
            $data = [
                'title' => 'Dashboard - Forti-Sentinel',
                'stats' => $this->clickhouse->getDashboardStats(),
                'trend' => $this->clickhouse->getTrafficTrend(24),
                'topApps' => $this->clickhouse->getTopApplications(8),
                'topUsers' => $this->clickhouse->getTopUsers(5),
                'recentThreats' => $this->clickhouse->getRecentThreats(10),
            ];
        } catch (\Exception $e) {
            log_message('error', 'ClickHouse Error: ' . $e->getMessage());
            $data = [
                'title' => 'Dashboard - Forti-Sentinel',
                'error' => 'Database connection error. Please check ClickHouse service.',
                'stats' => [],
                'trend' => [],
                'topApps' => [],
                'topUsers' => [],
                'recentThreats' => [],
            ];
        }

        return view('dashboard/index', $data);
    }

    /**
     * API: Get dashboard statistics
     */
    public function apiStats(): ResponseInterface
    {
        try {
            $stats = $this->clickhouse->getDashboardStats();
            return $this->response->setJSON([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * API: Get traffic trend data
     */
    public function apiTrend(): ResponseInterface
    {
        $hours = (int) ($this->request->getGet('hours') ?? 24);
        
        try {
            $trend = $this->clickhouse->getTrafficTrend($hours);
            return $this->response->setJSON([
                'success' => true,
                'data' => $trend
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * API: Get top applications
     */
    public function apiTopApps(): ResponseInterface
    {
        $limit = (int) ($this->request->getGet('limit') ?? 10);
        
        try {
            $apps = $this->clickhouse->getTopApplications($limit);
            return $this->response->setJSON([
                'success' => true,
                'data' => $apps
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * API: Get protocol distribution
     */
    public function apiProtocols(): ResponseInterface
    {
        try {
            $protocols = $this->clickhouse->getProtocolDistribution();
            return $this->response->setJSON([
                'success' => true,
                'data' => $protocols
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
}
