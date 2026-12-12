<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\PaymentMethod;

class AccountResolver
{
    public function find(int $tenantId, int $branchId, string $subtype): AccountingAccount
    {
        return AccountingAccount::query()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('subtype', $subtype)
            ->where('is_active', true)
            ->firstOrFail();
    }

    public function cash(int $tenantId, int $branchId): AccountingAccount
    {
        return $this->find($tenantId, $branchId, 'cash');
    }

    public function codReceivable(int $tenantId, int $branchId): AccountingAccount
    {
        return $this->find($tenantId, $branchId, 'cod_receivable');
    }

    public function payment(int $tenantId, int $branchId, string $code): AccountingAccount
    {
        $method = PaymentMethod::query()
            ->where('tenant_id', $tenantId)
            ->where('code', $code)
            ->with('accountingAccount')
            ->first();
        if ($method?->accountingAccount
            && ($method->accountingAccount->branch_id === null || $method->accountingAccount->branch_id === $branchId)) {
            return $method->accountingAccount;
        }

        $subtype = match ($code) {
            'cash' => 'cash',
            'card' => 'card_clearing',
            'bkash' => 'mobile_wallet',
            'nagad' => 'mobile_wallet',
            'rocket' => 'mobile_wallet',
            default => 'bank',
        };

        return $this->find($tenantId, $branchId, $subtype);
    }

    public function sales(int $tenantId, int $branchId): AccountingAccount
    {
        return $this->find($tenantId, $branchId, 'sales');
    }

    public function vat(int $tenantId, int $branchId): AccountingAccount
    {
        return $this->find($tenantId, $branchId, 'vat_payable');
    }

    public function delivery(int $tenantId, int $branchId): AccountingAccount
    {
        return $this->find($tenantId, $branchId, 'delivery_income');
    }

    public function wastage(int $tenantId, int $branchId): AccountingAccount
    {
        return $this->find($tenantId, $branchId, 'wastage');
    }

    public function cashOverShort(int $tenantId, int $branchId): AccountingAccount
    {
        return $this->find($tenantId, $branchId, 'cash_over_short');
    }

    public function otherIncome(int $tenantId, int $branchId): AccountingAccount
    {
        return $this->find($tenantId, $branchId, 'other_income');
    }

    public function expense(int $tenantId, int $branchId): AccountingAccount
    {
        return $this->find($tenantId, $branchId, 'expense');
    }
}
