<?php

namespace App\Support;

use App\Models\Conversation;
use App\Models\ConversationUser;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Collection;

class Messaging
{
    /** تسمية دور المستخدم للعرض في منتقي المستلمين. */
    public static function roleLabel(User $user): string
    {
        return $user->hasRole('admin') ? 'مدير النظام'
            : ($user->hasRole('supervisor') ? 'المشرف الأكاديمي'
            : ($user->hasRole('instructor') ? 'الدكتور' : 'الطالب'));
    }

    /**
     * المستلمون المسموحون لمستخدم — مجموعات حسب الدور:
     * [ ['label' => 'الدكاترة', 'users' => Collection], ... ]
     * القواعد: الطالب ← دكاترة شعبه + مشرف كليته + الأدمن؛
     * الدكتور ← طلاب شعبه + باقي الدكاترة + مشرفو كليته + الأدمن؛
     * المشرف ← أي شخص في كليته + الأدمن؛ الأدمن ← الجميع.
     */
    public static function allowedRecipients(User $user): array
    {
        $active = fn ($q) => $q->where('status', 'active')->where('id', '!=', $user->id);

        if ($user->hasRole('admin')) {
            $all = User::where($active)->with('roles')->orderBy('name')->get();
            return static::groupByRole($all);
        }

        if ($user->hasRole('supervisor')) {
            $collegeId = SupervisorScope::collegeId($user);
            $users = collect();
            if ($collegeId) {
                $users = $users->merge(static::usersInCollege($collegeId, $active));
            }
            $users = $users->merge(User::whereHas('roles', fn ($q) => $q->where('slug', 'admin'))->where($active)->get());
            return static::groupByRole($users->unique('id')->sortBy('name')->values());
        }

        if ($user->hasRole('instructor')) {
            $students = User::whereHas('enrollments', fn ($q) => $q->whereIn('course_section_id', $user->taughtSections()->pluck('id'))->where('status', 'active'))
                ->whereHas('roles', fn ($q) => $q->where('slug', 'student'))
                ->where($active)->get();
            $instructors = User::whereHas('roles', fn ($q) => $q->where('slug', 'instructor'))->where($active)->get();
            $supervisors = User::whereHas('roles', fn ($q) => $q->where('slug', 'supervisor'))
                ->where(function ($q) use ($user) {
                    $q->where('college_id', $user->college_id)
                        ->orWhereHas('department', fn ($dq) => $dq->where('college_id', $user->college_id));
                })->where($active)->get();
            $admins = User::whereHas('roles', fn ($q) => $q->where('slug', 'admin'))->where($active)->get();
            return static::groupByRole($students->merge($instructors)->merge($supervisors)->merge($admins)->unique('id')->sortBy('name')->values());
        }

        // طالب
        $sectionIds = $user->enrolledSections()->wherePivot('status', 'active')->pluck('course_sections.id');
        $instructors = User::whereIn('id', function ($q) use ($sectionIds) {
            $q->select('instructor_id')->from('course_sections')->whereIn('id', $sectionIds)->whereNotNull('instructor_id');
        })->where($active)->get();
        $supervisors = collect();
        if ($user->college_id) {
            $supervisors = User::whereHas('roles', fn ($q) => $q->where('slug', 'supervisor'))
                ->where(function ($q) use ($user) {
                    $q->where('college_id', $user->college_id)
                        ->orWhereHas('department', fn ($dq) => $dq->where('college_id', $user->college_id));
                })->where($active)->get();
        }
        $admins = User::whereHas('roles', fn ($q) => $q->where('slug', 'admin'))->where($active)->get();
        return static::groupByRole($instructors->merge($supervisors)->merge($admins)->unique('id')->sortBy('name')->values());
    }

    /** هل يحق لـ $from مراسلة $to؟ (فحص من جهة المُرسل، حسب القواعد أعلاه). */
    public static function canMessage(User $from, User $to): bool
    {
        if ((int) $from->id === (int) $to->id || $to->status !== 'active') {
            return false;
        }
        foreach (static::allowedRecipients($from) as $group) {
            if ($group['users']->contains('id', $to->id)) {
                return true;
            }
        }
        return false;
    }

    /** محادثة ثنائية بين مستخدمَين (إيجاد أو إنشاء). */
    public static function findOrCreateConversation(User $a, User $b): Conversation
    {
        $ids = ConversationUser::select('conversation_id')
            ->whereIn('user_id', [$a->id, $b->id])
            ->groupBy('conversation_id')
            ->havingRaw('COUNT(DISTINCT user_id) = 2')
            ->pluck('conversation_id');

        $conv = Conversation::where('type', 'direct')
            ->whereIn('id', $ids)
            ->whereDoesntHave('participants', fn ($q) => $q->whereNotIn('users.id', [$a->id, $b->id]))
            ->first();

        if (! $conv) {
            $conv = Conversation::create(['type' => 'direct']);
            $conv->participants()->attach([$a->id, $b->id]);
        }

        return $conv;
    }

    /** عدد الرسائل غير المقروءة لمستخدم (استعلامان خفيфан للشارة الجانبية). */
    public static function unreadCount(User $user): int
    {
        $ids = ConversationUser::where('user_id', $user->id)->pluck('conversation_id');
        if ($ids->isEmpty()) {
            return 0;
        }
        return Message::whereIn('conversation_id', $ids)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    /** تعليم محادثة كمقروءة للمشاهد: آخر قراءة + read_at على رسائل الطرف الآخر. */
    public static function markAsRead(Conversation $conv, User $user): void
    {
        ConversationUser::where('conversation_id', $conv->id)
            ->where('user_id', $user->id)
            ->update(['last_read_at' => now()]);
        Message::where('conversation_id', $conv->id)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /** كل المستخدمين النشطين في كلية (طلاب + دكاترة + مشرفون). */
    protected static function usersInCollege(int $collegeId, callable $active): Collection
    {
        return User::where($active)
            ->where(function ($q) use ($collegeId) {
                $q->where('college_id', $collegeId)
                    ->orWhereHas('department', fn ($dq) => $dq->where('college_id', $collegeId));
            })
            ->with('roles')->orderBy('name')->get();
    }

    protected static function groupByRole(Collection $users): array
    {
        $order = ['مدير النظام' => 0, 'المشرف الأكاديمي' => 1, 'الدكتور' => 2, 'الطالب' => 3];
        $groups = [];
        foreach ($users as $u) {
            $label = static::roleLabel($u);
            $groups[$label] ??= ['label' => $label, 'users' => collect()];
            $groups[$label]['users']->push($u);
        }
        uksort($groups, fn ($a, $b) => ($order[$a] ?? 9) <=> ($order[$b] ?? 9));
        return array_values($groups);
    }
}
