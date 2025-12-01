<?php

namespace App\Controllers;

use App\Libraries\ClickHouseClient;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Websites Controller
 * 
 * Website/Category traffic analysis and reports
 */
class Websites extends BaseController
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
     * Categories overview with pagination
     */
    public function index(): string
    {
        $hours = (int) ($this->request->getGet('hours') ?? 24);
        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $search = trim($this->request->getGet('search') ?? '');
        $offset = ($page - 1) * $perPage;
        
        try {
            $total = $this->clickhouse->getCategoryStatsCount($hours, $search);
            $categories = $this->clickhouse->getCategoryStatsPaginated($hours, $perPage, $offset, $search);
            
            $data = [
                'title' => 'Category Analysis - Forti-Sentinel',
                'categories' => $categories,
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
                'title' => 'Category Analysis - Forti-Sentinel',
                'error' => 'Database connection error.',
                'categories' => [],
                'hours' => $hours,
                'page' => 1,
                'perPage' => $perPage,
                'total' => 0,
                'totalPages' => 0,
                'search' => $search,
            ];
        }

        return view('websites/index', $data);
    }

    /**
     * Top websites by traffic with pagination
     */
    public function sites(): string
    {
        $hours = (int) ($this->request->getGet('hours') ?? 24);
        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $search = trim($this->request->getGet('search') ?? '');
        $offset = ($page - 1) * $perPage;
        
        try {
            $total = $this->clickhouse->getWebsiteStatsCount($hours, $search);
            $websites = $this->clickhouse->getWebsiteStatsPaginated($hours, $perPage, $offset, $search);
            
            $data = [
                'title' => 'Website Traffic - Forti-Sentinel',
                'websites' => $websites,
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
                'title' => 'Website Traffic - Forti-Sentinel',
                'error' => 'Database connection error.',
                'websites' => [],
                'hours' => $hours,
                'page' => 1,
                'perPage' => $perPage,
                'total' => 0,
                'totalPages' => 0,
                'search' => $search,
            ];
        }

        return view('websites/sites', $data);
    }

    /**
     * Category detail view
     */
    public function categoryDetail(string $category = ''): string
    {
        if (empty($category)) {
            $category = $this->request->getGet('category') ?? '';
        }
        $category = urldecode($category);
        $hours = (int) ($this->request->getGet('hours') ?? 24);

        try {
            $data = [
                'title' => "Category: {$category} - Forti-Sentinel",
                'category' => $category,
                'hours' => $hours,
                'websites' => $this->clickhouse->getCategoryWebsites($category, $hours, 100),
                'users' => $this->clickhouse->getCategoryUsers($category, $hours, 50),
            ];
        } catch (\Exception $e) {
            log_message('error', 'ClickHouse Error: ' . $e->getMessage());
            $data = [
                'title' => "Category: {$category} - Forti-Sentinel",
                'category' => $category,
                'hours' => $hours,
                'error' => 'Database connection error.',
                'websites' => [],
                'users' => [],
            ];
        }

        return view('websites/category_detail', $data);
    }

    /**
     * Applications overview with pagination
     */
    public function applications(): string
    {
        $hours = (int) ($this->request->getGet('hours') ?? 24);
        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $search = trim($this->request->getGet('search') ?? '');
        $offset = ($page - 1) * $perPage;
        
        try {
            $total = $this->clickhouse->getApplicationStatsCount($hours, $search);
            $applications = $this->clickhouse->getApplicationStatsPaginated($hours, $perPage, $offset, $search);
            
            $data = [
                'title' => 'Application Analysis - Forti-Sentinel',
                'applications' => $applications,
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
                'title' => 'Application Analysis - Forti-Sentinel',
                'error' => 'Database connection error.',
                'applications' => [],
                'hours' => $hours,
                'page' => 1,
                'perPage' => $perPage,
                'total' => 0,
                'totalPages' => 0,
                'search' => $search,
            ];
        }

        return view('websites/applications', $data);
    }

    /**
     * API: Get category stats with pagination
     */
    public function apiCategories(): ResponseInterface
    {
        $hours = (int) ($this->request->getGet('hours') ?? 24);
        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $search = trim($this->request->getGet('search') ?? '');
        $offset = ($page - 1) * $perPage;

        try {
            $total = $this->clickhouse->getCategoryStatsCount($hours, $search);
            $data = $this->clickhouse->getCategoryStatsPaginated($hours, $perPage, $offset, $search);
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $data,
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
     * API: Get website stats with pagination
     */
    public function apiWebsites(): ResponseInterface
    {
        $hours = (int) ($this->request->getGet('hours') ?? 24);
        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $search = trim($this->request->getGet('search') ?? '');
        $offset = ($page - 1) * $perPage;

        try {
            $total = $this->clickhouse->getWebsiteStatsCount($hours, $search);
            $data = $this->clickhouse->getWebsiteStatsPaginated($hours, $perPage, $offset, $search);
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $data,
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
     * API: Get application stats with pagination
     */
    public function apiApplications(): ResponseInterface
    {
        $hours = (int) ($this->request->getGet('hours') ?? 24);
        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $search = trim($this->request->getGet('search') ?? '');
        $offset = ($page - 1) * $perPage;

        try {
            $total = $this->clickhouse->getApplicationStatsCount($hours, $search);
            $data = $this->clickhouse->getApplicationStatsPaginated($hours, $perPage, $offset, $search);
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $data,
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
     * API: Get users for a specific application (for popup)
     */
    public function apiApplicationUsers(): ResponseInterface
    {
        $appName = urldecode($this->request->getGet('app') ?? '');
        $hours = (int) ($this->request->getGet('hours') ?? 24);

        if (empty($appName)) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'Application name is required'
            ]);
        }

        try {
            $users = $this->clickhouse->getApplicationUsers($appName, $hours);
            
            // Format data for display
            foreach ($users as &$user) {
                $user['total_bytes_formatted'] = $this->formatBytes((int) $user['total_bytes']);
                $user['duration_formatted'] = $this->formatDuration((int) $user['total_duration']);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $users,
                'app' => $appName
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * API: Get users for a specific category (for popup)
     */
    public function apiCategoryUsers(): ResponseInterface
    {
        $category = urldecode($this->request->getGet('category') ?? '');
        $hours = (int) ($this->request->getGet('hours') ?? 24);

        if (empty($category)) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'Category is required'
            ]);
        }

        try {
            $users = $this->clickhouse->getCategoryUsersList($category, $hours);
            
            // Format data for display
            foreach ($users as &$user) {
                $user['total_bytes_formatted'] = $this->formatBytes((int) $user['total_bytes']);
                $user['duration_formatted'] = $this->formatDuration((int) $user['total_duration']);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $users,
                'category' => $category
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * API: Get users for a specific website (for popup)
     */
    public function apiWebsiteUsers(): ResponseInterface
    {
        $hostname = urldecode($this->request->getGet('hostname') ?? '');
        $hours = (int) ($this->request->getGet('hours') ?? 24);

        if (empty($hostname)) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'error' => 'Hostname is required'
            ]);
        }

        try {
            $users = $this->clickhouse->getWebsiteUsers($hostname, $hours);
            
            // Format data for display
            foreach ($users as &$user) {
                $user['total_bytes_formatted'] = $this->formatBytes((int) $user['total_bytes']);
                $user['duration_formatted'] = $this->formatDuration((int) $user['total_duration']);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $users,
                'hostname' => $hostname
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
}
