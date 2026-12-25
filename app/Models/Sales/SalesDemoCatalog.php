<?php

namespace App\Models\Sales;

/**
 * Shared premium demo catalog used by Sales UI pages and API stubs.
 * PHP 7.4 compatible.
 */
class SalesDemoCatalog
{
    public static function owners(): array
    {
        return array(
            array('id' => 1, 'name' => 'Aisha Khan', 'role' => 'Enterprise AE', 'initials' => 'AK', 'tone' => 'blue'),
            array('id' => 2, 'name' => 'Rohan Mehta', 'role' => 'Mid-market AE', 'initials' => 'RM', 'tone' => 'green'),
            array('id' => 3, 'name' => 'Priya Nair', 'role' => 'SMB AE', 'initials' => 'PN', 'tone' => 'purple'),
            array('id' => 4, 'name' => 'Daniel Cole', 'role' => 'Solutions', 'initials' => 'DC', 'tone' => 'orange'),
            array('id' => 5, 'name' => 'Meera Iyer', 'role' => 'Customer Success', 'initials' => 'MI', 'tone' => 'cyan'),
        );
    }

    public static function kpis(): array
    {
        return array(
            array('key' => 'pipeline', 'label' => 'Open pipeline', 'value' => '₹18.4 Cr', 'delta' => '+12.6%', 'up' => true, 'hint' => 'vs last quarter', 'icon' => 'line-chart'),
            array('key' => 'won', 'label' => 'Won this month', 'value' => '₹2.86 Cr', 'delta' => '+8.1%', 'up' => true, 'hint' => '14 deals closed', 'icon' => 'trophy'),
            array('key' => 'leads', 'label' => 'New leads', 'value' => '248', 'delta' => '+18%', 'up' => true, 'hint' => 'last 30 days', 'icon' => 'user-plus'),
            array('key' => 'winrate', 'label' => 'Win rate', 'value' => '31.4%', 'delta' => '+2.2 pts', 'up' => true, 'hint' => 'qualified pipeline', 'icon' => 'target'),
            array('key' => 'cycle', 'label' => 'Sales cycle', 'value' => '28 days', 'delta' => '-3 days', 'up' => true, 'hint' => 'average to close', 'icon' => 'timer'),
            array('key' => 'coverage', 'label' => 'Forecast coverage', 'value' => '3.2x', 'delta' => '+0.4x', 'up' => true, 'hint' => 'quota remaining', 'icon' => 'gauge'),
        );
    }

    public static function leads(): array
    {
        return array(
            self::row('LD-1048', 'Ananya Rao', 'Helios Energy', 'ananya.rao@helios.in', '+91 98765 44120', 'Website', 'New', 'Hot', 86, 'Aisha Khan', '₹42 L', 'Enterprise solar roll-out', 'Mumbai'),
            self::row('LD-1047', 'Vikram Shah', 'Nova Retail', 'vikram.shah@novaretail.com', '+91 98200 11880', 'Webinar', 'Contacted', 'Warm', 74, 'Rohan Mehta', '₹28 L', 'POS + CRM unification', 'Pune'),
            self::row('LD-1046', 'Sofia Martins', 'Apex Logistics', 'sofia.m@apexlog.com', '+971 50 441 2290', 'Partner', 'Qualified', 'Hot', 91, 'Aisha Khan', '₹1.2 Cr', 'Fleet tracking suite', 'Dubai'),
            self::row('LD-1045', 'Arjun Patel', 'Vertex Manufacturing', 'arjun.p@vertexmfg.in', '+91 99440 22110', 'Cold call', 'New', 'Cold', 41, 'Priya Nair', '₹16 L', 'Plant maintenance CRM', 'Chennai'),
            self::row('LD-1044', 'Elena Brooks', 'Orion Health', 'elena.b@orion.health', '+44 20 7946 0991', 'Campaign', 'Proposal', 'Warm', 68, 'Daniel Cole', '₹64 L', 'Patient outreach platform', 'London'),
            self::row('LD-1043', 'Kabir Singh', 'Sage Hotels', 'kabir.singh@sagehotels.com', '+91 98111 33445', 'Referral', 'Contacted', 'Hot', 82, 'Meera Iyer', '₹21 L', 'Guest loyalty CRM', 'Delhi'),
            self::row('LD-1042', 'Naomi Chen', 'Lumina Banks', 'naomi.chen@lumina.bank', '+65 8123 4400', 'Website', 'Qualified', 'Warm', 77, 'Rohan Mehta', '₹95 L', 'Wealth desk enablement', 'Singapore'),
            self::row('LD-1041', 'Rahul Iyer', 'Northwind Foods', 'rahul.iyer@northwind.in', '+91 90000 77661', 'Trade show', 'Converted', 'Hot', 94, 'Priya Nair', '₹12 L', 'Distributor portal', 'Hyderabad'),
            self::row('LD-1040', 'Maya Kapoor', 'Helios Energy', 'maya.k@helios.in', '+91 97654 22001', 'Website', 'New', 'Warm', 58, 'Aisha Khan', '₹9 L', 'Field service add-on', 'Ahmedabad'),
            self::row('LD-1039', 'Omar Farouk', 'Apex Logistics', 'omar.f@apexlog.com', '+971 55 220 1188', 'Inbound', 'Proposal', 'Hot', 88, 'Daniel Cole', '₹54 L', 'Customs workflow', 'Sharjah'),
        );
    }

