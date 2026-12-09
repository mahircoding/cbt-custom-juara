<?php

namespace App\Http\Controllers\User\Material;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\Course\CourseRepository;
use App\Repositories\MasterData\CategoryRepository;
use App\Models\MemberCategoryUser;
use Auth;
use Carbon\Carbon;

class CourseController extends Controller
{
    protected $courseRepository;

    public function __construct(CourseRepository $courseRepository)
    {
        $this->courseRepository = $courseRepository;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        return inertia('User/Material/Course/Index', [
            'courses' => $this->courseRepository->getAllProduction($request),
            'categories' => (new CategoryRepository())->getAllProduction(),
        ]);
    }

    public function show($id)
    {
        $course = \App\Models\Course\Course::with(['category', 'courseDetail', 'courseGoal', 'userAccess'])->find($id);
        if (!$course) {
            return abort(404);
        }

        $setting = \App\Models\Setting\Setting::first();
        $enable = $setting->transaction_sale_type == 1 ? ($setting->enable_course_sales ?? 0) : ($course->category->enable_course_sales ?? 0);

        if (Auth::user()->member_type == 2 && $enable == 1 && $course->price_type == 2) {
            if (!\App\Models\Transaction\LearningPackage::userHasAccessTo(Auth::id(), get_class($course), $course->id)) {
                session()->flash('error', 'Anda tidak memiliki akses ke course ini. Silakan beli course atau Paket Belajar terlebih dahulu.');
                return redirect()->route('user.courses.index');
            }
        }

        return inertia('User/Material/Course/Show', [
            'course' => $course,
        ]);
    }
}
