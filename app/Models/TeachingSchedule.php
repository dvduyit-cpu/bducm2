<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeachingSchedule extends Model
{
    public const SESSIONS = ['morning' => ['label' => 'Sáng'], 'afternoon' => ['label' => 'Chiều'], 'evening' => ['label' => 'Tối']];

    protected $fillable = ['teaching_date', 'session', 'start_period', 'end_period', 'start_time', 'end_time', 'period_minutes', 'period_count', 'language_class_id', 'class_name', 'teacher_user_id', 'external_teacher_name', 'content', 'room', 'notes'];
    protected $casts = ['teaching_date' => 'date', 'start_period' => 'integer', 'end_period' => 'integer'];

    public function languageClass() { return $this->belongsTo(LanguageClass::class)->withTrashed(); }
    public function teacher() { return $this->belongsTo(User::class, 'teacher_user_id')->withTrashed(); }
}