    public static function contacts(): array
    {
        return array(
            self::row('CT-2201', 'Ananya Rao', 'Helios Energy', 'ananya.rao@helios.in', '+91 98765 44120', 'Decision maker', 'Active', '', 0, 'Aisha Khan', '', 'VP Operations', 'Mumbai'),
            self::row('CT-2200', 'Vikram Shah', 'Nova Retail', 'vikram.shah@novaretail.com', '+91 98200 11880', 'Champion', 'Active', '', 0, 'Rohan Mehta', '', 'CIO', 'Pune'),
            self::row('CT-2199', 'Sofia Martins', 'Apex Logistics', 'sofia.m@apexlog.com', '+971 50 441 2290', 'Economic buyer', 'Active', '', 0, 'Aisha Khan', '', 'COO', 'Dubai'),
            self::row('CT-2198', 'Elena Brooks', 'Orion Health', 'elena.b@orion.health', '+44 20 7946 0991', 'Influencer', 'Active', '', 0, 'Daniel Cole', '', 'Head of Digital', 'London'),
            self::row('CT-2197', 'Kabir Singh', 'Sage Hotels', 'kabir.singh@sagehotels.com', '+91 98111 33445', 'User', 'Active', '', 0, 'Meera Iyer', '', 'GM Revenue', 'Delhi'),
            self::row('CT-2196', 'Naomi Chen', 'Lumina Banks', 'naomi.chen@lumina.bank', '+65 8123 4400', 'Decision maker', 'Active', '', 0, 'Rohan Mehta', '', 'MD Wealth', 'Singapore'),
            self::row('CT-2195', 'Rahul Iyer', 'Northwind Foods', 'rahul.iyer@northwind.in', '+91 90000 77661', 'Champion', 'Inactive', '', 0, 'Priya Nair', '', 'Procurement Head', 'Hyderabad'),
            self::row('CT-2194', 'Maya Kapoor', 'Helios Energy', 'maya.k@helios.in', '+91 97654 22001', 'User', 'Active', '', 0, 'Aisha Khan', '', 'Plant Manager', 'Ahmedabad'),
        );
    }

    public static function accounts(): array
    {
        return array(
            array('id' => 'AC-310', 'name' => 'Helios Energy', 'company' => 'Helios Energy', 'industry' => 'Energy', 'type' => 'Enterprise', 'stage' => 'Customer', 'owner' => 'Aisha Khan', 'amount' => '₹4.2 Cr', 'city' => 'Mumbai', 'employees' => '2,400', 'email' => 'hello@helios.in', 'phone' => '+91 22 4000 1100', 'source' => 'Website', 'subtitle' => 'Renewable energy group'),
            array('id' => 'AC-309', 'name' => 'Nova Retail', 'company' => 'Nova Retail', 'industry' => 'Retail', 'type' => 'Mid-market', 'stage' => 'Customer', 'owner' => 'Rohan Mehta', 'amount' => '₹1.8 Cr', 'city' => 'Pune', 'employees' => '860', 'email' => 'it@novaretail.com', 'phone' => '+91 20 6700 2211', 'source' => 'Webinar', 'subtitle' => 'Omnichannel fashion'),
            array('id' => 'AC-308', 'name' => 'Apex Logistics', 'company' => 'Apex Logistics', 'industry' => 'Logistics', 'type' => 'Enterprise', 'stage' => 'Prospect', 'owner' => 'Aisha Khan', 'amount' => '₹2.6 Cr', 'city' => 'Dubai', 'employees' => '5,100', 'email' => 'sales@apexlog.com', 'phone' => '+971 4 330 4400', 'source' => 'Partner', 'subtitle' => 'GCC freight network'),
            array('id' => 'AC-307', 'name' => 'Orion Health', 'company' => 'Orion Health', 'industry' => 'Healthcare', 'type' => 'Enterprise', 'stage' => 'Prospect', 'owner' => 'Daniel Cole', 'amount' => '₹96 L', 'city' => 'London', 'employees' => '1,200', 'email' => 'partnerships@orion.health', 'phone' => '+44 20 7946 0100', 'source' => 'Campaign', 'subtitle' => 'Hospital group'),
            array('id' => 'AC-306', 'name' => 'Lumina Banks', 'company' => 'Lumina Banks', 'industry' => 'BFSI', 'type' => 'Enterprise', 'stage' => 'Customer', 'owner' => 'Rohan Mehta', 'amount' => '₹3.1 Cr', 'city' => 'Singapore', 'employees' => '3,800', 'email' => 'wealth@lumina.bank', 'phone' => '+65 6221 9000', 'source' => 'Referral', 'subtitle' => 'Private banking'),
            array('id' => 'AC-305', 'name' => 'Sage Hotels', 'company' => 'Sage Hotels', 'industry' => 'Hospitality', 'type' => 'SMB', 'stage' => 'Customer', 'owner' => 'Meera Iyer', 'amount' => '₹42 L', 'city' => 'Delhi', 'employees' => '420', 'email' => 'gm@sagehotels.com', 'phone' => '+91 11 4100 8890', 'source' => 'Referral', 'subtitle' => 'Boutique hotels'),
            array('id' => 'AC-304', 'name' => 'Vertex Manufacturing', 'company' => 'Vertex Manufacturing', 'industry' => 'Manufacturing', 'type' => 'Mid-market', 'stage' => 'Prospect', 'owner' => 'Priya Nair', 'amount' => '₹74 L', 'city' => 'Chennai', 'employees' => '980', 'email' => 'ops@vertexmfg.in', 'phone' => '+91 44 2800 1199', 'source' => 'Cold call', 'subtitle' => 'Precision components'),
            array('id' => 'AC-303', 'name' => 'Northwind Foods', 'company' => 'Northwind Foods', 'industry' => 'FMCG', 'type' => 'SMB', 'stage' => 'Customer', 'owner' => 'Priya Nair', 'amount' => '₹18 L', 'city' => 'Hyderabad', 'employees' => '210', 'email' => 'trade@northwind.in', 'phone' => '+91 40 6700 4411', 'source' => 'Trade show', 'subtitle' => 'Packaged foods'),
        );
    }

