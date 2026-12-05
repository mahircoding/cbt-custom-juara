<?php

namespace App\Repositories\Transaction;

use App\Models\Transaction\LearningPackage;
use App\Models\Transaction\LearningPackageItem;
use App\Repositories\Contracts\Transaction\LearningPackageInterface;
use App\Repositories\BaseRepository;
use Illuminate\Support\Facades\DB;

class LearningPackageRepository extends BaseRepository
{
    /**
     * @var LearningPackage
     */
    protected $model;

    public function __construct()
    {
        $this->model = new LearningPackage();
    }

    public function getAllPaginatedWithParams($params, $limit = 10)
    {
        $packages = $this->model->query();
        if (isset($params->search) && !empty($params->search)) {
            $packages->where('title', 'like', '%' . $params->search . '%');
        }

        return $packages->with('items')->orderBy('created_at', 'DESC')->paginate($limit);
    }

    public function find($id)
    {
        return $this->model->with(['items.item', 'userAccess'])->find($id);
    }

    public function getAllActiveWithItems()
    {
        return $this->model
            ->where('is_active', 1)
            ->with(['items.item', 'userAccess'])
            ->orderBy('created_at', 'DESC')
            ->get();
    }

    public function createWithItems(array $attributes, array $selectedItems)
    {
        return DB::transaction(function () use ($attributes, $selectedItems) {
            $package = $this->model->create($attributes);
            $this->syncItems($package, $selectedItems);
            return $package;
        });
    }

    public function updateWithItems(array $attributes, $id, array $selectedItems)
    {
        return DB::transaction(function () use ($attributes, $id, $selectedItems) {
            $package = $this->model->findOrFail($id);
            $package->update($attributes);
            $this->syncItems($package, $selectedItems);
            return $package;
        });
    }

    protected function syncItems(LearningPackage $package, array $selectedItems): void
    {
        $package->items()->delete();

        $rows = [];
        $now = now();
        foreach (LearningPackage::ITEM_TYPES as $key => $modelClass) {
            $ids = $selectedItems[$key] ?? [];
            if (!is_array($ids)) {
                continue;
            }
            foreach (array_unique(array_filter($ids)) as $itemId) {
                $rows[] = [
                    'learning_package_id' => $package->id,
                    'item_type' => $modelClass,
                    'item_id' => (string) $itemId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($rows)) {
            LearningPackageItem::insert($rows);
        }
    }
}
