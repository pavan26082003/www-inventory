<?php

namespace App\Services\Finance\Tax;

use App\Models\Finance\FinanceStore;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Money;

class TaxService
{
    /** @var FinanceStore */
    protected $store;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
    }

    public function rates($companyId, $onDate = '')
    {
        $onDate = $onDate !== '' ? $onDate : date('Y-m-d');
        return $this->store->all(
            'SELECT * FROM fin_tax_rates WHERE company_id = ? AND status = ? AND effective_from <= ? AND (effective_to IS NULL OR effective_to >= ?) ORDER BY igst_percent ASC, name ASC',
            'isss',
            array((int) $companyId, 'active', $onDate, $onDate)
        );
    }

    public function rate($companyId, $rateId, $onDate)
    {
        $row = $this->store->one(
            'SELECT * FROM fin_tax_rates WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array((int) $companyId, (int) $rateId)
        );
        if (!$row || (string) $row['status'] !== 'active') {
            throw new FinanceException('Select a tax rate that is configured for this company.');
        }
        if ((string) $row['effective_from'] > $onDate || ($row['effective_to'] && (string) $row['effective_to'] < $onDate)) {
            throw new FinanceException('The selected tax rate is not effective on this date.');
        }
        return $row;
    }

    /**
     * @return array{taxable:string,cgst:string,sgst:string,igst:string,cess:string,total_tax:string,supply:string}
     */
    public function compute($taxableOrGross, array $rate, $companyState, $placeOfSupply, $inclusive = false)
    {
        $intra = $this->isIntrastate($companyState, $placeOfSupply);
        $cgstPct = (string) $rate['cgst_percent'];
        $sgstPct = (string) $rate['sgst_percent'];
        $igstPct = (string) $rate['igst_percent'];
        $cessPct = (string) $rate['cess_percent'];
        $grossRate = $intra ? Money::add(Money::add($cgstPct, $sgstPct), $cessPct) : Money::add($igstPct, $cessPct);
        $amount = Money::norm($taxableOrGross);
        if ($inclusive && Money::cmp($grossRate, '0') > 0) {
            $taxable = Money::div(Money::mul($amount, '100', 6), Money::add('100', $grossRate));
        } else {
            $taxable = $amount;
        }
        if ($intra) {
            $cgst = Money::percent($taxable, $cgstPct);
            $sgst = Money::percent($taxable, $sgstPct);
            $igst = '0.00';
        } else {
            $cgst = '0.00';
            $sgst = '0.00';
            $igst = Money::percent($taxable, $igstPct);
        }
        $cess = Money::percent($taxable, $cessPct);
        $total = Money::add(Money::add(Money::add($cgst, $sgst), $igst), $cess);
        return array(
            'taxable' => $taxable,
            'cgst' => $cgst,
            'sgst' => $sgst,
            'igst' => $igst,
            'cess' => $cess,
            'total_tax' => $total,
            'supply' => $intra ? 'intra' : 'inter',
        );
    }

    public function isIntrastate($companyState, $placeOfSupply)
    {
        $companyState = strtoupper(trim((string) $companyState));
        $place = strtoupper(trim((string) $placeOfSupply));
        if ($place === '' || $companyState === '') {
            return true;
        }
        return $companyState === $place;
    }

    public function saveRate(array $context, array $input, $id = 0)
    {
        $companyId = (int) $context['company_id'];
        $name = trim((string) ($input['name'] ?? ''));
        $from = trim((string) ($input['effective_from'] ?? ''));
        if ($name === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            throw new FinanceException('Tax name and effective date are required.');
        }
        $cgst = Money::norm($input['cgst_percent'] ?? '0');
        $sgst = Money::norm($input['sgst_percent'] ?? '0');
        $igst = Money::norm($input['igst_percent'] ?? '0');
        $cess = Money::norm($input['cess_percent'] ?? '0');
        $now = $this->store->now();
        if ((int) $id > 0) {
            $this->store->exec(
                'UPDATE fin_tax_rates SET name = ?, hsn = ?, cgst_percent = ?, sgst_percent = ?, igst_percent = ?, cess_percent = ?, effective_from = ?, status = ?, updated_at = ? WHERE company_id = ? AND id = ?',
                'sssssssssii',
                array($name, trim((string) ($input['hsn'] ?? '')), $cgst, $sgst, $igst, $cess, $from, 'active', $now, $companyId, (int) $id)
            );
            return (int) $id;
        }
        $result = $this->store->exec(
            'INSERT INTO fin_tax_rates (company_id, name, hsn, cgst_percent, sgst_percent, igst_percent, cess_percent, effective_from, effective_to, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?)',
            'issssssssss',
            array($companyId, $name, trim((string) ($input['hsn'] ?? '')), $cgst, $sgst, $igst, $cess, $from, 'active', $now, $now)
        );
        return (int) $result['id'];
    }
}
