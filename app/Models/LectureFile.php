<?php

namespace App\Models;

use App\Observers\LectureFileObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

use Illuminate\Database\Eloquent\Model;

// التطبيق العملي 7: Observer يحذف الملفات المرفقة تلقائياً عند حذف السجل
#[ObservedBy(LectureFileObserver::class)]
class LectureFile extends Model
{
    protected $fillable = ['lecture_id', 'file_name', 'file_path', 'file_type', 'file_size'];

    public function lecture()
    {
        return $this->belongsTo(Lecture::class);
    }
}
