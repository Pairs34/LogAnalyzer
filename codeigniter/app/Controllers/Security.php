<?php

namespace App\Controllers;

use App\Libraries\ClickHouseClient;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Security Controller
 * 
 * UTM events, threats, and blocked traffic
 */
class Security extends BaseController
{
    protected ClickHouseClient $clickhouse;
    protected int $defaultPerPage = 20;

    public function __construct()
    {
        $this->clickhouse = new ClickHouseClient();
    }

    /**
     * Security events main view with pagination and filtering
     */
    public function index(): string
    {
        // Filters
        $filters = [
            'severity' => $this->request->getGet('severity'),
            'action' => $this->request->getGet('action'),
            'src_ip' => $this->request->getGet('src_ip'),
            'user' => $this->request->getGet('user'),
            'search' => $this->request->getGet('search'),
        ];
        $filters = array_filter($filters);
        
        // Pagination
        $perPage = (int) ($this->request->getGet('per_page') ?? $this->defaultPerPage);
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $offset = ($page - 1) * $perPage;

        try {
            $totalCount = $this->clickhouse->getThreatsCount($filters);
            $threats = $this->clickhouse->getThreatsPaginated($filters, $perPage, $offset);
            $totalPages = max(1, ceil($totalCount / $perPage));
            
            $data = [
                'title' => 'Security Events - Forti-Sentinel',
                'threats' => $threats,
                'severityStats' => $this->clickhouse->getSeverityDistribution(),
                'filters' => $filters,
                'total' => $totalCount,
                'page' => $page,
                'perPage' => $perPage,
                'totalPages' => $totalPages,
            ];
        } catch (\Exception $e) {
            log_message('error', 'ClickHouse Error: ' . $e->getMessage());
            $data = [
                'title' => 'Security Events - Forti-Sentinel',
                'error' => 'Database connection error.',
                'threats' => [],
                'severityStats' => [],
                'filters' => $filters,
                'total' => 0,
                'page' => 1,
                'perPage' => $perPage,
                'totalPages' => 1,
            ];
        }

        return view('security/index', $data);
    }

    /**
     * API: Get recent threats
     */
    public function apiThreats(): ResponseInterface
    {
        $limit = (int) ($this->request->getGet('limit') ?? 50);

        try {
            $threats = $this->clickhouse->getRecentThreats($limit);
            return $this->response->setJSON([
                'success' => true,
                'data' => $threats
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * API: Get severity distribution
     */
    public function apiSeverity(): ResponseInterface
    {
        $hours = (int) ($this->request->getGet('hours') ?? 24);

        try {
            $severity = $this->clickhouse->getSeverityDistribution($hours);
            return $this->response->setJSON([
                'success' => true,
                'data' => $severity
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Blocked traffic view with pagination and raw log details
     */
    public function blocked(): string
    {
        // Filters
        $filters = [
            'action' => $this->request->getGet('action'),
            'src_ip' => $this->request->getGet('src_ip'),
            'user' => $this->request->getGet('user'),
            'service' => $this->request->getGet('service'),
            'search' => $this->request->getGet('search'),
        ];
        $filters = array_filter($filters);
        
        // Pagination
        $perPage = (int) ($this->request->getGet('per_page') ?? $this->defaultPerPage);
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $offset = ($page - 1) * $perPage;

        try {
            $totalCount = $this->clickhouse->getBlockedLogsCount($filters);
            $blockedLogs = $this->clickhouse->getBlockedLogsPaginated($filters, $perPage, $offset);
            $totalPages = max(1, ceil($totalCount / $perPage));
            
            $data = [
                'title' => 'Blocked Traffic - Forti-Sentinel',
                'blockedLogs' => $blockedLogs,
                'filters' => $filters,
                'total' => $totalCount,
                'page' => $page,
                'perPage' => $perPage,
                'totalPages' => $totalPages,
            ];
        } catch (\Exception $e) {
            log_message('error', 'ClickHouse Error: ' . $e->getMessage());
            $data = [
                'title' => 'Blocked Traffic - Forti-Sentinel',
                'error' => 'Database connection error.',
                'blockedLogs' => [],
                'filters' => $filters,
                'total' => 0,
                'page' => 1,
                'perPage' => $perPage,
                'totalPages' => 1,
            ];
        }

        return view('security/blocked', $data);
    }
}
