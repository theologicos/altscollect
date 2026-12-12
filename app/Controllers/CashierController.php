<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;

class CashierController extends Controller
{
    public function cashierdashboard(Request $request): void
    {
        // Temporary frontend data — replace with real queries. Shapes follow
        // the ERD: taxis (taxi_number, owner via owner_id), drivers (name) and
        // collections (taxi, driver, collection_date, amount, remarks,
        // status Open/Closed).
        $taxis = [
            ['number' => 'TX-01', 'owner' => 'Rivera Transport'],
            ['number' => 'TX-02', 'owner' => 'Santos Fleet'],
            ['number' => 'TX-03', 'owner' => 'Delgado Holdings'],
            ['number' => 'TX-04', 'owner' => 'Mercado Transit'],
            ['number' => 'TX-05', 'owner' => 'Rivera Transport'],
            ['number' => 'TX-06', 'owner' => 'Delgado Holdings'],
        ];

        $drivers = ['A. Bennett', 'C. Ortega', 'D. Kim', 'M. Adeyemi', 'S. Wallace', 'T. Nguyen'];

        $collections = [
            ['driver' => 'A. Bennett', 'unit' => 'TX-01', 'owner' => 'Rivera Transport', 'amount' => 2450.00, 'status' => 'Open',   'date' => 'Dec 4, 2026', 'remarks' => ''],
            ['driver' => 'D. Kim',     'unit' => 'TX-03', 'owner' => 'Delgado Holdings', 'amount' => 1980.00, 'status' => 'Closed', 'date' => 'Dec 4, 2026', 'remarks' => ''],
            ['driver' => 'S. Wallace', 'unit' => 'TX-06', 'owner' => 'Delgado Holdings', 'amount' => 2210.00, 'status' => 'Open',   'date' => 'Dec 4, 2026', 'remarks' => 'Partial — balance tomorrow'],
            ['driver' => 'C. Ortega',  'unit' => 'TX-02', 'owner' => 'Santos Fleet',     'amount' => 3120.00, 'status' => 'Closed', 'date' => 'Dec 4, 2026', 'remarks' => ''],
            ['driver' => 'T. Nguyen',  'unit' => 'TX-05', 'owner' => 'Rivera Transport', 'amount' => 1740.00, 'status' => 'Open',   'date' => 'Dec 4, 2026', 'remarks' => ''],
        ];

        $closed = array_filter($collections, fn (array $collection) => $collection['status'] === 'Closed');
        $open = array_filter($collections, fn (array $collection) => $collection['status'] === 'Open');
        $collected = array_sum(array_column($closed, 'amount'));

        $summary = [
            'totalCollected'   => $collected,
            'outstanding'      => array_sum(array_column($open, 'amount')),
            'cooperativeShare' => round($collected * 0.6, 2),
            'ownerShare'       => round($collected * 0.4, 2),
            'transactions'     => count($collections),
        ];

        $modules = [
            ['id' => 'collections', 'label' => 'Collections', 'icon' => 'banknote', 'count' => '', 'group' => 'menu'],
            ['id' => 'receipts', 'label' => 'Receipts', 'icon' => 'document', 'count' => '', 'group' => 'menu'],
            ['id' => 'settings', 'label' => 'Settings', 'icon' => 'gear', 'count' => '', 'group' => 'system'],
        ];

        $authUser = $request->session()->get('user', []);

        $profile = [
            'name' => $authUser['name'] ?? 'Cashier',
            'role' => 'Cashier',
        ];

        $this->view('cashier/cashierdashboard', [
            'todayLabel' => date('l, F j, Y'),
            'modules' => $modules,
            'profile' => $profile,
            'taxis' => $taxis,
            'drivers' => $drivers,
            'collections' => $collections,
            'summary' => $summary,
        ]);
    }

    public function collections(Request $request): void
    {
        // Temporary frontend data — same five records as the desk, shown as a
        // history list. Each row also feeds the receipt modal. Fields follow
        // the ERD: collections (id, collection_date, amount, remarks, status,
        // recorded_by → users.name), taxis (taxi_number, plate_number) and the
        // taxi's owner. Replace with a collections query when the backend is ready.
        $today = date('M j, Y');
        $collections = [
            ['id' => 'COL-1042', 'driver' => 'A. Bennett', 'unit' => 'TX-01', 'plate' => 'GDX-2841', 'owner' => 'Rivera Transport', 'amount' => 2450.00, 'status' => 'Open',   'date' => $today, 'time' => '10:42 AM', 'recordedBy' => 'Maya Reyes', 'remarks' => ''],
            ['id' => 'COL-1041', 'driver' => 'D. Kim',     'unit' => 'TX-03', 'plate' => 'MKT-9034', 'owner' => 'Delgado Holdings', 'amount' => 1980.00, 'status' => 'Closed', 'date' => $today, 'time' => '10:15 AM', 'recordedBy' => 'Grace Tan',  'remarks' => ''],
            ['id' => 'COL-1040', 'driver' => 'S. Wallace', 'unit' => 'TX-06', 'plate' => 'HNR-7310', 'owner' => 'Delgado Holdings', 'amount' => 2210.00, 'status' => 'Open',   'date' => $today, 'time' => '9:58 AM',  'recordedBy' => 'Maya Reyes', 'remarks' => 'Partial — balance tomorrow'],
            ['id' => 'COL-1039', 'driver' => 'C. Ortega',  'unit' => 'TX-02', 'plate' => 'GDX-1102', 'owner' => 'Santos Fleet',     'amount' => 3120.00, 'status' => 'Closed', 'date' => $today, 'time' => '9:20 AM',  'recordedBy' => 'Grace Tan',  'remarks' => ''],
            ['id' => 'COL-1038', 'driver' => 'T. Nguyen',  'unit' => 'TX-05', 'plate' => 'PZT-1188', 'owner' => 'Rivera Transport', 'amount' => 1740.00, 'status' => 'Open',   'date' => $today, 'time' => '8:45 AM',  'recordedBy' => 'Maya Reyes', 'remarks' => ''],
        ];

        $authUser = $request->session()->get('user', []);

        $profile = [
            'name' => $authUser['name'] ?? 'Cashier',
            'role' => 'Cashier',
        ];

        $this->view('cashier/collections', [
            'todayLabel'  => date('l, F j, Y'),
            'profile'     => $profile,
            'collections' => $collections,
        ]);
    }
}
