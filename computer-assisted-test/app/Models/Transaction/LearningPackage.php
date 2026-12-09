<?php

namespace App\Models\Transaction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Uuid;
use App\Models\UserAccess;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class LearningPackage extends Model
{
    use HasFactory, Uuid, LogsActivity;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'title',
        'description',
        'thumbnail',
        'price_before_discount',
        'price_after_discount',
        'active_period',
        'period_type',
        'is_active',
    ];

    public const ITEM_TYPES = [
        'tryout' => \App\Models\Exam\ExamGroup::class,
        'exam' => \App\Models\Exam\Exam::class,
        'module' => \App\Models\Material\Module::class,
        'video_module' => \App\Models\Material\VideoModule::class,
        'course' => \App\Models\Course\Course::class,
        'classroom' => \App\Models\Material\Classroom::class,
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('LearningPackage')
            ->setDescriptionForEvent(fn(string $eventName) => "LearningPackage model has been {$eventName}");
    }

    public function items()
    {
        return $this->hasMany(LearningPackageItem::class, 'learning_package_id');
    }

    public function category()
    {
        return $this->belongsTo(\App\Models\MasterData\Category::class, 'category_id');
    }

    public function userAccess()
    {
        return $this->morphMany(UserAccess::class, 'access')
            ->where('user_id', Auth::id())
            ->where(function ($query) {
                $query->whereNull('expired_date')
                    ->orWhere('expired_date', '>', Carbon::now());
            });
    }

    public function userAccessAll()
    {
        return $this->morphMany(UserAccess::class, 'access');
    }

    public static function userHasAccessTo($userId, string $itemType, $itemId): bool
    {
        if (!$userId || !$itemId) {
            return false;
        }

        $now = Carbon::now();

        $directAccess = UserAccess::where('user_id', $userId)
            ->where('access_type', $itemType)
            ->where('access_id', (string) $itemId)
            ->where(function ($query) use ($now) {
                $query->whereNull('expired_date')
                    ->orWhere('expired_date', '>', $now);
            })
            ->exists();

        if ($directAccess) {
            return true;
        }

        $packageIds = UserAccess::where('user_id', $userId)
            ->where('access_type', self::class)
            ->where(function ($query) use ($now) {
                $query->whereNull('expired_date')
                    ->orWhere('expired_date', '>', $now);
            })
            ->pluck('access_id');

        if ($packageIds->isEmpty()) {
            return false;
        }

        return LearningPackageItem::whereIn('learning_package_id', $packageIds)
            ->where('item_type', $itemType)
            ->where('item_id', (string) $itemId)
            ->exists();
    }
}
