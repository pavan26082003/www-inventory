<?php

namespace App\Services\CustomerSupport;

/**
 * Real Customer Support email events.
 * connected=true is the only event whose existing sender may use a template.
 * Cataloging an event does not enable delivery.
 *
 * PHP 7.4 compatible.
 */
class EmailTemplateCatalog
{
    public static function categories()
    {
        return array(
            'ticket_notifications' => 'Ticket Notifications',
            'customer_communications' => 'Customer Communications',
            'csat_feedback' => 'CSAT & Feedback',
            'internal_notifications' => 'Internal Notifications'
        );
    }

    public static function events()
    {
        return array(
            array('key' => 'ticket.created', 'label' => 'Ticket Acknowledgement', 'category' => 'customer_communications', 'audience' => 'customer', 'connected' => true, 'note' => 'Sends only when mailbox acknowledgement is already enabled and this template is the published default.'),
            array('key' => 'agent.public_reply', 'label' => 'Agent Public Reply', 'category' => 'customer_communications', 'audience' => 'customer', 'connected' => false, 'note' => 'Existing public replies still use their current composer. This template is not connected yet.'),
            array('key' => 'csat.survey', 'label' => 'CSAT Survey Invitation', 'category' => 'csat_feedback', 'audience' => 'customer', 'connected' => false, 'note' => 'Survey emails still use the existing CSAT delivery path. Rating links are not replaced.'),
            array('key' => 'ticket.assigned', 'label' => 'Ticket Assigned', 'category' => 'internal_notifications', 'audience' => 'internal', 'connected' => false, 'note' => 'Not connected. In-app notification behavior is unchanged.'),
            array('key' => 'ticket.reassigned', 'label' => 'Ticket Reassigned', 'category' => 'internal_notifications', 'audience' => 'internal', 'connected' => false, 'note' => 'Not connected. In-app notification behavior is unchanged.'),
            array('key' => 'customer.replied', 'label' => 'Customer Replied', 'category' => 'internal_notifications', 'audience' => 'internal', 'connected' => false, 'note' => 'Not connected. Does not add a new email.'),
            array('key' => 'employee.mentioned', 'label' => 'Employee Mentioned', 'category' => 'internal_notifications', 'audience' => 'internal', 'connected' => false, 'note' => 'Not connected. Mention delivery is unchanged.'),
            array('key' => 'sla.at_risk', 'label' => 'SLA At Risk', 'category' => 'internal_notifications', 'audience' => 'internal', 'connected' => false, 'note' => 'Not connected. SLA alert timing is unchanged.'),
            array('key' => 'sla.breached', 'label' => 'SLA Breached', 'category' => 'internal_notifications', 'audience' => 'internal', 'connected' => false, 'note' => 'Not connected. SLA alert timing is unchanged.'),
            array('key' => 'sla.escalated', 'label' => 'SLA Escalated', 'category' => 'internal_notifications', 'audience' => 'internal', 'connected' => false, 'note' => 'Not connected. SLA alert timing is unchanged.'),
            array('key' => 'kb.review_requested', 'label' => 'KB Review Requested', 'category' => 'internal_notifications', 'audience' => 'internal', 'connected' => false, 'note' => 'Not connected. Knowledge Base review mail is unchanged.'),
            array('key' => 'automation.failed', 'label' => 'Automation Failed', 'category' => 'internal_notifications', 'audience' => 'internal', 'connected' => false, 'note' => 'Not connected. Automation notifications are unchanged.'),
            array('key' => 'automation.notification', 'label' => 'Automation Notification', 'category' => 'internal_notifications', 'audience' => 'internal', 'connected' => false, 'note' => 'Not connected. Automation notifications are unchanged.'),
            array('key' => 'ticket.resolved', 'label' => 'Ticket Resolved', 'category' => 'ticket_notifications', 'audience' => 'customer', 'connected' => false, 'note' => 'Draft category only. Resolving a ticket does not send this template.'),
            array('key' => 'ticket.reopened', 'label' => 'Ticket Reopened', 'category' => 'ticket_notifications', 'audience' => 'customer', 'connected' => false, 'note' => 'Draft category only. Reopening a ticket does not send this template.')
        );
    }

    public static function find($eventKey)
    {
        foreach (self::events() as $event) {
            if ($event['key'] === $eventKey) {
                return $event;
            }
        }
        return null;
    }

    public static function fieldsForAudience($audience)
    {
        $customer = array(
            'customer_name' => 'Customer Name',
            'customer_email' => 'Customer Email',
            'company_name' => 'Company Name',
            'customer_portal_link' => 'Customer Portal Link'
        );
        $ticket = array(
            'ticket_number' => 'Ticket Number',
            'ticket_subject' => 'Ticket Subject',
            'ticket_status' => 'Ticket Status',
            'ticket_priority' => 'Ticket Priority',
            'ticket_details' => 'Ticket Details',
            'ticket_link' => 'View Ticket Link'
        );
        $support = array(
            'assigned_agent' => 'Assigned Agent',
            'support_team' => 'Support Team',
            'support_email' => 'Support Email'
        );
        $brand = array(
            'brand_name' => 'Brand Name',
            'brand_logo' => 'Brand Logo',
            'company_website' => 'Company Website',
            'brand_primary_color' => 'Brand Primary Color'
        );
        $dates = array(
            'current_date' => 'Current Date',
            'ticket_created_date' => 'Ticket Created Date',
            'ticket_resolved_date' => 'Ticket Resolved Date'
        );

        if ($audience === 'internal') {
            return array(
                'Ticket Information' => $ticket,
                'Agent & Team Information' => $support,
                'Brand / Company' => $brand,
                'Date & Time' => $dates
            );
        }

        return array(
            'Customer Information' => $customer,
            'Ticket Information' => $ticket,
            'Agent & Team Information' => $support,
            'Brand / Company' => $brand,
            'Date & Time' => $dates
        );
    }
}
