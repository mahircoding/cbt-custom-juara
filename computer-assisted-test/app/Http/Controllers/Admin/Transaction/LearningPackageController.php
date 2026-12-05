<?php

namespace App\Http\Controllers\Admin\Transaction;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\Transaction\LearningPackageRepository;
use App\Models\Transaction\LearningPackage;
use App\Models\Exam\ExamGroup;
use App\Models\Exam\Exam;
use App\Models\Material\Module;
use App\Models\Material\VideoModule;
use App\Models\Course\Course;
use App\Models\Material\Classroom;
use App\Services\UploadService;

class LearningPackageController extends Controller
{
    protected $learningPackageRepository;

    public function __construct(LearningPackageRepository $learningPackageRepository)
    {
        $this->learningPackageRepository = $learningPackageRepository;
    }

    public function index(Request $request)
    {
        return inertia('Admin/Transaction/LearningPackage/Index', [
            'learningPackages' => $this->learningPackageRepository->getAllPaginatedWithParams($request),
        ]);
    }

    public function create()
    {
        return inertia('Admin/Transaction/LearningPackage/Create', $this->getItemOptions());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_before_discount' => 'required|numeric|min:0',
            'price_after_discount' => 'required|numeric|min:0',
            'active_period' => 'nullable|integer|min:1',
            'period_type' => 'nullable|in:day,month',
            'is_active' => 'required|in:0,1',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'items' => 'nullable|array',
        ]);

        $thumbnail = null;
        if ($request->hasFile('thumbnail')) {
            $thumbnail = (new UploadService())->uploadFile($request->file('thumbnail'), 'upload_files/learning_packages');
        }

        $attributes = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'thumbnail' => $thumbnail,
            'price_before_discount' => $validated['price_before_discount'],
            'price_after_discount' => $validated['price_after_discount'],
            'active_period' => !empty($validated['period_type']) ? ($validated['active_period'] ?? 1) : null,
            'period_type' => $validated['period_type'] ?? null,
            'is_active' => $validated['is_active'],
        ];

        $this->learningPackageRepository->createWithItems($attributes, $request->input('items', []));

        return redirect()->route('admin.learning-packages.index')->with('success', 'Paket Belajar berhasil dibuat.');
    }

    public function edit($id)
    {
        $learningPackage = $this->learningPackageRepository->find($id);
        if (!$learningPackage) {
            return abort(404);
        }

        $selectedItems = [
            'tryout' => [],
            'exam' => [],
            'module' => [],
            'video_module' => [],
            'course' => [],
            'classroom' => [],
        ];

        $reverseMap = array_flip(LearningPackage::ITEM_TYPES);
        foreach ($learningPackage->items as $item) {
            $key = $reverseMap[$item->item_type] ?? null;
            if ($key) {
                $selectedItems[$key][] = $item->item_id;
            }
        }

        return inertia('Admin/Transaction/LearningPackage/Edit', array_merge(
            [
                'learningPackage' => $learningPackage,
                'selectedItems' => $selectedItems,
            ],
            $this->getItemOptions()
        ));
    }

    public function update(Request $request, $id)
    {
        $existing = LearningPackage::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_before_discount' => 'required|numeric|min:0',
            'price_after_discount' => 'required|numeric|min:0',
            'active_period' => 'nullable|integer|min:1',
            'period_type' => 'nullable|in:day,month',
            'is_active' => 'required|in:0,1',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'items' => 'nullable|array',
        ]);

        $thumbnail = $existing->thumbnail;
        if ($request->hasFile('thumbnail')) {
            if ($existing->thumbnail) {
                (new UploadService())->deleteFile($existing->thumbnail, 'upload_files/learning_packages');
            }
            $thumbnail = (new UploadService())->uploadFile($request->file('thumbnail'), 'upload_files/learning_packages');
        }

        $attributes = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'thumbnail' => $thumbnail,
            'price_before_discount' => $validated['price_before_discount'],
            'price_after_discount' => $validated['price_after_discount'],
            'active_period' => !empty($validated['period_type']) ? ($validated['active_period'] ?? 1) : null,
            'period_type' => $validated['period_type'] ?? null,
            'is_active' => $validated['is_active'],
        ];

        $this->learningPackageRepository->updateWithItems($attributes, $id, $request->input('items', []));

        return redirect()->route('admin.learning-packages.index')->with('success', 'Paket Belajar berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $package = LearningPackage::findOrFail($id);
        if ($package->thumbnail) {
            (new UploadService())->deleteFile($package->thumbnail, 'upload_files/learning_packages');
        }
        $package->delete();

        return redirect()->route('admin.learning-packages.index')->with('success', 'Paket Belajar berhasil dihapus.');
    }

    public function changeStatus(Request $request, $id)
    {
        $package = LearningPackage::findOrFail($id);
        $package->update(['is_active' => $request->is_active]);

        return redirect()->back();
    }

    protected function getItemOptions(): array
    {
        return [
            'tryouts' => ExamGroup::select('id', 'title', 'category_id')->with('category:id,name')->orderBy('title')->get(),
            'exams' => Exam::select('id', 'title', 'category_id')->with('category:id,name')->orderBy('title')->get(),
            'modules' => Module::select('id', 'title', 'category_id')->with('category:id,name')->orderBy('title')->get(),
            'videoModules' => VideoModule::select('id', 'title', 'category_id')->with('category:id,name')->orderBy('title')->get(),
            'courses' => Course::select('id', 'title', 'category_id')->with('category:id,name')->orderBy('title')->get(),
            'classrooms' => Classroom::select('id', 'title', 'category_id')->with('category:id,name')->orderBy('title')->get(),
        ];
    }
}
