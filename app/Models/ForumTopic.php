<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForumTopic extends Model
{
    protected $fillable = ['section_id', 'user_id', 'title', 'body', 'is_pinned', 'is_locked', 'views_count'];

    protected function casts(): array
    {
        return ['is_pinned' => 'boolean', 'is_locked' => 'boolean'];
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function posts()
    {
        return $this->hasMany(ForumPost::class, 'topic_id');
    }

    public function authorName(): string
    {
        return $this->author?->name ?? 'مستخدم محذوف';
    }

    /** آخر نشاط في الموضوع: آخر رد أو تحديث الموضوع نفسه. */
    public function lastActivityAt()
    {
        $lastPost = $this->posts()->max('created_at');
        $lastPost = $lastPost ? \Illuminate\Support\Carbon::parse($lastPost) : null;
        return $lastPost && $lastPost->greaterThan($this->updated_at) ? $lastPost : $this->updated_at;
    }
}