    public static function deals(): array
    {
        return array(
            array('id' => 'DL-881', 'name' => 'Helios national rollout', 'company' => 'Helios Energy', 'email' => 'ananya.rao@helios.in', 'phone' => '+91 98765 44120', 'stage' => 'Negotiation', 'owner' => 'Aisha Khan', 'amount' => '₹1.85 Cr', 'prob' => 70, 'close' => '18 Sep', 'source' => 'Expansion', 'city' => 'Mumbai', 'subtitle' => 'Multi-site CRM + field ops'),
            array('id' => 'DL-880', 'name' => 'Nova omnichannel suite', 'company' => 'Nova Retail', 'email' => 'vikram.shah@novaretail.com', 'phone' => '+91 98200 11880', 'stage' => 'Proposal', 'owner' => 'Rohan Mehta', 'amount' => '₹64 L', 'prob' => 55, 'close' => '04 Sep', 'source' => 'Webinar', 'city' => 'Pune', 'subtitle' => 'POS, loyalty, CRM'),
            array('id' => 'DL-879', 'name' => 'Apex fleet control', 'company' => 'Apex Logistics', 'email' => 'sofia.m@apexlog.com', 'phone' => '+971 50 441 2290', 'stage' => 'Needs Analysis', 'owner' => 'Aisha Khan', 'amount' => '₹2.10 Cr', 'prob' => 40, 'close' => '22 Oct', 'source' => 'Partner', 'city' => 'Dubai', 'subtitle' => 'Tracking + customs'),
            array('id' => 'DL-878', 'name' => 'Orion outreach platform', 'company' => 'Orion Health', 'email' => 'elena.b@orion.health', 'phone' => '+44 20 7946 0991', 'stage' => 'Qualification', 'owner' => 'Daniel Cole', 'amount' => '₹96 L', 'prob' => 25, 'close' => '12 Nov', 'source' => 'Campaign', 'city' => 'London', 'subtitle' => 'Patient CRM'),
            array('id' => 'DL-877', 'name' => 'Lumina wealth desk', 'company' => 'Lumina Banks', 'email' => 'naomi.chen@lumina.bank', 'phone' => '+65 8123 4400', 'stage' => 'Negotiation', 'owner' => 'Rohan Mehta', 'amount' => '₹1.40 Cr', 'prob' => 80, 'close' => '29 Aug', 'source' => 'Referral', 'city' => 'Singapore', 'subtitle' => 'Advisor workspace'),
            array('id' => 'DL-876', 'name' => 'Sage loyalty cloud', 'company' => 'Sage Hotels', 'email' => 'kabir.singh@sagehotels.com', 'phone' => '+91 98111 33445', 'stage' => 'Closed Won', 'owner' => 'Meera Iyer', 'amount' => '₹21 L', 'prob' => 100, 'close' => '02 Aug', 'source' => 'Referral', 'city' => 'Delhi', 'subtitle' => 'Guest CRM'),
            array('id' => 'DL-875', 'name' => 'Vertex plant CRM', 'company' => 'Vertex Manufacturing', 'email' => 'arjun.p@vertexmfg.in', 'phone' => '+91 99440 22110', 'stage' => 'Proposal', 'owner' => 'Priya Nair', 'amount' => '₹38 L', 'prob' => 45, 'close' => '16 Sep', 'source' => 'Cold call', 'city' => 'Chennai', 'subtitle' => 'Maintenance + inventory'),
            array('id' => 'DL-874', 'name' => 'Northwind distributor hub', 'company' => 'Northwind Foods', 'email' => 'rahul.iyer@northwind.in', 'phone' => '+91 90000 77661', 'stage' => 'Closed Lost', 'owner' => 'Priya Nair', 'amount' => '₹12 L', 'prob' => 0, 'close' => '28 Jul', 'source' => 'Trade show', 'city' => 'Hyderabad', 'subtitle' => 'Lost to incumbent'),
            array('id' => 'DL-873', 'name' => 'Helios field service', 'company' => 'Helios Energy', 'email' => 'maya.k@helios.in', 'phone' => '+91 97654 22001', 'stage' => 'Qualification', 'owner' => 'Aisha Khan', 'amount' => '₹29 L', 'prob' => 20, 'close' => '30 Oct', 'source' => 'Website', 'city' => 'Ahmedabad', 'subtitle' => 'Add-on module'),
        );
    }

    public static function activities(): array
    {
        return array(
            array('id' => 'ACV-12', 'name' => 'Discovery call — Helios', 'company' => 'Helios Energy', 'type' => 'Call', 'stage' => 'Open', 'owner' => 'Aisha Khan', 'due' => 'Today 4:30 PM', 'amount' => '', 'email' => 'ananya.rao@helios.in', 'phone' => '+91 98765 44120', 'source' => 'Deal', 'city' => 'Mumbai', 'subtitle' => 'Confirm rollout scope'),
            array('id' => 'ACV-11', 'name' => 'Proposal review — Nova', 'company' => 'Nova Retail', 'type' => 'Meeting', 'stage' => 'Open', 'owner' => 'Rohan Mehta', 'due' => 'Tomorrow 11:00 AM', 'amount' => '', 'email' => 'vikram.shah@novaretail.com', 'phone' => '+91 98200 11880', 'source' => 'Deal', 'city' => 'Pune', 'subtitle' => 'Walk commercial terms'),
            array('id' => 'ACV-10', 'name' => 'Send security pack', 'company' => 'Lumina Banks', 'type' => 'Task', 'stage' => 'Overdue', 'owner' => 'Rohan Mehta', 'due' => 'Yesterday', 'amount' => '', 'email' => 'naomi.chen@lumina.bank', 'phone' => '+65 8123 4400', 'source' => 'Deal', 'city' => 'Singapore', 'subtitle' => 'ISO + SOC2 pack'),
            array('id' => 'ACV-09', 'name' => 'Demo — Apex control tower', 'company' => 'Apex Logistics', 'type' => 'Meeting', 'stage' => 'Completed', 'owner' => 'Daniel Cole', 'due' => '12 Aug', 'amount' => '', 'email' => 'sofia.m@apexlog.com', 'phone' => '+971 50 441 2290', 'source' => 'Lead', 'city' => 'Dubai', 'subtitle' => 'Live product demo'),
            array('id' => 'ACV-08', 'name' => 'Follow-up email — Vertex', 'company' => 'Vertex Manufacturing', 'type' => 'Email', 'stage' => 'Open', 'owner' => 'Priya Nair', 'due' => 'Fri 10:00 AM', 'amount' => '', 'email' => 'arjun.p@vertexmfg.in', 'phone' => '+91 99440 22110', 'source' => 'Lead', 'city' => 'Chennai', 'subtitle' => 'Share ROI model'),
            array('id' => 'ACV-07', 'name' => 'QBR — Sage Hotels', 'company' => 'Sage Hotels', 'type' => 'Meeting', 'stage' => 'Open', 'owner' => 'Meera Iyer', 'due' => '02 Sep', 'amount' => '', 'email' => 'kabir.singh@sagehotels.com', 'phone' => '+91 98111 33445', 'source' => 'Account', 'city' => 'Delhi', 'subtitle' => 'Quarterly business review'),
            array('id' => 'ACV-06', 'name' => 'Prepare Helios pricing sheet', 'company' => 'Helios Energy', 'type' => 'Task', 'stage' => 'Open', 'owner' => 'Aisha Khan', 'due' => 'Tomorrow', 'amount' => '', 'email' => 'ananya.rao@helios.in', 'phone' => '+91 98765 44120', 'source' => 'Deal', 'city' => 'Mumbai', 'subtitle' => 'Volume discount table'),
            array('id' => 'ACV-05', 'name' => 'Call — Vertex plant manager', 'company' => 'Vertex Manufacturing', 'type' => 'Call', 'stage' => 'Open', 'owner' => 'Priya Nair', 'due' => 'Thu 3:00 PM', 'amount' => '', 'email' => 'arjun.p@vertexmfg.in', 'phone' => '+91 99440 22110', 'source' => 'Lead', 'city' => 'Chennai', 'subtitle' => 'Qualify budget'),
            array('id' => 'ACV-04', 'name' => 'Upload Lumina security pack', 'company' => 'Lumina Banks', 'type' => 'Task', 'stage' => 'Overdue', 'owner' => 'Rohan Mehta', 'due' => 'Yesterday', 'amount' => '', 'email' => 'naomi.chen@lumina.bank', 'phone' => '+65 8123 4400', 'source' => 'Deal', 'city' => 'Singapore', 'subtitle' => 'Share to data room'),
            array('id' => 'ACV-03', 'name' => 'Kickoff call — Sage', 'company' => 'Sage Hotels', 'type' => 'Call', 'stage' => 'Completed', 'owner' => 'Meera Iyer', 'due' => '04 Aug', 'amount' => '', 'email' => 'kabir.singh@sagehotels.com', 'phone' => '+91 98111 33445', 'source' => 'Order', 'city' => 'Delhi', 'subtitle' => 'Implementation start'),
        );
    }

