<?php
declare(strict_types=1);

namespace Handlers;

use Services\Batches;

class BatchHandler
{
    public function listBatches(): void
    {
        header('Content-Type: application/json');

        $service = new Batches();
        echo json_encode(['success' => true, 'data' => $service->getAll()]);
    }

    public function addBatch(): void
    {
        //AccountHandler::requireAdminJson();
        header('Content-Type: application/json');

        $batchName = trim($_POST['batch_name'] ?? '');
        $ldLevelNo = filter_var($_POST['ld_level_no'] ?? null, FILTER_VALIDATE_INT);
        $isOpen    = filter_var($_POST['is_enrollment_open'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($batchName === '' || $ldLevelNo === false || $ldLevelNo < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Batch name and a valid LD level number are required.']);
            return;
        }

        $service = new Batches();
        if (!$service->create($batchName, $ldLevelNo, $isOpen)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to create batch.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Batch created successfully.']);
    }

    public function editBatch(): void
    {
        //AccountHandler::requireAdminJson();
        header('Content-Type: application/json');

        $batchId   = filter_var($_POST['batch_id'] ?? null, FILTER_VALIDATE_INT);
        $batchName = trim($_POST['batch_name'] ?? '');
        $ldLevelNo = filter_var($_POST['ld_level_no'] ?? null, FILTER_VALIDATE_INT);
        $isOpen    = filter_var($_POST['is_enrollment_open'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($batchId === false || $batchId < 1 || $batchName === '' || $ldLevelNo === false || $ldLevelNo < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid batch ID, batch name, and LD level number are required.']);
            return;
        }

        $service = new Batches();
        if (!$service->update($batchId, $batchName, $ldLevelNo, $isOpen)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to update batch.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Batch updated successfully.']);
    }

    public function removeBatch(): void
    {
        //AccountHandler::requireAdminJson();
        header('Content-Type: application/json');

        $batchId = filter_var($_POST['batch_id'] ?? null, FILTER_VALIDATE_INT);

        if ($batchId === false || $batchId < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid batch ID is required.']);
            return;
        }

        $service = new Batches();
        if (!$service->delete($batchId)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to delete batch.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Batch deleted successfully.']);
    }
}