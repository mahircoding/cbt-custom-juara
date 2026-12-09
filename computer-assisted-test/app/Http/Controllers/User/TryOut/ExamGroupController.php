<?php

namespace App\Http\Controllers\User\TryOut;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\MasterData\{CategoryRepository, SubCategoryRepository};
use App\Repositories\Lesson\LessonCategoryRepository;
use App\Repositories\Exam\ExamGroupRepository;
use App\Models\Exam\ExamGroupUser;
use App\Models\Exam\ExamGroup;
use App\Models\Exam\Grade;
use App\Models\MemberCategoryUser;
use Illuminate\Support\Facades\Storage;
use App\Models\Lesson\Question;
use App\Models\Lesson\{DetailValueCategory, ValueCategory};
use App\Models\Transaction\Transaction;
use App\Services\CalculateGradeService;
use App\Models\Setting\Setting;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Auth;
use File;
use DB;

class ExamGroupController extends Controller
{
    protected $examGroupRepository;

    public function __construct(ExamGroupRepository $examGroupRepository)
    {
        $this->examGroupRepository = $examGroupRepository;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $setting = Setting::first();
        
        $transactionCategoryIds = Transaction::where('user_id', Auth::user()->id)
        ->orderBy('created_at', 'ASC')
        ->groupBy('category_id')
        ->pluck('category_id')
        ->toArray();
        
        $categories = optional($setting)->category_access == 1
            ?  $categories = (new CategoryRepository())->getAllProduction()
            : (Auth::user() ? Auth::user()->categories()->where('development_status', 'production')->orderBy('order', 'ASC')->get() : []);

        return inertia('User/TryOut/ExamGroup/Index', [
            'categories' => $categories,
            'setting' => $setting
        ]);
    }

    public function examGroupDetail($categoryId)
    {
        if(!(new CategoryRepository())->find($categoryId)) return abort('404', 'uppss....');

        return inertia('User/TryOut/ExamGroup/LessonCategory', [
            'lessonCategories' => (new LessonCategoryRepository())->getAllByCategory($categoryId)
        ]);
    }

    public function examGroupList(Request $request, $categoryId, $lessonCategoryId)
    {
        return inertia('User/TryOut/ExamGroup/Exam', [
            'category' => (new CategoryRepository())->find($categoryId),
            'examGroups' => $this->examGroupRepository->getByLessonCategory($request, $lessonCategoryId, 20),
            'lessonCategory' => (new LessonCategoryRepository())->find($lessonCategoryId),
            'subCategories' => (new SubCategoryRepository())->getByCategoryId($categoryId),
            'userMemberCategories' => MemberCategoryUser::where('category_id', $categoryId)->where('user_id', Auth::user()->id)->where('expired_date', '>', Carbon::now())->get()
        ]);
    }

    public function examGroupShow($categoryId, $lessonCategoryId, $examGroupId)
    {
        $examGroup = $this->examGroupRepository->find($examGroupId);
        $lessonCategory = (new LessonCategoryRepository())->find($lessonCategoryId);
        $category = (new CategoryRepository())->find($categoryId);

        if (!$examGroup || !$lessonCategory || !$category) {
            abort(404, 'Data tidak ditemukan');
        }

        $examGroupUser = ExamGroupUser::where([
            'user_id' => auth()->id(),
            'exam_group_id' => $examGroupId
        ])->first();

        return inertia('User/TryOut/ExamGroup/Show', [
            'examGroup' => $examGroup,
            'lessonCategory' => $lessonCategory,
            'examGroupUser' => $examGroupUser,
        ]);
    }

    public function examGroupHistory(Request $request)
    {
        $search = $request->input('search');

        $histories = ExamGroupUser::with([
            'examGroup',
            'examGroup.lessonCategory',
            'examGroup.category',
        ])
        ->where('user_id', Auth::id())
        ->when($search, function ($query, $search) {
            $query->whereHas('examGroup', function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%');
            });
        })
        ->orderBy('created_at', 'DESC')
        ->paginate(10)
        ->withQueryString();