    public static function campaigns(): array
    {
        return array(
            array('id' => 'CP-44', 'name' => 'Q3 Enterprise outbound', 'company' => 'All accounts', 'stage' => 'Active', 'owner' => 'Aisha Khan', 'amount' => '₹18 L', 'type' => 'Outbound', 'source' => 'Email + LinkedIn', 'city' => 'India', 'email' => '', 'phone' => '', 'subtitle' => '248 leads · 31% MQL'),
            array('id' => 'CP-43', 'name' => 'Retail webinar series', 'company' => 'Nova Retail+', 'stage' => 'Active', 'owner' => 'Rohan Mehta', 'amount' => '₹6.4 L', 'type' => 'Webinar', 'source' => 'Paid + organic', 'city' => 'Pune', 'email' => '', 'phone' => '', 'subtitle' => '1,120 registrants'),
            array('id' => 'CP-42', 'name' => 'GCC partner blast', 'company' => 'Apex network', 'stage' => 'Scheduled', 'owner' => 'Daniel Cole', 'amount' => '₹9.1 L', 'type' => 'Partner', 'source' => 'Channel', 'city' => 'Dubai', 'email' => '', 'phone' => '', 'subtitle' => 'Goes live 01 Sep'),
            array('id' => 'CP-41', 'name' => 'Health systems ABM', 'company' => 'Orion Health', 'stage' => 'Completed', 'owner' => 'Daniel Cole', 'amount' => '₹4.8 L', 'type' => 'ABM', 'source' => 'Direct', 'city' => 'London', 'email' => '', 'phone' => '', 'subtitle' => '12 meetings booked'),
            array('id' => 'CP-40', 'name' => 'FMCG trade show', 'company' => 'Northwind Foods', 'stage' => 'Completed', 'owner' => 'Priya Nair', 'amount' => '₹2.2 L', 'type' => 'Event', 'source' => 'Booth', 'city' => 'Hyderabad', 'email' => '', 'phone' => '', 'subtitle' => '64 badge scans'),
        );
    }

    public static function products(): array
    {
        return array(
            array('id' => 'PR-01', 'name' => 'CRM Professional', 'company' => 'Subscription', 'stage' => 'Active', 'owner' => 'Product', 'amount' => '₹2,499 / user', 'type' => 'SaaS', 'source' => 'Catalog', 'city' => '', 'email' => '', 'phone' => '', 'subtitle' => 'Core sales workspace'),
            array('id' => 'PR-02', 'name' => 'CRM Enterprise', 'company' => 'Subscription', 'stage' => 'Active', 'owner' => 'Product', 'amount' => '₹4,999 / user', 'type' => 'SaaS', 'source' => 'Catalog', 'city' => '', 'email' => '', 'phone' => '', 'subtitle' => 'Advanced automation + analytics'),
            array('id' => 'PR-03', 'name' => 'Field Service add-on', 'company' => 'Module', 'stage' => 'Active', 'owner' => 'Product', 'amount' => '₹1,299 / user', 'type' => 'Add-on', 'source' => 'Catalog', 'city' => '', 'email' => '', 'phone' => '', 'subtitle' => 'Jobs, routes, SLA'),
            array('id' => 'PR-04', 'name' => 'Implementation — Standard', 'company' => 'Services', 'stage' => 'Active', 'owner' => 'Services', 'amount' => '₹4.5 L', 'type' => 'Service', 'source' => 'SOW', 'city' => '', 'email' => '', 'phone' => '', 'subtitle' => '6-week onboarding'),
            array('id' => 'PR-05', 'name' => 'Implementation — Enterprise', 'company' => 'Services', 'stage' => 'Active', 'owner' => 'Services', 'amount' => '₹18 L', 'type' => 'Service', 'source' => 'SOW', 'city' => '', 'email' => '', 'phone' => '', 'subtitle' => '12-week program'),
        );
    }

