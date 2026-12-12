<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Collection;
use App\Models\Driver;
use App\Models\FinancialRecord;
use App\Models\Owner;
use App\Models\Taxi;

class ReportController extends Controller
{
    public function __construct(
        private Collection|\Closure $collection,
        private FinancialRecord|\Closure $financialRecord,
        private Driver|\Closure $driver,
        private Taxi|\Closure $taxi,
        private Owner|\Closure $owner
    ) {}

    public function summary(Request $request): void
    {
        $today      = date('Y-m-d');
        $month      = date('Y-m');
        $weekStart  = (new \DateTimeImmutable('today'))->modify('-6 days')->format('Y-m-d');
        $monthStart = date('Y-m-01');
        $monthEnd   = date('Y-m-t');

        $collections    = $this->collectionModel();
        $dailySummary   = $collections->summarizeForDate($today);
        $weeklySummary  = $collections->summarizeDateRange($weekStart, $today);
        $weeklySeries   = $collections->weeklyTrend(7);
        $monthlySummary = $collections->summarizeDateRange($monthStart, $monthEnd);
        $monthlySeries  = $collections->monthlyTrend(6);
        $finSummary     = $this->financialModel()->summarizeMonth($month);
        $finCats        = $this->financialModel()->byCategory($month);

        $allDrivers   = $this->driverModel()->findAllOrdered();
        $allTaxis     = $this->taxiModel()->findAllWithOwner();
        $allOwners    = $this->ownerModel()->findAllWithTaxiCount();
        $allCols      = $collections->findAllDetailed(null, null, 500);

        $driverStats = [];
        foreach ($allDrivers as $drv) {
            $driverStats[$drv['id']] = [
                'driver_id'      => $drv['id'],
                'driver_name'    => $drv['name'],
                'trips_recorded' => 0,
                'total_amount'   => 0.0,
            ];
        }
        $taxiStats = [];
        foreach ($allTaxis as $tx) {
            $taxiStats[$tx['id']] = [
                'taxi_id'        => $tx['id'],
                'taxi_number'    => $tx['taxi_number'],
                'plate_number'   => $tx['plate_number'],
                'owner_name'     => $tx['owner_name'],
                'trips_recorded' => 0,
                'total_amount'   => 0.0,
            ];
        }

        foreach ($allCols as $col) {
            $amt = (float) $col['amount'];
            $did = (int) $col['driver_id'];
            $tid = (int) $col['taxi_id'];
            if (isset($driverStats[$did])) {
                $driverStats[$did]['trips_recorded']++;
                $driverStats[$did]['total_amount'] += $amt;
            }
            if (isset($taxiStats[$tid])) {
                $taxiStats[$tid]['trips_recorded']++;
                $taxiStats[$tid]['total_amount'] += $amt;
            }
        }

        $this->json([
            'success' => true,
            'message' => 'Reports summary retrieved successfully.',
            'data'    => [
                'daily_collections' => [
                    'date'    => $today,
                    'summary' => $dailySummary,
                ],
                'weekly_analytics' => [
                    'summary'      => $weeklySummary,
                    'daily_series' => $weeklySeries,
                ],
                'monthly_analytics' => [
                    'month'           => $month,
                    'summary'         => $monthlySummary,
                    'six_month_trend' => $monthlySeries,
                ],
                'driver_performance' => array_values($driverStats),
                'monthly_financial_statement' => [
                    'month'       => $month,
                    'summary'     => $finSummary,
                    'by_category' => $finCats,
                ],
                'fleet_utilization' => [
                    'owner_count' => count($allOwners),
                    'taxi_count'  => count($allTaxis),
                    'taxis'       => array_values($taxiStats),
                ],
            ],
        ]);
    }

    public function exportCsv(Request $request): void
    {
        $type = strtolower(trim((string) ($_GET['type'] ?? '')));
        if (!in_array($type, ['collections', 'drivers', 'financial', 'fleet'], true)) {
            http_response_code(400);
            if ($request->expectsJson()) {
                $this->json([
                    'success' => false,
                    'message' => 'Invalid report export type. Allowed: collections, drivers, financial, fleet.',
                ], 400);
                return;
            }
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Invalid report export type. Allowed: collections, drivers, financial, fleet.';
            return;
        }

        $filename = sprintf('altscollect-%s-%s.csv', $type, date('Y-m-d'));

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        if ($out === false) {
            return;
        }

        $writeRow = static function ($handle, array $cells): void {
            $safe = array_map(static function ($val): string {
                $str = (string) $val;
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'" . $str;
                }
                return $str;
            }, $cells);
            fputcsv($handle, $safe);
        };

