<?php

namespace App\User\Controllers\Search;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;

class SearchController extends Controller
{
    public function __construct(
        private ServiceFactory $serviceFactory
    ) {
    }

    public function ajaxSearch()
    {
        $query = trim((string)($_GET['q'] ?? ''));
        $types = trim((string)($_GET['types'] ?? ''));

        if ($query === '') {
            return $this->json([
                'query' => '',
                'count' => 0,
                'results' => [],
                'groups' => [],
            ]);
        }

        $params = [
            'q' => $query,
        ];

        if ($types !== '') {
            $params['types'] = $types;
        }

        $response = $this->serviceFactory->getApiClient()->where('/search', $params);

        if (!$response['success']) {
            return $this->json([
                'query' => $query,
                'count' => 0,
                'results' => [],
                'groups' => [],
                'error' => $response['error'] ?? 'search_failed',
            ], 502);
        }

        $data = $response['data'] ?? [];

        return $this->json([
            'query' => $data['query'] ?? $query,
            'count' => $data['count'] ?? 0,
            'results' => $data['results'] ?? [],
            'groups' => $data['groups'] ?? [],
        ]);
    }
}
