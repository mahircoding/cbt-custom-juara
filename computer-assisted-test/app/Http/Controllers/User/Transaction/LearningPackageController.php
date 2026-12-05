<?php

namespace App\Http\Controllers\User\Transaction;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\Transaction\LearningPackageRepository;
use App\Models\Transaction\LearningPackage;
use App\Models\Transaction\Transaction;
use Illuminate\Support\Facades\Auth;

class LearningPackageController extends Controller
{
    protected $learningPackageRepository;

    public function __construct(LearningPackageRepository $learningPackageRepository)
    {
        $this->learningPackageRepository = $learningPackageRepository;
    }

    public function index(Request $request)
    {
        $packages = $this->learningPackageRepository->getAllActiveWithItems();

        $pendingTransactions = Transaction::where('user_id', Auth::id())
            ->where('item_type', LearningPackage::class)
            ->whereIn('transaction_status', ['pending', 'paid'])
            ->get()
            ->keyBy('item_id');

        $formatted = $packages->map(function ($pkg) use ($pendingTransactions) {
            $access = $pkg->userAccess->first();
            $pending = $pendingTransactions->get($pkg->id);

            return [
                'id' => $pkg->id,
                'title' => $pkg->title,
                'description' => $pkg->description,
                'thumbnail' => $pkg->thumbnail,
                'price_before_discount' => $pkg->price_before_discount,
                'price_after_discount' => $pkg->price_after_discount,
                'active_period' => $pkg->active_period,
                'period_type' => $pkg->period_type,
                'is_purchased' => $access !== null,
                'expired_date' => $access ? $access->expired_date : null,
                'pending_transaction_id' => $pending ? $pending->id : null,
                'summary' => $this->buildSummary($pkg->items),
            ];
        })->values();

        return inertia('User/Transaction/LearningPackage/Index', [
            'learningPackages' => $formatted,
        ]);
    }

    public function show($id)
    {
        $pkg = LearningPackage::where('is_active', 1)
            ->with(['items.item', 'userAccess'])
            ->find($id);

        if (!$pkg) {
            return abort(404);
        }

        $access = $pkg->userAccess->first();
        $pending = Transaction::where('user_id', Auth::id())
            ->where('item_type', LearningPackage::class)
            ->where('item_id', $pkg->id)
            ->whereIn('transaction_status', ['pending', 'paid'])
            ->latest()
            ->first();

        $groupedItems = $this->groupItemsWithLinks($pkg->items);

        return inertia('User/Transaction/LearningPackage/Show', [
            'learningPackage' => [
                'id' => $pkg->id,
                'title' => $pkg->title,
                'description' => $pkg->description,
                'thumbnail' => $pkg->thumbnail,
                'price_before_discount' => $pkg->price_before_discount,
                'price_after_discount' => $pkg->price_after_discount,
                'active_period' => $pkg->active_period,
                'period_type' => $pkg->period_type,
                'is_purchased' => $access !== null,
                'expired_date' => $access ? $access->expired_date : null,
                'pending_transaction_id' => $pending ? $pending->id : null,
            ],
            'groupedItems' => $groupedItems,
        ]);
    }

    protected function buildSummary($items): array
    {
        $counts = [
            'tryout' => 0,
            'exam' => 0,
            'module' => 0,
            'video_module' => 0,
            'course' => 0,
            'classroom' => 0,
        ];

        $reverseMap = array_flip(LearningPackage::ITEM_TYPES);
        foreach ($items as $item) {
            $key = $reverseMap[$item->item_type] ?? null;
            if ($key && $item->item) {
                $counts[$key]++;
            }
        }

        return $counts;
    }

    protected function groupItemsWithLinks($items): array
    {
        $grouped = [
            'tryout' => [],
            'exam' => [],
            'module' => [],
            'video_module' => [],
            'course' => [],
            'classroom' => [],
        ];

        $reverseMap = array_flip(LearningPackage::ITEM_TYPES);

        foreach ($items as $packageItem) {
            $key = $reverseMap[$packageItem->item_type] ?? null;
            $model = $packageItem->item;
            if (!$key || !$model) {
                continue;
            }

            $url = match ($key) {
                'tryout' => "/user/exam-groups/{$model->category_id}/lesson-categories/{$model->lesson_category_id}/exams/{$model->id}",
                'exam' => "/user/categories/{$model->category_id}/lesson-categories/{$model->lesson_category_id}/lessons/{$model->lesson_id}/exams/{$model->id}",
                'module' => "/user/modules/{$model->id}",
                'video_module' => "/user/video-modules/{$model->id}",
                'course' => "/user/courses/{$model->id}",
                'classroom' => "/user/classrooms/{$model->id}",
                default => '#',
            };

            $grouped[$key][] = [
                'id' => $model->id,
                'title' => $model->title,
                'description' => strip_tags((string) ($model->description ?? $model->sort_description ?? '')),
                'category' => optional($model->category)->name,
                'thumbnail' => $model->thumbnail ?? null,
                'url' => $url,
            ];
        }

        return $grouped;
    }
}
