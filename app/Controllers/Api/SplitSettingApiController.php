<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\ValidationException;
use App\Models\SplitSetting;

class SplitSettingApiController extends Controller
{
    public function __construct(private SplitSetting|\Closure $splitSetting) {}

    public function index(Request $request): void
    {
        $model  = $this->splitModel();
        $active = $model->getActive();

        $this->json([
            'success' => true,
            'message' => 'Collection split settings retrieved successfully.',
            'data'    => [
                'active'  => $active,
                'history' => $model->getHistory(),
            ],
        ]);
    }

    public function update(Request $request): void
    {
        try {
            $data = $request->validate([
                'cooperative_percent' => 'required|numeric',
                'owner_percent'       => 'required|numeric',
                'notes'               => 'max:255',
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        $coopStr  = trim((string) $data['cooperative_percent']);
        $ownerStr = trim((string) $data['owner_percent']);

        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $coopStr) || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', $ownerStr)) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'cooperative_percent' => 'Percentages must be nonnegative numbers with up to 2 decimal places.',
                ],
            ], 422);
            return;
        }

        $coopBps  = (int) round((float) $coopStr * 100, 0, PHP_ROUND_HALF_UP);
        $ownerBps = (int) round((float) $ownerStr * 100, 0, PHP_ROUND_HALF_UP);

        if ($coopBps < 0 || $ownerBps < 0 || $coopBps > 10000 || $ownerBps > 10000) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'cooperative_percent' => 'Percentages must each be between 0.00 and 100.00.',
                ],
            ], 422);
            return;
        }

        if (($coopBps + $ownerBps) !== 10000) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'owner_percent' => 'Cooperative percentage and owner percentage must total exactly 100.00%.',
                ],
            ], 422);
            return;
        }

        $authUser = $request->session()->get('user');
        $adminId  = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        $updated = $this->splitModel()->updateActiveSplit(
            number_format($coopBps / 100, 2, '.', ''),
            number_format($ownerBps / 100, 2, '.', ''),
            $adminId,
            isset($data['notes']) ? (string) $data['notes'] : null
        );

        $this->json([
            'success' => true,
            'message' => 'Collection split settings updated successfully.',
            'data'    => [
                'active'  => $updated,
                'history' => $this->splitModel()->getHistory(),
            ],
        ]);
    }

    private function splitModel(): SplitSetting
    {
        if ($this->splitSetting instanceof \Closure) {
            $this->splitSetting = ($this->splitSetting)();
        }

        return $this->splitSetting;
    }
}
