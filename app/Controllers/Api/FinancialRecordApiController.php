<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Roles;
use App\Core\ValidationException;
use App\Models\FinancialRecord;

class FinancialRecordApiController extends Controller
{
    public function __construct(private FinancialRecord|\Closure $financialRecord) {}

    public function index(Request $request): void
    {
        $month  = isset($_GET['month']) ? trim((string) $_GET['month']) : null;
        $type   = isset($_GET['type']) ? trim((string) $_GET['type']) : null;
        $status = isset($_GET['status']) ? trim((string) $_GET['status']) : null;

        if ($month !== null && $month !== '' && !preg_match('/^\d{4}-\d{2}$/', $month)) {
            $this->json([
                'success' => false,
                'message' => 'Invalid month filter. Expected YYYY-MM.',
            ], 422);
            return;
        }

        $model   = $this->financialModel();
        $records = $model->findAllDetailed($month ?: null, $type ?: null, $status ?: null);
        $summary = $model->summarizeMonth($month ?: null);

        $this->json([
            'success' => true,
            'message' => 'Financial records retrieved successfully.',
            'data'    => [
                'records' => $records,
                'summary' => $summary,
            ],
        ]);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid financial record ID.',
            ], 400);
            return;
        }

        $record = $this->financialModel()->findDetailedById($id);
        if ($record === null) {
            $this->json([
                'success' => false,
                'message' => 'Financial record not found.',
            ], 404);
            return;
        }

        $this->json([
            'success' => true,
            'message' => 'Financial record retrieved successfully.',
            'data'    => [
                'record' => $record,
            ],
        ]);
    }

    public function store(Request $request): void
    {
        try {
            $data = $request->validate([
                'record_date'    => 'required',
                'reference_code' => 'required|min:2|max:50',
                'category'       => 'required|min:2|max:120',
                'entry_type'     => 'required|in:income,expense',
                'amount'         => 'required|numeric',
                'status'         => 'in:Pending,Posted',
                'notes'          => 'max:255',
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        $errors = [];
        if (!$this->isValidDate((string) $data['record_date'])) {
            $errors['record_date'] = 'Record date must be a valid YYYY-MM-DD date.';
        }
        $amount = trim((string) $data['amount']);
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) || (float) $amount <= 0) {
            $errors['amount'] = 'Amount must be greater than 0.00 (max 2 decimal places).';
        }
        if ($errors !== []) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $errors,
            ], 422);
            return;
        }

        $model   = $this->financialModel();
        $refCode = strtoupper(trim((string) $data['reference_code']));

        if ($model->findByReferenceCode($refCode) !== null) {
            $this->json([
                'success' => false,
                'message' => 'A financial record with that reference code already exists.',
            ], 409);
            return;
        }

        $authUser = $request->session()->get('user');
        $userId   = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;
        $role     = is_array($authUser) ? (string) ($authUser['role'] ?? '') : '';

        // RBAC rule: Operations Manager entries are always Pending; only Fleet Admin can post immediately.
        $requestedStatus = (string) ($data['status'] ?? 'Pending');
        $finalStatus     = Roles::isAdmin($role) && $requestedStatus === 'Posted' ? 'Posted' : 'Pending';
        $isPosted        = $finalStatus === 'Posted';

        $created = $model->createAndFetch([
            'record_date'    => $data['record_date'],
            'reference_code' => $refCode,
            'category'       => $data['category'],
            'entry_type'     => $data['entry_type'],
            'amount'         => number_format((float) $amount, 2, '.', ''),
            'status'         => $finalStatus,
            'notes'          => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
            'recorded_by'    => $userId,
            'posted_by'      => $isPosted ? $userId : null,
            'posted_at'      => $isPosted ? date('Y-m-d H:i:s') : null,
        ]);

        $this->json([
            'success' => true,
            'message' => 'Financial record created successfully.',
            'data'    => [
                'record' => $created,
            ],
        ], 201);
    }

    public function update(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid financial record ID.',
            ], 400);
            return;
        }

        $model    = $this->financialModel();
        $existing = $model->findDetailedById($id);
        if ($existing === null) {
            $this->json([
                'success' => false,
                'message' => 'Financial record not found.',
            ], 404);
            return;
        }

        try {
            $data = $request->validate([
                'record_date'    => 'required',
                'reference_code' => 'required|min:2|max:50',
                'category'       => 'required|min:2|max:120',
                'entry_type'     => 'required|in:income,expense',
                'amount'         => 'required|numeric',
                'notes'          => 'max:255',
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        $errors = [];
        if (!$this->isValidDate((string) $data['record_date'])) {
            $errors['record_date'] = 'Record date must be a valid YYYY-MM-DD date.';
        }
        $amount = trim((string) $data['amount']);
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) || (float) $amount <= 0) {
            $errors['amount'] = 'Amount must be greater than 0.00 (max 2 decimal places).';
        }
        if ($errors !== []) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $errors,
            ], 422);
            return;
        }

        $refCode  = strtoupper(trim((string) $data['reference_code']));
        $refOwner = $model->findByReferenceCode($refCode);
        if ($refOwner !== null && (int) $refOwner['id'] !== $id) {
            $this->json([
                'success' => false,
                'message' => 'A financial record with that reference code already exists.',
            ], 409);
            return;
        }

        $model->update($id, [
            'record_date'    => $data['record_date'],
            'reference_code' => $refCode,
            'category'       => $data['category'],
            'entry_type'     => $data['entry_type'],
            'amount'         => number_format((float) $amount, 2, '.', ''),
            'notes'          => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
        ]);

        $updated = $model->findDetailedById($id);

        $this->json([
            'success' => true,
            'message' => 'Financial record updated successfully.',
            'data'    => [
                'record' => $updated,
            ],
        ]);
    }

    public function post(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid financial record ID.',
            ], 400);
            return;
        }

        $authUser = $request->session()->get('user');
        $adminId  = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        $result = $this->financialModel()->postById($id, $adminId);
        if ($result === null) {
            $this->json([
                'success' => false,
                'message' => 'Financial record not found.',
            ], 404);
            return;
        }

        if (!empty($result['already_posted'])) {
            $this->json([
                'success' => false,
                'message' => 'Financial record is already posted.',
            ], 409);
            return;
        }

        $this->json([
            'success' => true,
            'message' => 'Financial record posted successfully.',
            'data'    => [
                'record' => $result,
            ],
        ]);
    }

    public function destroy(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid financial record ID.',
            ], 400);
            return;
        }

        $model    = $this->financialModel();
        $existing = $model->findDetailedById($id);
        if ($existing === null) {
            $this->json([
                'success' => false,
                'message' => 'Financial record not found.',
            ], 404);
            return;
        }

        $model->destroy($id);

        $this->json([
            'success' => true,
            'message' => 'Financial record deleted successfully.',
            'data'    => [
                'id' => $id,
            ],
        ]);
    }

    private function isValidDate(string $value): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        return $dt !== false && $dt->format('Y-m-d') === $value;
    }

    private function financialModel(): FinancialRecord
    {
        if ($this->financialRecord instanceof \Closure) {
            $this->financialRecord = ($this->financialRecord)();
        }

        return $this->financialRecord;
    }
}
