<?php

namespace App\Controllers;

use App\Libraries\ClickHouseClient;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Reports Controller
 * 
 * User bandwidth reports and browsing history
 */
class Reports extends BaseController
{
    protected ClickHouseClient $clickhouse;

    public function __construct()
    {
        $this->clickhouse = new ClickHouseClient();
    }

    /**
     * Helper: Format bytes
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    /**
     * Helper: Format duration
     */
    private function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) return '-';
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

    /**
     * User reports main view with pagination
     */
    public function index(): string
    {
        $hours = (int) ($this->request->getGet('hours') ?? 24);
        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $search = trim($this->request->getGet('search') ?? '');
        $offset = ($page - 1) * $perPage;

        try {
            $total = $this->clickhouse->getTopUsersCount($hours, $search);
            $users = $this->clickhouse->getTopUsersPaginated($hours, $perPage, $offset, $search);
            
            $data = [
                'title' => 'User Reports - Forti-Sentinel',
                'topUsers' => $users,
                'hours' => $hours,
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'totalPages' => ceil($total / $perPage),
                'search' => $search,
            ];
        } catch (\Exception $e) {
            log_message('error', 'ClickHouse Error: ' . $e->getMessage());
            $data = [
                'title' => 'User Reports - Forti-Sentinel',
                'error' => 'Database connection error.',
                'topUsers' => [],
                'hours' => $hours,
                'page' => 1,
                'perPage' => $perPage,
                'total' => 0,
                'totalPages' => 0,
                'search' => $search,
            ];
        }

        return view('reports/index', $data);
    }

    /**
     * User detail view - browsing history
     */
    public function userDetail(string $username = ''): string
    {
        if (empty($username)) {
            $username = $this->request->getGet('user') ?? '';
        }

        try {
            $data = [
                'title' => "User: {$username} - Forti-Sentinel",
                'username' => $username,
                'summary' => $username ? $this->clickhouse->getUserSummary($username, 24) : [],
                'history' => $username ? $this->clickhouse->getUserHistory($username, 200) : [],
                'categoryStats' => $username ? $this->clickhouse->getUserCategoryStats($username, 24) : [],
                'appStats' => $username ? $this->clickhouse->getUserAppStats($username, 24) : [],
                'websiteStats' => $username ? $this->clickhouse->getUserWebsites($username, 24, 30) : [],
            ];
        } catch (\Exception $e) {
            log_message('error', 'ClickHouse Error: ' . $e->getMessage());
            $data = [
                'title' => "User: {$username} - Forti-Sentinel",
                'username' => $username,
                'error' => 'Database connection error.',
                'summary' => [],
                'history' => [],
                'categoryStats' => [],
                'appStats' => [],
                'websiteStats' => [],
            ];
        }

        return view('reports/user_detail', $data);
    }

    /**
     * API: Get top users by bandwidth with pagination
     */
    public function apiTopUsers(): ResponseInterface
    {
        $hours = (int) ($this->request->getGet('hours') ?? 24);
        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $search = trim($this->request->getGet('search') ?? '');
        $offset = ($page - 1) * $perPage;

        try {
            $total = $this->clickhouse->getTopUsersCount($hours, $search);
            $users = $this->clickhouse->getTopUsersPaginated($hours, $perPage, $offset, $search);
            
            // Format data
            foreach ($users as &$user) {
                $user['total_bandwidth_formatted'] = $this->formatBytes((int) $user['total_bandwidth']);
                $user['duration_formatted'] = $this->formatDuration((int) $user['total_duration']);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $users,
                'total' => $total,
                'page' => $page,
                'perPage' => $perPage,
                'totalPages' => ceil($total / $perPage)
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * API: Get user browsing history
     */
    public function apiUserHistory(): ResponseInterface
    {
        $username = $this->request->getGet('user') ?? '';
        $limit = (int) ($this->request->getGet('limit') ?? 100);

        if (empty($username)) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'Username is required'
            ]);
        }

        try {
            $history = $this->clickhouse->getUserHistory($username, $limit);
            return $this->response->setJSON([
                'success' => true,
                'data' => $history
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Applications report view
     */
    public function applications(): string
    {
        try {
            $data = [
                'title' => 'Application Reports - Forti-Sentinel',
                'topApps' => $this->clickhouse->getTopApplications(30),
            ];
        } catch (\Exception $e) {
            log_message('error', 'ClickHouse Error: ' . $e->getMessage());
            $data = [
                'title' => 'Application Reports - Forti-Sentinel',
                'error' => 'Database connection error.',
                'topApps' => [],
            ];
        }

        return view('reports/applications', $data);
    }
}