    public static function quotes(): array
    {
        return array(
            array('id' => 'QT-7721', 'name' => 'QT-7721 · Helios rollout', 'company' => 'Helios Energy', 'stage' => 'Sent', 'owner' => 'Aisha Khan', 'amount' => '₹1.85 Cr', 'email' => 'ananya.rao@helios.in', 'phone' => '+91 98765 44120', 'source' => 'Deal DL-881', 'city' => 'Mumbai', 'subtitle' => 'Valid till 12 Sep · v3'),
            array('id' => 'QT-7718', 'name' => 'QT-7718 · Nova suite', 'company' => 'Nova Retail', 'stage' => 'Draft', 'owner' => 'Rohan Mehta', 'amount' => '₹64 L', 'email' => 'vikram.shah@novaretail.com', 'phone' => '+91 98200 11880', 'source' => 'Deal DL-880', 'city' => 'Pune', 'subtitle' => 'Awaiting legal review'),
            array('id' => 'QT-7712', 'name' => 'QT-7712 · Lumina desk', 'company' => 'Lumina Banks', 'stage' => 'Accepted', 'owner' => 'Rohan Mehta', 'amount' => '₹1.40 Cr', 'email' => 'naomi.chen@lumina.bank', 'phone' => '+65 8123 4400', 'source' => 'Deal DL-877', 'city' => 'Singapore', 'subtitle' => 'Ready for order'),
            array('id' => 'QT-7704', 'name' => 'QT-7704 · Vertex plant', 'company' => 'Vertex Manufacturing', 'stage' => 'Sent', 'owner' => 'Priya Nair', 'amount' => '₹38 L', 'email' => 'arjun.p@vertexmfg.in', 'phone' => '+91 99440 22110', 'source' => 'Deal DL-875', 'city' => 'Chennai', 'subtitle' => 'Follow-up Friday'),
            array('id' => 'QT-7691', 'name' => 'QT-7691 · Sage loyalty', 'company' => 'Sage Hotels', 'stage' => 'Converted', 'owner' => 'Meera Iyer', 'amount' => '₹21 L', 'email' => 'kabir.singh@sagehotels.com', 'phone' => '+91 98111 33445', 'source' => 'Deal DL-876', 'city' => 'Delhi', 'subtitle' => 'Converted to SO-441'),
        );
    }

    public static function orders(): array
    {
        return array(
            array('id' => 'SO-441', 'name' => 'SO-441 · Sage loyalty cloud', 'company' => 'Sage Hotels', 'stage' => 'Fulfilled', 'owner' => 'Meera Iyer', 'amount' => '₹21 L', 'email' => 'kabir.singh@sagehotels.com', 'phone' => '+91 98111 33445', 'source' => 'QT-7691', 'city' => 'Delhi', 'subtitle' => 'Inventory issued'),
            array('id' => 'SO-440', 'name' => 'SO-440 · Lumina wealth desk', 'company' => 'Lumina Banks', 'stage' => 'Confirmed', 'owner' => 'Rohan Mehta', 'amount' => '₹1.40 Cr', 'email' => 'naomi.chen@lumina.bank', 'phone' => '+65 8123 4400', 'source' => 'QT-7712', 'city' => 'Singapore', 'subtitle' => 'Awaiting kickoff'),
            array('id' => 'SO-438', 'name' => 'SO-438 · Northwind portal', 'company' => 'Northwind Foods', 'stage' => 'Draft', 'owner' => 'Priya Nair', 'amount' => '₹12 L', 'email' => 'rahul.iyer@northwind.in', 'phone' => '+91 90000 77661', 'source' => 'Manual', 'city' => 'Hyderabad', 'subtitle' => 'On hold'),
            array('id' => 'SO-436', 'name' => 'SO-436 · Helios licences', 'company' => 'Helios Energy', 'stage' => 'Partial', 'owner' => 'Aisha Khan', 'amount' => '₹48 L', 'email' => 'ananya.rao@helios.in', 'phone' => '+91 98765 44120', 'source' => 'Expansion', 'city' => 'Mumbai', 'subtitle' => '120 / 400 seats live'),
        );
    }

    public static function invoices(): array
    {
        return array(
            array('id' => 'INV-9102', 'name' => 'INV-9102 · Sage Hotels', 'company' => 'Sage Hotels', 'stage' => 'Paid', 'owner' => 'Finance', 'amount' => '₹21 L', 'email' => 'accounts@sagehotels.com', 'phone' => '+91 11 4100 8890', 'source' => 'SO-441', 'city' => 'Delhi', 'subtitle' => 'Paid 04 Aug'),
            array('id' => 'INV-9101', 'name' => 'INV-9101 · Lumina Banks', 'company' => 'Lumina Banks', 'stage' => 'Sent', 'owner' => 'Finance', 'amount' => '₹70 L', 'email' => 'ap@lumina.bank', 'phone' => '+65 6221 9000', 'source' => 'SO-440', 'city' => 'Singapore', 'subtitle' => 'Milestone 1 of 2'),
            array('id' => 'INV-9098', 'name' => 'INV-9098 · Helios Energy', 'company' => 'Helios Energy', 'stage' => 'Overdue', 'owner' => 'Finance', 'amount' => '₹16 L', 'email' => 'ap@helios.in', 'phone' => '+91 22 4000 1100', 'source' => 'SO-436', 'city' => 'Mumbai', 'subtitle' => '7 days overdue'),
            array('id' => 'INV-9094', 'name' => 'INV-9094 · Nova Retail', 'company' => 'Nova Retail', 'stage' => 'Draft', 'owner' => 'Finance', 'amount' => '₹8.4 L', 'email' => 'finance@novaretail.com', 'phone' => '+91 20 6700 2211', 'source' => 'Support', 'city' => 'Pune', 'subtitle' => 'Professional services'),
        );
    }

    public static function followUps(): array
    {
        return array(
            array('id' => 'FU-55', 'name' => 'Helios commercial close', 'company' => 'Helios Energy', 'stage' => 'Due today', 'owner' => 'Aisha Khan', 'amount' => '₹1.85 Cr', 'email' => 'ananya.rao@helios.in', 'phone' => '+91 98765 44120', 'source' => 'Deal', 'city' => 'Mumbai', 'subtitle' => 'Call + WhatsApp reminder'),
            array('id' => 'FU-54', 'name' => 'Nova legal redlines', 'company' => 'Nova Retail', 'stage' => 'Upcoming', 'owner' => 'Rohan Mehta', 'amount' => '₹64 L', 'email' => 'vikram.shah@novaretail.com', 'phone' => '+91 98200 11880', 'source' => 'Quote', 'city' => 'Pune', 'subtitle' => 'Thu 11:00 AM'),
            array('id' => 'FU-53', 'name' => 'Apex partner intro', 'company' => 'Apex Logistics', 'stage' => 'Upcoming', 'owner' => 'Daniel Cole', 'amount' => '₹2.10 Cr', 'email' => 'sofia.m@apexlog.com', 'phone' => '+971 50 441 2290', 'source' => 'Lead', 'city' => 'Dubai', 'subtitle' => 'Next week'),
            array('id' => 'FU-52', 'name' => 'Vertex ROI recap', 'company' => 'Vertex Manufacturing', 'stage' => 'Overdue', 'owner' => 'Priya Nair', 'amount' => '₹38 L', 'email' => 'arjun.p@vertexmfg.in', 'phone' => '+91 99440 22110', 'source' => 'Lead', 'city' => 'Chennai', 'subtitle' => 'Was due Monday'),
            array('id' => 'FU-51', 'name' => 'Sage QBR agenda', 'company' => 'Sage Hotels', 'stage' => 'Done', 'owner' => 'Meera Iyer', 'amount' => '₹21 L', 'email' => 'kabir.singh@sagehotels.com', 'phone' => '+91 98111 33445', 'source' => 'Account', 'city' => 'Delhi', 'subtitle' => 'Completed yesterday'),
        );
    }

