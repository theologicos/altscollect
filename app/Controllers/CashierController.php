<?php

namespace App\Controllers;

use App\Core\Controller;

class CashierController extends Controller
{
    public function cashierdashboard(): void
    {
        // TODO(backend): load outstanding driver payments from the payment ledger.
        $pendingDrivers = [
            ['name' => 'A. Bennett', 'unit' => 'TX-01', 'amountDue' => 1250.00],
            ['name' => 'D. Kim', 'unit' => 'TX-03', 'amountDue' => 980.00],
            ['name' => 'S. Wallace', 'unit' => 'TX-06', 'amountDue' => 750.00],
        ];

        $modules = [
            ['id' => 'collections', 'label' => 'Collections', 'icon' => 'banknote', 'count' => '', 'group' => 'menu'],
            ['id' => 'receipts', 'label' => 'Receipts', 'icon' => 'document', 'count' => '', 'group' => 'menu'],
            ['id' => 'settings', 'label' => 'Settings', 'icon' => 'gear', 'count' => '', 'group' => 'system'],
        ];

        $profile = [
            'name' => 'Cashier',
            'role' => 'Cashier',
        ];

        $this->view('cashier/cashierdashboard', [
            'modules' => $modules,
            'profile' => $profile,
            'pendingDrivers' => $pendingDrivers,
        ]);
    }

    public function collections(): void 
    {
       $this->view('cashier/collections');
    }
}