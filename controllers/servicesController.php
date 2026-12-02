<?php
declare(strict_types=1);

namespace PediaCare\Controllers;

use PediaCare\Models\ServicesModel;

class ServicesController
{
    private ServicesModel $model;

    public function __construct()
    {
        $this->model = new ServicesModel();
    }

    public function index(): array
    {
        try {
            return $this->model->getAll();
        } catch (\Exception $e) {
            error_log('ServicesController::index error: ' . $e->getMessage());
            return [];
        }
    }

    public function getActive(): array
    {
        try {
            return $this->model->getActive();
        } catch (\Exception $e) {
            error_log('ServicesController::getActive error: ' . $e->getMessage());
            return [];
        }
    }

    public function show(int $id): ?array
    {
        try {
            return $this->model->findById($id);
        } catch (\Exception $e) {
            error_log('ServicesController::show error: ' . $e->getMessage());
            return null;
        }
    }

    public function create(array $data): ?int
    {
        try {
            return $this->model->create($data);
        } catch (\Exception $e) {
            error_log('ServicesController::create error: ' . $e->getMessage());
            return null;
        }
    }

    public function update(int $id, array $data): bool
    {
        try {
            return $this->model->update($id, $data);
        } catch (\Exception $e) {
            error_log('ServicesController::update error: ' . $e->getMessage());
            return false;
        }
    }

    public function delete(int $id): bool
    {
        try {
            return $this->model->delete($id);
        } catch (\Exception $e) {
            error_log('ServicesController::delete error: ' . $e->getMessage());
            return false;
        }
    }
}