    public static function notifications(): array
    {
        return array(
            array('id' => 1, 'title' => 'Deal entering closing stage', 'body' => 'Lumina wealth desk is 80% and due 29 Aug.', 'time' => '12 min ago', 'tone' => 'blue', 'unread' => true),
            array('id' => 2, 'title' => 'Invoice overdue', 'body' => 'INV-9098 Helios Energy is 7 days past due.', 'time' => '1 hr ago', 'tone' => 'orange', 'unread' => true),
            array('id' => 3, 'title' => 'Lead assigned to you', 'body' => 'Ananya Rao · Helios Energy was routed from website.', 'time' => '3 hr ago', 'tone' => 'green', 'unread' => true),
            array('id' => 4, 'title' => 'Quote accepted', 'body' => 'QT-7712 Lumina Banks was accepted.', 'time' => 'Yesterday', 'tone' => 'purple', 'unread' => false),
            array('id' => 5, 'title' => 'Follow-up reminder', 'body' => 'Vertex ROI recap is overdue.', 'time' => 'Yesterday', 'tone' => 'orange', 'unread' => false),
        );
    }

    public static function pipeline(): array
    {
        return array(
            array('stage' => 'Qualification', 'value' => 36, 'amount' => '₹1.25 Cr', 'count' => 18),
            array('stage' => 'Needs Analysis', 'value' => 52, 'amount' => '₹2.10 Cr', 'count' => 11),
            array('stage' => 'Proposal', 'value' => 70, 'amount' => '₹3.42 Cr', 'count' => 9),
            array('stage' => 'Negotiation', 'value' => 88, 'amount' => '₹4.80 Cr', 'count' => 6),
            array('stage' => 'Closed Won', 'value' => 100, 'amount' => '₹2.86 Cr', 'count' => 14),
        );
    }

    public static function revenueTrend(): array
    {
        return array(
            array('label' => 'Mar', 'value' => 42),
            array('label' => 'Apr', 'value' => 55),
            array('label' => 'May', 'value' => 48),
            array('label' => 'Jun', 'value' => 67),
            array('label' => 'Jul', 'value' => 74),
            array('label' => 'Aug', 'value' => 91),
        );
    }

    public static function timeline(): array
    {
        return array(
            array('title' => 'Quote QT-7712 accepted', 'meta' => 'Lumina Banks · Rohan Mehta', 'time' => '2h ago', 'tone' => 'green'),
            array('title' => 'Stage moved to Negotiation', 'meta' => 'Helios national rollout', 'time' => '5h ago', 'tone' => 'blue'),
            array('title' => 'Follow-up completed', 'meta' => 'Sage QBR agenda', 'time' => 'Yesterday', 'tone' => 'purple'),
            array('title' => 'Lead converted to deal', 'meta' => 'Rahul Iyer · Northwind Foods', 'time' => 'Yesterday', 'tone' => 'cyan'),
            array('title' => 'Invoice INV-9098 marked overdue', 'meta' => 'Helios Energy', 'time' => '2 days ago', 'tone' => 'orange'),
        );
    }

    public static function documents(): array
    {
        return array(
            array('id' => 'DOC-21', 'name' => 'Helios MSA v3.pdf', 'company' => 'Helios Energy', 'stage' => 'Shared', 'owner' => 'Aisha Khan', 'amount' => '2.4 MB', 'email' => '', 'phone' => '', 'source' => 'Deal', 'city' => 'Mumbai', 'subtitle' => 'Master service agreement'),
            array('id' => 'DOC-20', 'name' => 'Nova security pack.zip', 'company' => 'Nova Retail', 'stage' => 'Internal', 'owner' => 'Rohan Mehta', 'amount' => '18 MB', 'email' => '', 'phone' => '', 'source' => 'Account', 'city' => 'Pune', 'subtitle' => 'ISO + SOC2'),
            array('id' => 'DOC-19', 'name' => 'Lumina SOW.docx', 'company' => 'Lumina Banks', 'stage' => 'Signed', 'owner' => 'Rohan Mehta', 'amount' => '640 KB', 'email' => '', 'phone' => '', 'source' => 'Quote', 'city' => 'Singapore', 'subtitle' => 'Implementation scope'),
            array('id' => 'DOC-18', 'name' => 'Apex architecture.png', 'company' => 'Apex Logistics', 'stage' => 'Shared', 'owner' => 'Daniel Cole', 'amount' => '1.1 MB', 'email' => '', 'phone' => '', 'source' => 'Lead', 'city' => 'Dubai', 'subtitle' => 'Control tower diagram'),
        );
    }

    public static function tasks(): array
    {
        return self::activitiesByType('Task');
    }

    public static function meetings(): array
    {
        return self::activitiesByType('Meeting');
    }

    public static function calls(): array
    {
        return self::activitiesByType('Call');
    }

