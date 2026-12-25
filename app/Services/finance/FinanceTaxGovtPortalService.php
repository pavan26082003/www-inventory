<?php

namespace App\Services\finance;

/**
 * Official India tax portal links for statutory filing / payment redirects.
 * PHP 7.4.33 compatible.
 */
class FinanceTaxGovtPortalService
{
    /** @var array<string, string> */
    private $portals = array(
        'gst_home' => 'https://www.gst.gov.in/',
        'gst_login' => 'https://services.gst.gov.in/services/login',
        'gst_payment' => 'https://payment.gst.gov.in/payment/',
        'tds_traces' => 'https://www.tdscpc.gov.in/app/login.xhtml',
        'income_tax' => 'https://www.incometax.gov.in/iec/foportal/',
    );

    /** @var array<string, bool> */
    private $filingTabs = array(
        'filing' => true,
        'calendar' => true,
        'payments' => true,
        'tdsTcs' => true,
    );

    /**
     * @return array<string, string>
     */
    public function getPortalCatalog()
    {
        return $this->portals;
    }

    public function tabSupportsGovtFiling($tab)
    {
        return !empty($this->filingTabs[(string) $tab]);
    }

    public function tabDefaultPortal($tab)
    {
        $tab = (string) $tab;
        if ($tab === 'payments') {
            return $this->portals['gst_payment'];
        }
        if ($tab === 'tdsTcs') {
            return $this->portals['tds_traces'];
        }
        if ($tab === 'filing' || $tab === 'calendar') {
            return $this->portals['gst_login'];
        }

        return $this->portals['gst_home'];
    }

    /**
     * @param array<string, mixed> $context
     * @return array{url: string, label: string}
     */
    public function resolvePortal(array $context = array())
    {
        $tab = (string) ($context['tab'] ?? '');
        $taxType = strtolower(trim((string) ($context['tax_type'] ?? '')));
        $filingType = strtoupper(trim((string) ($context['filing_type'] ?? '')));
        $taskName = strtolower(trim((string) ($context['task_name'] ?? '')));

        if ($filingType !== '') {
            if (strpos($filingType, 'GSTR') === 0) {
                return $this->pack('gst_login', 'GST Portal');
            }
            if (strpos($filingType, 'TDS') !== false) {
                return $this->pack('tds_traces', 'TRACES (TDS)');
            }
            if (strpos($filingType, 'TCS') !== false) {
                return $this->pack('tds_traces', 'TRACES (TCS)');
            }
            if (strpos($filingType, 'ITR') !== false || strpos($filingType, 'ADVANCE') !== false) {
                return $this->pack('income_tax', 'Income Tax Portal');
            }
        }

        if ($taskName !== '') {
            if (strpos($taskName, 'gstr') !== false || strpos($taskName, 'gst') !== false) {
                return $this->pack('gst_login', 'GST Portal');
            }
            if (strpos($taskName, 'tds') !== false || strpos($taskName, 'tcs') !== false) {
                return $this->pack('tds_traces', 'TRACES (TDS/TCS)');
            }
            if (strpos($taskName, 'itr') !== false || strpos($taskName, 'income tax') !== false) {
                return $this->pack('income_tax', 'Income Tax Portal');
            }
        }

        if ($taxType === 'gst') {
            if ($tab === 'payments') {
                return $this->pack('gst_payment', 'GST Payment Portal');
            }
            return $this->pack('gst_login', 'GST Portal');
        }
        if ($taxType === 'tds' || $taxType === 'tcs') {
            return $this->pack('tds_traces', 'TRACES (TDS/TCS)');
        }
        if ($taxType === 'income tax' || strpos($taxType, 'income') !== false) {
            return $this->pack('income_tax', 'Income Tax Portal');
        }

        $defaultUrl = $this->tabDefaultPortal($tab);
        $label = 'Government Portal';
        if ($tab === 'payments') {
            $label = 'GST Payment Portal';
        } elseif ($tab === 'tdsTcs') {
            $label = 'TRACES (TDS/TCS)';
        } elseif ($tab === 'filing' || $tab === 'calendar') {
            $label = 'GST Portal';
        }

        return array(
            'url' => $defaultUrl,
            'label' => $label,
        );
    }

    /**
     * @return array{url: string, label: string}
     */
    private function pack($key, $label)
    {
        return array(
            'url' => (string) ($this->portals[$key] ?? $this->portals['gst_home']),
            'label' => $label,
        );
    }
}
