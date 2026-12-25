<?php

namespace Api\V1\customerSupport;

/**
 * Master-data slices for ticket creation. Reuses TicketService options.
 * PHP 7.4.33 compatible.
 */
class MetadataApiController extends CustomerSupportApiBaseController
{
    public function index()
    {
        return $this->slice('metadata', null);
    }

    public function priorities()
    {
        return $this->slice('metadata.priorities', 'priorities');
    }

    public function products()
    {
        return $this->slice('metadata.products', 'products');
    }

    public function categories()
    {
        $denied = $this->requireAuth('tickets:read');
        if ($denied) {
            return $denied;
        }

        $all = $this->apiService->metadata(is_array($this->auth) ? $this->auth : array());
        $categories = array();
        foreach (isset($all['products']) ? $all['products'] : array() as $product) {
            $type = '';
            if (isset($product['product_type'])) {
                $type = trim((string) $product['product_type']);
            }
            if ($type !== '' && !in_array($type, $categories, true)) {
                $categories[] = $type;
            }
        }

        return $this->finish('metadata.categories', array(
            'success' => true,
            'http' => 200,
            'data' => $categories
        ));
    }

    public function statuses()
    {
        return $this->slice('metadata.statuses', 'statuses');
    }

    /**
     * @param string $action
     * @param string|null $key
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function slice($action, $key)
    {
        $denied = $this->requireAuth('tickets:read');
        if ($denied) {
            return $denied;
        }

        $all = $this->apiService->metadata(is_array($this->auth) ? $this->auth : array());
        $data = $key === null ? $all : (isset($all[$key]) ? $all[$key] : array());

        return $this->finish($action, array(
            'success' => true,
            'http' => 200,
            'data' => $data
        ));
    }
}