    public static function priceBooks(): array
    {
        return array(
            array('id' => 'PB-01', 'name' => 'India list 2026', 'company' => 'INR', 'stage' => 'Active', 'owner' => 'Product', 'amount' => '42 SKUs', 'type' => 'Standard', 'source' => 'Catalog', 'city' => 'India', 'email' => '', 'phone' => '', 'subtitle' => 'Default price book'),
            array('id' => 'PB-02', 'name' => 'Enterprise volume', 'company' => 'INR', 'stage' => 'Active', 'owner' => 'Product', 'amount' => '18 SKUs', 'type' => 'Volume', 'source' => 'Catalog', 'city' => 'Global', 'email' => '', 'phone' => '', 'subtitle' => '100+ seats'),
            array('id' => 'PB-03', 'name' => 'GCC partner', 'company' => 'AED', 'stage' => 'Active', 'owner' => 'Channel', 'amount' => '22 SKUs', 'type' => 'Partner', 'source' => 'Catalog', 'city' => 'Dubai', 'email' => '', 'phone' => '', 'subtitle' => 'Channel discount'),
        );
    }

    public static function purchaseOrders(): array
    {
        return array(
            array('id' => 'PO-118', 'name' => 'PO-118 · Implementation partner', 'company' => 'Northstar SI', 'stage' => 'Issued', 'owner' => 'Procurement', 'amount' => '₹9.4 L', 'email' => 'po@northstar.si', 'phone' => '+91 80 4000 1100', 'source' => 'SO-440', 'city' => 'Bengaluru', 'subtitle' => 'Onsite configuration'),
            array('id' => 'PO-117', 'name' => 'PO-117 · Hardware kiosks', 'company' => 'Vertex Manufacturing', 'stage' => 'Draft', 'owner' => 'Procurement', 'amount' => '₹3.2 L', 'email' => 'ops@vertexmfg.in', 'phone' => '+91 44 2800 1199', 'source' => 'Deal DL-875', 'city' => 'Chennai', 'subtitle' => 'Factory floor tablets'),
            array('id' => 'PO-116', 'name' => 'PO-116 · Data centre seats', 'company' => 'Lumina Banks', 'stage' => 'Received', 'owner' => 'Procurement', 'amount' => '₹1.8 L', 'email' => 'ap@lumina.bank', 'phone' => '+65 6221 9000', 'source' => 'SO-440', 'city' => 'Singapore', 'subtitle' => 'Secure hosting'),
        );
    }

    public static function vendors(): array
    {
        return array(
            array('id' => 'VN-08', 'name' => 'Northstar SI', 'company' => 'Implementation', 'stage' => 'Preferred', 'owner' => 'Procurement', 'amount' => '₹42 L YTD', 'email' => 'hello@northstar.si', 'phone' => '+91 80 4000 1100', 'source' => 'Partner', 'city' => 'Bengaluru', 'subtitle' => 'Certified partner'),
            array('id' => 'VN-07', 'name' => 'Orbit Cloud', 'company' => 'Infrastructure', 'stage' => 'Active', 'owner' => 'IT', 'amount' => '₹18 L YTD', 'email' => 'sales@orbit.cloud', 'phone' => '+65 6112 4400', 'source' => 'Direct', 'city' => 'Singapore', 'subtitle' => 'Hosting'),
            array('id' => 'VN-06', 'name' => 'Bluefinch Legal', 'company' => 'Professional services', 'stage' => 'Active', 'owner' => 'Legal', 'amount' => '₹6 L YTD', 'email' => 'matters@bluefinch.legal', 'phone' => '+44 20 7946 2200', 'source' => 'Referral', 'city' => 'London', 'subtitle' => 'MSA review'),
        );
    }

    public static function cases(): array
    {
        return array(
            array('id' => 'CS-441', 'name' => 'SSO timeout on wealth desk', 'company' => 'Lumina Banks', 'stage' => 'Open', 'owner' => 'Meera Iyer', 'amount' => 'P1', 'email' => 'naomi.chen@lumina.bank', 'phone' => '+65 8123 4400', 'source' => 'Email', 'city' => 'Singapore', 'subtitle' => 'Login loop after MFA'),
            array('id' => 'CS-440', 'name' => 'Invoice PDF missing GSTIN', 'company' => 'Helios Energy', 'stage' => 'Waiting', 'owner' => 'Finance', 'amount' => 'P2', 'email' => 'ap@helios.in', 'phone' => '+91 22 4000 1100', 'source' => 'Portal', 'city' => 'Mumbai', 'subtitle' => 'Template field'),
            array('id' => 'CS-438', 'name' => 'Loyalty points not posting', 'company' => 'Sage Hotels', 'stage' => 'Resolved', 'owner' => 'Meera Iyer', 'amount' => 'P3', 'email' => 'kabir.singh@sagehotels.com', 'phone' => '+91 98111 33445', 'source' => 'Chat', 'city' => 'Delhi', 'subtitle' => 'Night audit job'),
        );
    }

    public static function solutions(): array
    {
        return array(
            array('id' => 'SOL-12', 'name' => 'Reset MFA for wealth users', 'company' => 'Knowledge base', 'stage' => 'Published', 'owner' => 'Support', 'amount' => '', 'email' => '', 'phone' => '', 'source' => 'Cases', 'city' => '', 'subtitle' => 'Step-by-step for admins'),
            array('id' => 'SOL-11', 'name' => 'GST invoice template map', 'company' => 'Knowledge base', 'stage' => 'Published', 'owner' => 'Finance', 'amount' => '', 'email' => '', 'phone' => '', 'source' => 'Invoices', 'city' => '', 'subtitle' => 'India GST fields'),
            array('id' => 'SOL-10', 'name' => 'Loyalty night-audit checklist', 'company' => 'Knowledge base', 'stage' => 'Draft', 'owner' => 'Success', 'amount' => '', 'email' => '', 'phone' => '', 'source' => 'Hotels', 'city' => '', 'subtitle' => 'Sage Hotels playbook'),
        );
    }

    public static function salesInbox(): array
    {
        return array(
            array('id' => 'IN-90', 'name' => 'Re: Helios rollout commercials', 'company' => 'Helios Energy', 'stage' => 'Unread', 'owner' => 'Aisha Khan', 'amount' => '', 'email' => 'ananya.rao@helios.in', 'phone' => '', 'source' => 'Inbox', 'city' => 'Mumbai', 'subtitle' => 'Need revised payment terms'),
            array('id' => 'IN-89', 'name' => 'Nova legal redlines', 'company' => 'Nova Retail', 'stage' => 'Open', 'owner' => 'Rohan Mehta', 'amount' => '', 'email' => 'legal@novaretail.com', 'phone' => '', 'source' => 'Inbox', 'city' => 'Pune', 'subtitle' => 'MSA clause 12'),
            array('id' => 'IN-88', 'name' => 'Apex demo recap', 'company' => 'Apex Logistics', 'stage' => 'Done', 'owner' => 'Daniel Cole', 'amount' => '', 'email' => 'sofia.m@apexlog.com', 'phone' => '', 'source' => 'Inbox', 'city' => 'Dubai', 'subtitle' => 'Thanks + next steps'),
        );
    }

