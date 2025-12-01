<?php

namespace App\Controllers;

use App\Libraries\ClickHouseClient;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Logs Controller
 * 
 * Raw log viewer with filtering and search
 */
class Logs extends BaseController
{
    protected ClickHouseClient $clickhouse;
    protected int $defaultPerPage = 20;

    public function __construct()
    {
        $this->clickhouse = new ClickHouseClient();
    }

    /**
     * Logs viewer main page
     */
    public function index(): string
    {
        $filters = [
            'log_type' => $this->request->getGet('log_type'),
            'subtype' => $this->request->getGet('subtype'),
            'src_ip' => $this->request->getGet('src_ip'),
            'user' => $this->request->getGet('user'),
            'action' => $this->request->getGet('action'),
            'service' => $this->request->getGet('service'),
            'start_date' => $this->request->getGet('start_date'),
            'end_date' => $this->request->getGet('end_date'),
        ];

        // Remove empty filters
        $filters = array_filter($filters);
        
        // Full-text search
        $searchQuery = trim($this->request->getGet('q') ?? '');
        
        // Pagination
        $perPage = (int) ($this->request->getGet('per_page') ?? $this->defaultPerPage);
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $offset = ($page - 1) * $perPage;

        try {
            // Use search or filters
            if (!empty($searchQuery)) {
                $totalCount = $this->clickhouse->searchLogsCount($searchQuery);
                $logs = $this->clickhouse->searchLogs($searchQuery, $perPage, $offset);
            } else {
                $totalCount = $this->clickhouse->getLogsCount($filters);
                $logs = $this->clickhouse->getLogs($filters, $perPage, $offset);
            }
            
            $totalPages = max(1, ceil($totalCount / $perPage));
            
            $data = [
                'title' => 'Log Explorer - Forti-Sentinel',
                'logs' => $logs,
                'filters' => $filters,
                'searchQuery' => $searchQuery,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'total_count' => $totalCount,
                    'per_page' => $perPage,
                    'offset' => $offset,
                    'has_prev' => $page > 1,
                    'has_next' => $page < $totalPages,
                ],
            ];
        } catch (\Exception $e) {
            log_message('error', 'ClickHouse Error: ' . $e->getMessage());
            $data = [
                'title' => 'Log Explorer - Forti-Sentinel',
                'error' => 'Database connection error.',
                'logs' => [],
                'filters' => $filters,
                'searchQuery' => $searchQuery ?? '',
                'pagination' => [
                    'current_page' => 1,
                    'total_pages' => 1,
                    'total_count' => 0,
                    'per_page' => $perPage,
                ],
            ];
        }

        return view('logs/index', $data);
    }

    /**
     * API: Get logs with filters
     */
    public function apiLogs(): ResponseInterface
    {
        $filters = [
            'log_type' => $this->request->getGet('log_type'),
            'src_ip' => $this->request->getGet('src_ip'),
            'user' => $this->request->getGet('user'),
            'action' => $this->request->getGet('action'),
            'service' => $this->request->getGet('service'),
            'start_date' => $this->request->getGet('start_date'),
            'end_date' => $this->request->getGet('end_date'),
        ];

        $filters = array_filter($filters);
        $limit = min(500, (int) ($this->request->getGet('limit') ?? 100));
        $offset = (int) ($this->request->getGet('offset') ?? 0);

        try {
            $logs = $this->clickhouse->getLogs($filters, $limit, $offset);
            $total = $this->clickhouse->getLogsCount($filters);
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $logs,
                'count' => count($logs),
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
}
