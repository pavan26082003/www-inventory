<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

/**
 * Match inbound participant identity to CRM records without auto-merge.
 */
class CrmCommunicationIdentityResolver
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    /**
     * Preferred order: Contact → Lead → Account contact.
     * Returns 0, 1, or many matches; never silently picks among many.
     *
     * @return array<int,array{entity_type:string,entity_id:int,label:string,email:?string,phone:?string}>
     */
    public function match(array $context, array $identity): array
    {
        $email = strtolower(trim((string) ($identity['email'] ?? '')));
        $phone = preg_replace('/\D+/', '', (string) ($identity['phone'] ?? ''));
        $matches = array();
        $seen = array();

        if ($email !== '' && $this->model->tableExists('sales_contacts')) {
            $b = $this->model->db()->table('sales_contacts');
            $this->model->applyTenant($b, $context);
            $b->where('email', $email)->limit(10);
            foreach ($b->get()->getResultArray() as $c) {
                $key = 'contact:' . (int) $c['id'];
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $matches[] = array(
                    'entity_type' => 'contact',
                    'entity_id' => (int) $c['id'],
                    'label' => (string) ($c['name'] ?? 'Contact'),
                    'email' => (string) ($c['email'] ?? ''),
                    'phone' => (string) ($c['phone'] ?? ($c['whatsapp'] ?? '')),
                );
            }
        }

        if ($phone !== '' && strlen($phone) >= 8 && $this->model->tableExists('sales_contacts')) {
            $b = $this->model->db()->table('sales_contacts');
            $this->model->applyTenant($b, $context);
            $b->groupStart()->like('phone', $phone)->orLike('whatsapp', $phone)->groupEnd()->limit(10);
            foreach ($b->get()->getResultArray() as $c) {
                $key = 'contact:' . (int) $c['id'];
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $matches[] = array(
                    'entity_type' => 'contact',
                    'entity_id' => (int) $c['id'],
                    'label' => (string) ($c['name'] ?? 'Contact'),
                    'email' => (string) ($c['email'] ?? ''),
                    'phone' => (string) ($c['phone'] ?? ''),
                );
            }
        }

        if ($email !== '' && $this->model->tableExists('sales_leads')) {
            $b = $this->model->db()->table('sales_leads');
            $this->model->applyTenant($b, $context);
            $b->where('email', $email)->limit(10);
            foreach ($b->get()->getResultArray() as $l) {
                $key = 'lead:' . (int) $l['id'];
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $matches[] = array(
                    'entity_type' => 'lead',
                    'entity_id' => (int) $l['id'],
                    'label' => (string) (($l['name'] ?? '') . ' / ' . ($l['company_name'] ?? '')),
                    'email' => (string) ($l['email'] ?? ''),
                    'phone' => (string) ($l['phone'] ?? ''),
                );
            }
        }

        if ($phone !== '' && strlen($phone) >= 8 && $this->model->tableExists('sales_leads')) {
            $b = $this->model->db()->table('sales_leads');
            $this->model->applyTenant($b, $context);
            $b->like('phone', $phone)->limit(10);
            foreach ($b->get()->getResultArray() as $l) {
                $key = 'lead:' . (int) $l['id'];
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $matches[] = array(
                    'entity_type' => 'lead',
                    'entity_id' => (int) $l['id'],
                    'label' => (string) (($l['name'] ?? '') . ' / ' . ($l['company_name'] ?? '')),
                    'email' => (string) ($l['email'] ?? ''),
                    'phone' => (string) ($l['phone'] ?? ''),
                );
            }
        }

        return $matches;
    }
}