    public static function social(): array
    {
        return array(
            array('id' => 'SOC-04', 'name' => 'LinkedIn · Helios Energy mention', 'company' => 'Helios Energy', 'stage' => 'Lead', 'owner' => 'Aisha Khan', 'amount' => '', 'email' => '', 'phone' => '', 'source' => 'LinkedIn', 'city' => '', 'subtitle' => 'Comment on solar CRM post'),
            array('id' => 'SOC-03', 'name' => 'X · Nova Retail campaign', 'company' => 'Nova Retail', 'stage' => 'Engaged', 'owner' => 'Rohan Mehta', 'amount' => '', 'email' => '', 'phone' => '', 'source' => 'X', 'city' => '', 'subtitle' => 'Webinar RSVP spike'),
            array('id' => 'SOC-02', 'name' => 'Facebook lead ad', 'company' => 'Sage Hotels', 'stage' => 'New', 'owner' => 'Meera Iyer', 'amount' => '', 'email' => '', 'phone' => '', 'source' => 'Facebook', 'city' => '', 'subtitle' => 'Guest CRM form'),
        );
    }

    public static function visits(): array
    {
        return array(
            array('id' => 'VS-31', 'name' => 'helios.in/pricing', 'company' => 'Helios Energy', 'stage' => 'Hot', 'owner' => 'Aisha Khan', 'amount' => '6 pages', 'email' => 'ananya.rao@helios.in', 'phone' => '', 'source' => 'Website', 'city' => 'Mumbai', 'subtitle' => '12 min session'),
            array('id' => 'VS-30', 'name' => 'novaretail.com/omnichannel', 'company' => 'Nova Retail', 'stage' => 'Warm', 'owner' => 'Rohan Mehta', 'amount' => '3 pages', 'email' => 'vikram.shah@novaretail.com', 'phone' => '', 'source' => 'Website', 'city' => 'Pune', 'subtitle' => 'Returned visitor'),
            array('id' => 'VS-29', 'name' => 'lumina.bank/wealth', 'company' => 'Lumina Banks', 'stage' => 'New', 'owner' => 'Rohan Mehta', 'amount' => '2 pages', 'email' => 'naomi.chen@lumina.bank', 'phone' => '', 'source' => 'Website', 'city' => 'Singapore', 'subtitle' => 'From quote email'),
        );
    }

    public static function projects(): array
    {
        return array(
            array('id' => 'PJ-07', 'name' => 'Helios national rollout', 'company' => 'Helios Energy', 'stage' => 'In progress', 'owner' => 'Aisha Khan', 'amount' => '68%', 'email' => '', 'phone' => '', 'source' => 'Deal DL-881', 'city' => 'Mumbai', 'subtitle' => '12 of 18 milestones'),
            array('id' => 'PJ-06', 'name' => 'Lumina wealth desk', 'company' => 'Lumina Banks', 'stage' => 'Kickoff', 'owner' => 'Rohan Mehta', 'amount' => '12%', 'email' => '', 'phone' => '', 'source' => 'SO-440', 'city' => 'Singapore', 'subtitle' => 'Security review'),
            array('id' => 'PJ-05', 'name' => 'Sage loyalty cloud', 'company' => 'Sage Hotels', 'stage' => 'Done', 'owner' => 'Meera Iyer', 'amount' => '100%', 'email' => '', 'phone' => '', 'source' => 'SO-441', 'city' => 'Delhi', 'subtitle' => 'Handed to success'),
        );
    }

    public static function setupGroups(): array
    {
        return array(
            array('title' => 'General', 'items' => array('Personal Settings', 'Users', 'Company Settings', 'Calendar Booking', 'Motivator')),
            array('title' => 'Security Control', 'items' => array('Profiles', 'Roles and Sharing', 'Mail Add-on Users', 'Compliance Settings', 'Territory Management', 'Trusted Domain', 'Support Access', 'Single Sign-On (SAML)', 'Security Policies', 'Active Directory Sync', 'Login History', 'Audit Log')),
            array('title' => 'Channels', 'items' => array('Email', 'Telephony', 'Business Messaging', 'Notification SMS', 'Webforms', 'Social', 'Chat', 'Portals')),
            array('title' => 'Customization', 'items' => array('Modules and Fields', 'Pipelines', 'Wizards', 'Kiosk Studio', 'Canvas', 'Customize Home page', 'Translations', 'Templates', 'Teamspace')),
            array('title' => 'Automation', 'items' => array('Workflow Rules', 'Actions', 'Schedules', 'Assignment', 'Case Escalation Rules', 'Scoring Rules', 'Cadences')),
            array('title' => 'Process Management', 'items' => array('Blueprint', 'Approval Processes', 'Review Processes')),
            array('title' => 'Experience Center', 'items' => array('Signals', 'Command Center', 'Segmentation')),
            array('title' => 'Data Administration', 'items' => array('Import', 'Export', 'Data Backup')),
            array('title' => 'Developer Hub', 'items' => array('APIs and SDKs', 'Connections', 'Variables')),
            array('title' => 'Zia', 'items' => array('Data Enrichment', 'Prediction', 'Recommendation')),
        );
    }

    private static function activitiesByType($type): array
    {
        $out = array();
        foreach (self::activities() as $row) {
            if (strcasecmp((string) ($row['type'] ?? ''), $type) === 0) {
                $out[] = $row;
            }
        }
        return $out;
    }

    private static function row($id, $name, $company, $email, $phone, $source, $stage, $temp, $score, $owner, $amount, $subtitle, $city): array
    {
        return array(
            'id' => $id,
            'name' => $name,
            'company' => $company,
            'email' => $email,
            'phone' => $phone,
            'source' => $source,
            'stage' => $stage,
            'temp' => $temp,
            'score' => $score,
            'owner' => $owner,
            'amount' => $amount,
            'subtitle' => $subtitle,
            'city' => $city,
        );
    }
}