        return inertia('User/TryOut/ExamGroup/History', [
            'histories' => $histories,
            'filters' => [
                'search' => $search
            ]
        ]);
    }

    public function certificateIndex(Request $request)
    {
        $search = $request->input('search');

        $certificates = ExamGroupUser::with([
            'examGroup',
            'examGroup.lessonCategory',
            'examGroup.category',
        ])
        ->where('user_id', Auth::id())
        ->where('is_finished', 1)
        ->where('passed', 1)
        ->whereHas('examGroup', function ($query) use ($search) {
            $query->where('certificate_print_user', 1);

            if ($search) {
                $query->where('title', 'like', '%' . $search . '%');
            }
        })
        ->orderBy('updated_at', 'DESC')
        ->paginate(10)
        ->withQueryString();

        return inertia('User/TryOut/Certificate/Index', [
            'certificates' => $certificates,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function examGroupHistoryDetail(Request $request, $id)
    {   
        $historyUpdate = ExamGroupUser::with([
            'examGroup.grade' => function ($query) {
                $query->where('user_id', Auth::user()->id)->where('is_finished', 1);
            }
        ])
        ->findOrFail($id);

        $allExams = Grade::where('exam_group_id', $historyUpdate->exam_group_id)
            ->with('lesson')
            ->select('lesson_id')
            ->distinct()
            ->orderBy('created_at', 'ASC')
            ->get();
        
        $grades = ExamGroupUser::with([
            'user.student.province',
            'user.student.city',
            'user.grade' => function ($query) use ($historyUpdate) {
                $query->where('exam_group_id', $historyUpdate->exam_group_id);
            }
        ])
        ->where('exam_group_id', $historyUpdate->exam_group_id)
        ->when($request->filled('search'), function ($query) use ($request) {
            $query->whereHas('user', function ($subQuery) use ($request) {
                $search = '%' . $request->search . '%';
                $subQuery->where('code', 'like', $search)
                         ->orWhere('email', 'like', $search)
                         ->orWhere('name', 'like', $search)
                         ->orWhere('username', 'like', $search);
            });
        })
        ->where('is_finished', 1)
        ->orderBy('grade', 'DESC')
        ->paginate(10);

        foreach($historyUpdate->examGroup->grade as $grade) {
            if($grade->grade_calculate == 0) {
                (new CalculateGradeService())->calculateGradeCategory($grade->id);
            }
        }

        $history = ExamGroupUser::with([
            'examGroup.lessonCategory',
            'examGroup.category',
            'examGroup.grade' => function ($query) {
                $query->orderBy('created_at', 'asc');
                $query->where('user_id', Auth::user()->id)
                    ->with([
                        'lesson',
                        'exam.questionTitle',
                    ]);
            },
        ])
        ->find($id);

        return inertia('User/TryOut/ExamGroup/HistoryDetail', [
            'history' => $history,
            'allExams' => $allExams,
            'grades' => $grades,
        ]);
    }

    function checkMemberCategories($data, $categories) 
    {
        if ($categories && count($categories) > 0) {
            $memberCategoryIds = $data->toArray(); 
            $memberCategoryIds = $memberCategoryIds; 

            return count(array_intersect($memberCategoryIds, $categories)) > 0;
        } else {
            return true;
        }
    }

    public function examStart($id, Request $request)
    { 
        DB::beginTransaction();

        try {
            $setting = Setting::first();

            $examGroup = ExamGroup::with(['exam' => function ($query) {
                $query->orderBy('created_at', 'ASC');
            }])->find($id);

            if($examGroup->exam_status != 'active') {
                DB::rollback();
                session()->flash('error', 'Anda tidak dapat memulai Tryout karena status Tryout <b>'.strtoupper($examGroup->exam_status).'</b>');
                return redirect()->back();
            }

            $checkExam = $examGroup;
            $salesTypeKey = 'tryout';
            $salesType = $setting->{$salesTypeKey . '_sales_type'};
            $enable = $setting->{'enable_'. $salesTypeKey.'_sales'};

            if(Auth::user()->member_type == 2 && $enable == 1 && $checkExam->price_type == 2) {
                $checkAccess = false;

                $checkMemberCategories = $this->checkMemberCategories(
                    MemberCategoryUser::where([
                        'category_id' => $examGroup->category_id, 
                        'user_id' => Auth::user()->id
                    ])
                    ->where('expired_date', '>', Carbon::now())
                    ->pluck('member_category_id'), 
                    $checkExam->memberCategories->pluck('id')->toArray() // Mengonversi koleksi menjadi array
                );
              
                if ($salesType == 1 && count($checkExam->userAccess) > 0) {
                    $checkAccess = true;
                }

                if ($salesType == 2 && $checkMemberCategories == true) {
                    $checkAccess = true;
                }

                if ($salesType == 3 && (count($checkExam->userAccess) > 0 || $checkMemberCategories == true)) {
                    $checkAccess = true;
                }

                if (!$checkAccess && \App\Models\Transaction\LearningPackage::userHasAccessTo(Auth::id(), get_class($checkExam), $checkExam->id)) {
                    $checkAccess = true;
                }

                if($checkAccess == false) {
                    DB::rollback();
                    session()->flash('error', 'Anda tidak memiliki akses pada Tryout ini. Silakan lakukan transaksi terlebih dahulu.');
                    return redirect()->back();
                }
            }
            
            $this->removeOldFiles();

            $examGroupUser = ExamGroupUser::where('exam_group_id', $examGroup->id)->where('user_id', auth()->user()->id);
            $examGroupUserCheck = $examGroupUser->first();

            $totalRepeat = $examGroupUserCheck ? (int) $examGroupUserCheck->total_repeat : 0;

            if($request->repeat == 1) {

                if ($examGroup->repeat_the_exam != 0 && $examGroup->repeat_limit !== null && $totalRepeat >= $examGroup->repeat_limit) {
                    DB::rollback();
                    session()->flash('error', 'Kesempatan untuk Mengulangi <b>'.$examGroup->title.'</b> telah habis yaitu sebanyak '.$examGroup->repeat_limit.' kali.');
                    return redirect()->back();
                }

                $totalRepeat += 1;
                $examGroupUser->delete();
                Grade::where('exam_group_id', $examGroup->id)->where('user_id', auth()->user()->id)->delete();
            }

            $examGroupUser = $examGroupUser->first();

            if(!$examGroupUser) {
                $examGroupUser = new ExamGroupUser();
                $examGroupUser->user_id = auth()->user()->id;
                $examGroupUser->exam_group_id = $examGroup->id;

                $examGroupUser->duration = $examGroup->duration;
                $examGroupUser->section = 1;
                $examGroupUser->total_section = 1;
                $examGroupUser->start_time = Carbon::now();
                $examGroupUser->end_time = Carbon::now()->addMinutes(floor($examGroup->duration))->addSeconds(($examGroup->duration - floor($examGroup->duration)) * 60 + 7);
                $examGroupUser->total_correct = 0;
                $examGroupUser->total_repeat = $totalRepeat;
                $examGroupUser->total_tolerance = $examGroup->total_tolerance;
                $examGroupUser->is_blocked = 0;
                $examGroupUser->grade = 0;
                $examGroupUser->is_finished = 0;    
                $examGroupUser->save();
                $examGroupUser->refresh();
            }

            $examGroupUser->grade = 0;
            $examGroupUser->is_finished = 0;    
            $examGroupUser->save();
            $examGroupUser->refresh();

            foreach($examGroup->exam as $index => $exam) {
                $grade = Grade::where('exam_id', $exam->id)->where('user_id', auth()->user()->id)->first();
                $totalSection = $exam->questionTitle->total_section;

                if(!$grade) {
                    $answerInsert = [];
                    $grade = new Grade();
                    $grade->category_id = $exam->category_id;
                    $grade->lesson_category_id = $exam->lesson_category_id;
                    $grade->lesson_id = $exam->lesson_id;
                    $grade->exam_id = $exam->id;
                    $grade->exam_group_id = $exam->exam_group_id;
                    $grade->user_id = auth()->user()->id;
                    $grade->section = 1;
                    $grade->exam_group_id = $exam->exam_group_id;
                    $grade->total_correct = 0;
                    $grade->total_section = $totalSection;
                    $grade->grade = 0;
                    $grade->is_finished = 0;    
                    $grade->answers = [];
                    $grade->created_at = Carbon::now()->addMinutes($index);
                    $grade->updated_at = Carbon::now()->addMinutes($index);
                    $grade->save();
                    $grade->refresh();
                }
            }

            if($examGroup->random_question || $examGroup->random_answer) {
                $path = 'json/user-id-'.Auth::user()->id.'-exam-group-'.$examGroup->id.'-exam-group-updated-at-'.$examGroup->updated_at->format('Ymdhis'). '.json';
            } else {
                $path = 'json/exam-group-'.$examGroup->id.'-exam-group-updated-at-'.$examGroup->updated_at->format('Ymdhis'). '.json';
            }

            if(!Storage::exists($path)) {

                if($examGroup->random_question == 1 || $examGroup->random_answer == 1) {
                    $files = glob(Storage::path('json/') . 'user-id-'.Auth::user()->id.'-exam-group-'.$examGroup->id. '-*.json');
                } else {
                    $files = glob(Storage::path('json/') . 'exam-group-'.$examGroup->id. '-*.json');
                }
            
                foreach($files as $file) {
                    File::delete($file);
                }

                $question_order = 1;
                $questionInserts = [];
                
                $navigation_order = 0;

                foreach($examGroup->exam as $exam) {
                    for($i = 1; $i <= $totalSection; $i++) {
                        $query = DB::table('questions')->where('question_title_id', $exam->question_title_id);
                        $examGroup->random_question == 1 ? $query->inRandomOrder() : $query->orderBy('created_at', 'ASC');
                        $exam->question_selection_mode == 2 ? $query->limit($exam->number_of_questions) : null;
                        $questions = $query->get();

                        foreach ($questions as $question) {
                            $navigation_order++;
                            
                            $options = [];
                            if($question->option_1 != null) $options[] = 1;
                            if($question->option_2 != null) $options[] = 2;
                            if($question->option_3 != null) $options[] = 3;
                            if($question->option_4 != null) $options[] = 4;
                            if($question->option_5 != null) $options[] = 5;
            
                            if($examGroup->random_answer == 1) {
                                shuffle($options);
                            }
            
                            $questionInserts[] = [
                                'question_title_id' => $question->question_title_id,
                                'question_id' => $question->id,
                                'navigation_order' => $navigation_order,
                                'value_category_id' => $question->value_category_id,
                                'question_order' => $question_order,
                                'question' => $question->question,
                                'question_answer' => json_decode($question->answer, true),
                                'total_answer_limit' => $question->total_answer_limit,
                                'option_1' => $question->option_1,
                                'option_2' => $question->option_2,
                                'option_3' => $question->option_3,
                                'option_4' => $question->option_4,
                                'option_5' => $question->option_5,
                                'point_1' => $question->point_1,
                                'point_2' => $question->point_2,
                                'point_3' => $question->point_3,
                                'point_4' => $question->point_4,
                                'point_5' => $question->point_5,
                                'wrong_point' => $question->wrong_point,
                                'correct_point' => $question->correct_point,
                                'section' => $question->section,
                                'answer_order' => implode(",", $options),
                                'answer' => [],
                                'is_correct' => 'N'
            
                            ];
            
                            $question_order++;
                        }    
                    }
                }

                Storage::put($path, json_encode($questionInserts));    
            }

            DB::commit();

            return redirect()->route('user.exam-groups.exam-show-questions', [$examGroup->id, $examGroupUser->section]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Exam group start failed', [
                'exam_group_id' => $id,
                'user_id' => Auth::id(),
                'repeat' => $request->repeat,
                'message' => $e->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 500);
            }

            session()->flash('error', 'Gagal memulai ulang tryout. Silakan coba lagi.');
            return redirect()->back();
        }
    }

    public function arraysEqual($arr1, $arr2) {
        sort($arr1);
        sort($arr2);
    
        return $arr1 == $arr2;
    }

    public function examShowQuestion($id, $section, Request $request)
    {
        try {
            $examGroup = ExamGroup::with('lessonCategory')->find($id);

            if($examGroup->random_question || $examGroup->random_answer) {
                $path = 'json/user-id-'.Auth::user()->id.'-exam-group-'.$examGroup->id.'-exam-group-updated-at-'.$examGroup->updated_at->format('Ymdhis'). '.json';
            } else {
                $path = 'json/exam-group-'.$examGroup->id.'-exam-group-updated-at-'.$examGroup->updated_at->format('Ymdhis'). '.json';
            }

            if (!Storage::exists($path)) {
                return redirect()->route('user.exam-groups.exam-start', $examGroup->id);
            }

            $examGroupUser = ExamGroupUser::where('exam_group_id', $examGroup->id)->where('user_id', auth()->user()->id)->first();

            if($examGroupUser->is_finished == 1) {
                return redirect()->route('user.exam_group.show', [$examGroup->category_id, $examGroup->lesson_category_id, $examGroup->id]);
            }

            if($section != $examGroupUser->section && empty($request->nextsection)) {
                return redirect()->route('user.exam-groups.exam-show-questions', [$grade->exam_id, 1, $grade->section]);
            }

            if($examGroupUser->section < $section) {
                $examGroupUser->section = $examGroupUser->section + 1;
                $examGroupUser->end_time = Carbon::now()->addMinutes(floor($examGroup->duration))->addSeconds(($examGroup->duration - floor($examGroup->duration)) * 60 + 7);
                $examGroupUser->update();
                $examGroupUser->refresh();
            }

            $duration = $examGroupUser->end_time > Carbon::now() || empty($examGroupUser->end_time) ? $examGroupUser->end_time->diffInMilliseconds(Carbon::now()) : 0;    

            $json = Storage::get($path);    
            $gradeAnswers = json_decode($json, true);

            if(empty($gradeAnswers) || $gradeAnswers == null) {
                session()->flash('error', 'Soal Dalam Latihan Soal / Tryout Tidak Tersedia. Silakan Hubungi Admin.');
                return redirect()->back();
            }

            $questionLists = array_filter($gradeAnswers, function ($var) use($section) {
                return ($var['section'] == $section);
            });

            $questionLists = empty($questionLists) ? [] : array_values($questionLists);

            $totalQuetions = count($questionLists);

            return inertia('User/TryOut/ExamGroup/Question', [
                'exam' => $examGroup,
                'grade' => $examGroupUser,
                'setting' => Setting::first(),
                'questionLists' => $questionLists,
                'duration' => $duration,
                'section' => (int) $examGroupUser->section,
                'indexPage' => 0,
                'lastSection' => (int) $examGroupUser->total_section,
            ]);
        } catch (\Exception $e) {
            return $e;
        }
    }

    /**
     * decrementTolerance
     *
     * @param  mixed $request
     * @return void
     */
    public function decrementTolerance(Request $request)
    {
        $grade = ExamGroupUser::find($request->grade_id);

        if($request->warning == true) {
            $grade->update(['total_tolerance' => $grade->examGroup->total_tolerance, 'is_blocked' => 0]);
        } else {
            $total_tolerance = $grade->total_tolerance > 0 && $grade->total_tolerance != null ? $grade->total_tolerance - 1 : 0 ;
            $is_blocked = $total_tolerance <= 0 ? 1 : 0;
            $grade->update(['total_tolerance' => $total_tolerance, 'is_blocked' => $is_blocked]);
        }
    }

    /**
     * endExam
     *
     * @param  mixed $request
     * @return void
     */
    public function endExam($examId, Request $request)
    {
        DB::beginTransaction();

        try {

            $examGroup = ExamGroup::with([
                'grade' => function ($query) {
                    $query->where('user_id', Auth::user()->id);
                },
                'grade.exam',
            ])->withCount(['exam', 'grade'])->find($examId);

            
            if($examGroup->random_question || $examGroup->random_answer) {
                $path = 'json/user-id-'.Auth::user()->id.'-exam-group-'.$examGroup->id.'-exam-group-updated-at-'.$examGroup->updated_at->format('Ymdhis'). '.json';
            } else {
                $path = 'json/exam-group-'.$examGroup->id.'-exam-group-updated-at-'.$examGroup->updated_at->format('Ymdhis'). '.json';
            }
            
            if (!Storage::exists($path)) {
                return redirect()->route('user.exam-groups.exam-start', $examGroup->id);
            }

            $json = Storage::get($path);

            $gradeAnswer = json_decode($json, true);

            foreach ($examGroup->grade as $grade) {
                $gradeAnswers = array_filter($gradeAnswer, function ($item) use ($grade) {
                    return $item['question_title_id'] === $grade->exam->question_title_id;
                });

                $gradeAnswers = array_map(function ($gradeAnswer) use ($request, $grade) {
                    $filteredData = array_filter($request->myAnswers, function ($item) use ($gradeAnswer) {
                        return $item['question_id'] === $gradeAnswer['question_id'];
                    });
                
                    if (!empty($filteredData)) {
                        $firstMatch = reset($filteredData);
                        $gradeAnswer['answer'] = $firstMatch['answer'];
                        $gradeAnswer['is_correct'] = $this->arraysEqual($firstMatch['answer'], $gradeAnswer['question_answer'] ?? []) ? "Y" : "N";
                    }
                
                    return $gradeAnswer;
                }, $gradeAnswers);     

                $totalCorrectPerSection = array_reduce(range(1, $grade->exam->questionTitle->total_section), function ($carry, $i) use ($gradeAnswers) {
                    $totalCorrect = array_filter($gradeAnswers, function ($var) use ($i) {
                        return ($var['is_correct'] == "Y" && $var['section'] == $i);
                    });
                    $carry[] = count($totalCorrect);
                    return $carry;
                }, []);

                $totalCorrect = array_filter($gradeAnswers, function ($var) {
                    return ($var['is_correct'] === "Y" && !empty($var['answer']));
                });

                $totalAnswer = array_filter($gradeAnswers, function ($var) {
                    return (!empty($var['answer']));
                });

                $totalWrong = array_filter($gradeAnswers, function ($var) {
                    return ($var['is_correct'] === "N");
                });

                $totalQuestionGrade = count($gradeAnswers);
                $count_correct_answer = count($totalCorrect);

                $grade_exam = 0;

                if ($grade->exam->questionTitle->assessment_type == 3) {
                    $grade_exam = array_reduce($totalCorrect, function ($carry, $correct) {
                        return $carry + $correct['correct_point'];
                    }, 0);
                } elseif ($grade->exam->questionTitle->assessment_type == 4) {
                    $grade_exam = array_reduce($totalAnswer, function ($carry, $correct) {
                        return $carry + ( empty($correct['answer']) ? 0 : $correct['point_' . $correct['answer'][0]]);
                    }, 0);
                } else {
                    $grade_exam = round($count_correct_answer / $totalQuestionGrade * ($grade->exam->questionTitle->score_scale ?? 100), 2);
                }

                $gradeAnswers = array_map(function ($item) {
                    unset($item['id']);
                    unset($item['audio']);
                    unset($item['section']);
                    unset($item['option_1']);
                    unset($item['option_2']);
                    unset($item['option_3']);
                    unset($item['option_4']);
                    unset($item['option_5']);
                    unset($item['question']);
                    unset($item['created_at']);
                    unset($item['deleted_at']);
                    unset($item['discussion']);
                    unset($item['deleted_at']);
                    unset($item['updated_at']);
                    unset($item['audio_input']);
                    unset($item['wrong_point']);
                    unset($item['question_order']);
                    unset($item['question_answer']);
                    unset($item['audio_answer_time']);
                    unset($item['question_title_id']);
                    unset($item['audio_played_limit']);
                    unset($item['total_answer_limit']);
                    unset($item['discussion_video']);
                    
                    return $item;
                }, $gradeAnswers);

                $updates = [
                    'end_time' => Carbon::now(),
                    'total_correct' => $count_correct_answer,
                    'grade' => $grade_exam,
                    'is_finished' => 1,
                    'answers' => serialize($gradeAnswers),
                ];

                if($grade->exam->exam_group_id && $examGroup->assessment_type == 2) {
                    $updates['percentage_grade'] = $grade->exam->percentage_grade ?? 0;
                    $updates['final_grade'] = $grade_exam * ($updates['percentage_grade'] / 100);
                } else {
                    $updates['final_grade'] = $grade_exam;
                }

                $grade->update($updates);
            }

            ExamGroupUser::where(['exam_group_id' => $examGroup->id, 'user_id' => Auth::id()])->update([
                'is_finished' => 1,
            ]);

            DB::commit();

            $examGroupUser = ExamGroupUser::where(['exam_group_id' => $examGroup->id, 'user_id' => Auth::user()->id])->first();

            if($examGroupUser) {
                return redirect()->route('user.exam-groups.histories.detail', $examGroupUser->id);
            }

            return redirect()->route('user.exam_group.show', [
                $examGroup->category_id,
                $examGroup->lesson_category_id,
                $examGroup->id,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e], 500);
        }
    }

    public function removeOldFiles()
    {
        $directoryPath = storage_path('app/json');

        if (!File::exists($directoryPath)) {
            File::makeDirectory($directoryPath, 0755, true);
            return;
        }

        $currentDate = Carbon::now();
        $thresholdDate = $currentDate->subDays(7);

        $oldFiles = [];
        $allFiles = File::allFiles($directoryPath);

        foreach ($allFiles as $file) {
            $fileCreationTime = Carbon::createFromTimestamp($file->getCTime());
            if ($fileCreationTime->lessThan($thresholdDate)) {
                $oldFiles[] = $file->getPathname();
            }
        }

        foreach ($oldFiles as $file) {
            File::delete($file);
        }
    }

    public function examGroupStudentExportPdf($examGroupUserId)
    {
        $examGroupUser = ExamGroupUser::where('id', $examGroupUserId)
            ->where('user_id', Auth::id())
            ->where('is_finished', 1)
            ->where('passed', 1)
            ->first();

        if(!$examGroupUser || !$examGroupUser->examGroup || $examGroupUser->examGroup->certificate_print_user == 0) {
            return abort('404');
        }

        $history = ExamGroupUser::with([
            'examGroup.lessonCategory',
            'examGroup.category',
            'examGroup.grade' => function ($query) use($examGroupUser) {
                $query->orderBy('created_at', 'asc');
                $query->where('user_id', $examGroupUser->user_id)
                    ->with([
                        'lesson',
                        'exam.questionTitle',
                    ]);
            },
        ])
        ->find($examGroupUserId);

        $gradeCount = ExamGroup::withCount('grade')->find($history->exam_group_id);

        $pdf = Pdf::loadView('report.pdf.exam_group', [
            'setting' => Setting::first() ?? [],
            'history' => $history,
            'gradeCount' => $gradeCount->grade_count ?? 0
        ]);

        $filename = str_replace(" ", "_", $history->examGroup->lessonCategory->name.'_'.$history->user->name.'.pdf');
        return $pdf->stream($filename);
    }

    public function unblocked(Request $request, $examGroupId, $examGroupUserId)
    {
        try {

            $exam = ExamGroup::find($examGroupId);

            if($request->token == $exam->unblock_token) {
                ExamGroupUser::find($examGroupUserId)->update(['is_blocked' => 0, "total_tolerance" => $exam->total_tolerance]);
                return response()->json([ "success" => true, "message" => "Membuka Blokir Berhasil"], 200);

            } else {
                return response()->json([ "success" => false, "message" => "Kode Tidak Cocok"], 200);
            }

        } catch (\Throwable $th) {
            return response()->json([
                "success" => false,
                "message" => $th->getMessage()
            ]);
        }
    }

    public function finished(Request $request, $examGroupId, $examGroupUserId)
    {
        try {
            $grade = ExamGroupUser::find($examGroupUserId);
            return response()->json([ "success" => true, "is_finished" => $grade->is_finished == 1 ? true : false], 200);

        } catch (\Throwable $th) {
            return response()->json([
                "success" => false,
                "message" => $th->getMessage()
            ]);
        }
    }
}