        if ($type === 'collections') {
            $writeRow($out, [
                'Receipt Number', 'Date', 'Driver', 'Taxi Number', 'Plate Number',
                'Owner', 'Amount', 'Coop %', 'Coop Share', 'Owner %', 'Owner Share',
                'Status', 'Recorded By', 'Remarks',
            ]);
            foreach ($this->collectionModel()->findAllDetailed(null, null, 500) as $row) {
                $writeRow($out, [
                    $row['receipt_number'],
                    $row['collection_date'],
                    $row['driver_name'],
                    $row['taxi_number'],
                    $row['plate_number'],
                    $row['owner_name'],
                    $row['amount'],
                    $row['cooperative_percent_snapshot'],
                    $row['cooperative_share_amount'],
                    $row['owner_percent_snapshot'],
                    $row['owner_share_amount'],
                    $row['status'],
                    $row['recorded_by_name'],
                    $row['remarks'],
                ]);
            }
        } elseif ($type === 'drivers') {
            $writeRow($out, ['Driver ID', 'Driver Name', 'Contact Number', 'Address', 'Application Date', 'Collections Count', 'Total Remitted']);
            $colsByDriver = [];
            foreach ($this->collectionModel()->findAllDetailed(null, null, 500) as $col) {
                $did = (int) $col['driver_id'];
                $colsByDriver[$did]['count'] = ($colsByDriver[$did]['count'] ?? 0) + 1;
                $colsByDriver[$did]['sum']   = ($colsByDriver[$did]['sum'] ?? 0.0) + (float) $col['amount'];
            }
            foreach ($this->driverModel()->findAllOrdered() as $drv) {
                $did = (int) $drv['id'];
                $writeRow($out, [
                    $did,
                    $drv['name'],
                    $drv['contact_number'],
                    $drv['address'],
                    $drv['application_date'],
                    $colsByDriver[$did]['count'] ?? 0,
                    number_format((float) ($colsByDriver[$did]['sum'] ?? 0.0), 2, '.', ''),
                ]);
            }
        } elseif ($type === 'financial') {
            $writeRow($out, ['Date', 'Reference Code', 'Category', 'Type', 'Amount', 'Status', 'Recorded By', 'Posted By', 'Notes']);
            foreach ($this->financialModel()->findAllDetailed(null, null, null, 500) as $row) {
                $writeRow($out, [
                    $row['record_date'],
                    $row['reference_code'],
                    $row['category'],
                    $row['entry_type'],
                    $row['amount'],
                    $row['status'],
                    $row['recorded_by_name'],
                    $row['posted_by_name'] ?? '',
                    $row['notes'],
                ]);
            }
        } else {
            $writeRow($out, ['Taxi ID', 'Taxi Number', 'Plate Number', 'Owner', 'Owner Contact', 'Collections Count', 'Total Remitted']);
            $ownerContacts = [];
            foreach ($this->ownerModel()->findAllWithTaxiCount() as $own) {
                $ownerContacts[(int) $own['id']] = $own['contact_number'];
            }
            $colsByTaxi = [];
            foreach ($this->collectionModel()->findAllDetailed(null, null, 500) as $col) {
                $tid = (int) $col['taxi_id'];
                $colsByTaxi[$tid]['count'] = ($colsByTaxi[$tid]['count'] ?? 0) + 1;
                $colsByTaxi[$tid]['sum']   = ($colsByTaxi[$tid]['sum'] ?? 0.0) + (float) $col['amount'];
            }
            foreach ($this->taxiModel()->findAllWithOwner() as $tx) {
                $tid = (int) $tx['id'];
                $writeRow($out, [
                    $tid,
                    $tx['taxi_number'],
                    $tx['plate_number'],
                    $tx['owner_name'],
                    $ownerContacts[(int) $tx['owner_id']] ?? '',
                    $colsByTaxi[$tid]['count'] ?? 0,
                    number_format((float) ($colsByTaxi[$tid]['sum'] ?? 0.0), 2, '.', ''),
                ]);
            }
        }

        fclose($out);
    }

    private function collectionModel(): Collection
    {
        if ($this->collection instanceof \Closure) {
            $this->collection = ($this->collection)();
        }
        return $this->collection;
    }

    private function financialModel(): FinancialRecord
    {
        if ($this->financialRecord instanceof \Closure) {
            $this->financialRecord = ($this->financialRecord)();
        }
        return $this->financialRecord;
    }

    private function driverModel(): Driver
    {
        if ($this->driver instanceof \Closure) {
            $this->driver = ($this->driver)();
        }
        return $this->driver;
    }

    private function taxiModel(): Taxi
    {
        if ($this->taxi instanceof \Closure) {
            $this->taxi = ($this->taxi)();
        }
        return $this->taxi;
    }

    private function ownerModel(): Owner
    {
        if ($this->owner instanceof \Closure) {
            $this->owner = ($this->owner)();
        }
        return $this->owner;
    }
}
