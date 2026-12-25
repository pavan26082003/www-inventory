<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\SavedViewModel;

/**
 * Build 12 Saved Views — persists filter definitions only.
 * Authorization remains enforced by existing ticket scope.
 * PHP 7.4.33 compatible.
 */
class SavedViewService
{
    /** @var SavedViewModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SavedViewModel();
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    public function listTicketViews($personId = null)
    {
        $rows = $this->model->listViews('tickets', $personId);
        $views = array();
        foreach ($rows as $row) {
            $views[] = $this->normalizeView($row);
        }
        return $views;
    }

    public function getView($viewId)
    {
        $row = $this->model->getView($viewId);
        return $row ? $this->normalizeView($row) : null;
    }

    public function saveTicketView(array $data, $personId = null)
    {
        $payload = array(
            'id' => isset($data['id']) ? (int) $data['id'] : 0,
            'page_key' => 'tickets',
            'view_name' => isset($data['view_name']) ? $data['view_name'] : '',
            'visibility' => isset($data['visibility']) ? $data['visibility'] : 'PRIVATE',
            'is_default' => !empty($data['is_default']) ? 1 : 0,
            'filters_json' => isset($data['filters']) ? $data['filters'] : array(),
            'sort_json' => isset($data['sort']) ? $data['sort'] : array(
                'field' => 'updated_at',
                'direction' => 'DESC'
            )
        );

        return $this->model->saveView($payload, $personId);
    }

    public function deleteView($viewId)
    {
        return $this->model->deleteView($viewId);
    }

    public function seedSystemViews($personId = null)
    {
        $existing = $this->listTicketViews($personId);
        if (!empty($existing)) {
            return 0;
        }

        $seeds = array(
            array(
                'view_name' => 'My Open Tickets',
                'visibility' => 'SHARED',
                'filters' => array('status' => 'Open', 'agent' => 'me')
            ),
            array(
                'view_name' => 'Unassigned',
                'visibility' => 'SHARED',
                'filters' => array('agent' => 'unassigned')
            ),
            array(
                'view_name' => 'High Priority',
                'visibility' => 'SHARED',
                'filters' => array('priority' => 'High')
            ),
            array(
                'view_name' => 'Waiting on Customer',
                'visibility' => 'SHARED',
                'filters' => array('status' => 'Pending Customer')
            )
        );

        $created = 0;
        foreach ($seeds as $seed) {
            $this->saveTicketView($seed, $personId);
            $created++;
        }
        return $created;
    }

    protected function normalizeView(array $row)
    {
        $filters = array();
        if (!empty($row['filters_json'])) {
            $decoded = json_decode((string) $row['filters_json'], true);
            if (is_array($decoded)) {
                $filters = $decoded;
            }
        }

        $sort = array('field' => 'updated_at', 'direction' => 'DESC');
        if (!empty($row['sort_json'])) {
            $decodedSort = json_decode((string) $row['sort_json'], true);
            if (is_array($decodedSort)) {
                $sort = $decodedSort;
            }
        }

        return array(
            'id' => (int) $row['id'],
            'view_name' => isset($row['view_name']) ? (string) $row['view_name'] : '',
            'visibility' => !empty($row['layout_key']) ? (string) $row['layout_key'] : 'SHARED',
            'is_default' => !empty($row['is_default']) ? 1 : 0,
            'filters' => $filters,
            'sort' => $sort,
            'person_id' => isset($row['person_id']) ? $row['person_id'] : null
        );
    }
}
