<?php

namespace App\Models\Sales;

class SalesWorkflowConfig
{
    public static function flowLabels(): array
    {
        return array(
            'lead' => array('New', 'Contacted', 'Qualified', 'Proposal', 'Converted'),
            'deal' => array('Qualification', 'Needs Analysis', 'Proposal', 'Negotiation', 'Closed Won', 'Closed Lost'),
            'quote' => array('Draft', 'Sent', 'Accepted', 'Converted'),
            'order' => array('Draft', 'Confirmed', 'Partial', 'Fulfilled'),
            'invoice' => array('Draft', 'Sent', 'Paid', 'Overdue'),
        );
    }
}
