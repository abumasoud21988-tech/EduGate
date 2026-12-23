<?php

namespace App\Http\Controllers;

use App\Models\CourseSection;
use App\Models\ForumPost;
use App\Models\ForumTopic;
use App\Notifications\SectionAnnouncement;
use App\Support\SafeNotify;
use App\Support\SupervisorScope;
use Illuminate\Http\Request;

class ForumController extends Controller
{
    /** شعبي (شعب المستخدم) — الصفحة التي تشير إليها روابط القائمة الجانبية. */
    public function mySections()
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            $sections = CourseSection::with(['course', 'semester', 'instructor'])->orderBy('id')->paginate(10);
        } elseif ($user->hasRole('supervisor')) {
            $sections = SupervisorScope::sectionsQuery($user)->with(['course', 'semester', 'instructor'])->orderBy('id')->paginate(10);
        } elseif ($user->hasRole('instructor')) {
            $sections = $user->taughtSections()->with(['course', 'semester', 'instructor'])->orderBy('id')->paginate(10);
        } else {
            $sections = $user->enrolledSections()->with(['course', 'semester', 'instructor'])->orderBy('id')->paginate(10);
        }

        $sections->loadCount('forumTopics');
        $sections->load(['forumTopics' => fn ($q) => $q->latest('updated_at')->limit(1)]);

        return view('forum.my', compact('sections'));
    }

    /** قائمة مواضيع منتدى شعبة. */
    public function index(Request $request, CourseSection $section)
    {
        $this->authorize('view', $section);

        $search = trim((string) $request->query('q', ''));
        $topics = $section->forumTopics()
            ->with(['author'])
            ->withCount('posts')
            ->when($search !== '', fn ($q) => $q->where(function ($qq) use ($search) {
                $qq->whereLike('title', "%{$search}%")->orWhereLike('body', "%{$search}%");
            }))
            ->orderByDesc('is_pinned')
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('forum.index', compact('section', 'topics', 'search'));
    }

    public function create(CourseSection $section)
    {
        $this->authorize('view', $section);
        $this->ensureCanPost($section);
        return view('forum.create', compact('section'));
    }

    public function store(Request $request, CourseSection $section)
    {
        $this->authorize('view', $section);
        $this->ensureCanPost($section);

        $data = $request->validate([
            'title' => 'required|string|min:3|max:200',
            'body' => 'required|string|min:1|max:5000',
        ]);

        $topic = ForumTopic::create([
            'section_id' => $section->id,
            'user_id' => auth()->id(),
            'title' => $data['title'],
            'body' => $data['body'],
        ]);

        // إشعار دكتور الشعبة بموضوع جديد (إلا إذا كان هو الكاتب)
        if ($section->instructor_id && $section->instructor_id !== auth()->id()) {
            SafeNotify::send($section->instructor, new SectionAnnouncement(
                'موضوع جديد في منتدى الشعبة',
                'كتب ' . auth()->user()->name . ' موضوعاً جديداً: ' . $topic->title,
                $section->id
            ));
        }

        return redirect()->route('forum.show', [$section, $topic])->with('success', 'تم إنشاء الموضوع.');
    }

    /** عرض موضوع وردوده (الردود الرئيسية 20 في الصفحة، والردود المتفرعة تحتها). */
    public function show(CourseSection $section, ForumTopic $topic)
    {
        $this->authorize('view', $section);
        $this->ensureTopicOfSection($section, $topic);

        // عداد المشاهدات: مرة واحدة لكل موضوع في الجلسة، ولا يُحسب مشاهدة الكاتب نفسه
        $viewKey = 'forum_viewed_' . $topic->id;
        if (auth()->id() !== $topic->user_id && ! session()->has($viewKey)) {
            $topic->increment('views_count');
            session()->put($viewKey, true);
        }

        $posts = $topic->posts()
            ->whereNull('parent_id')
            ->with(['author', 'replies.author'])
            ->orderBy('created_at')
            ->paginate(20);

        return view('forum.show', compact('section', 'topic', 'posts'));
    }

    public function edit(CourseSection $section, ForumTopic $topic)
    {
        $this->authorize('view', $section);
        $this->ensureTopicOfSection($section, $topic);
        $this->ensureCanModerate($section, $topic);
        return view('forum.edit-topic', compact('section', 'topic'));
    }

    public function update(Request $request, CourseSection $section, ForumTopic $topic)
    {
        $this->authorize('view', $section);
        $this->ensureTopicOfSection($section, $topic);
        $this->ensureCanModerate($section, $topic);

        $data = $request->validate([
            'title' => 'required|string|min:3|max:200',
            'body' => 'required|string|min:1|max:5000',
        ]);
        $topic->update($data);

        return redirect()->route('forum.show', [$section, $topic])->with('success', 'تم تحديث الموضوع.');
    }

    public function destroy(CourseSection $section, ForumTopic $topic)
    {
        $this->authorize('view', $section);
        $this->ensureTopicOfSection($section, $topic);
        $this->ensureCanDeleteTopic($section);

        $topic->delete(); // الردود تُحذف تلقائياً (cascade)

        return redirect()->route('forum.index', $section)->with('success', 'تم حذف الموضوع وردوده.');
    }

    public function storePost(Request $request, CourseSection $section, ForumTopic $topic)
    {
        $this->authorize('view', $section);
        $this->ensureTopicOfSection($section, $topic);
        $this->ensureCanPost($section);

        if ($topic->is_locked) {
            return back()->withErrors(['body' => 'هذا الموضوع مغلق، لا يمكن إضافة ردود جديدة.']);
        }

        $data = $request->validate([
            'body' => 'required|string|min:1|max:5000',
            'parent_id' => 'nullable|integer|exists:forum_posts,id',
        ]);

        $parent = null;
        if (! empty($data['parent_id'])) {
            $parent = ForumPost::where('id', $data['parent_id'])->where('topic_id', $topic->id)->first();
            if (! $parent) {
                return back()->withErrors(['body' => 'الرد المطلوب غير موجود.']);
            }
        }

        ForumPost::create([
            'topic_id' => $topic->id,
            'user_id' => auth()->id(),
            'parent_id' => $parent?->id,
            'body' => $data['body'],
        ]);

        // تحديث وقت آخر نشاط في الموضوع (لترتيب القائمة حسب النشاط)
        $topic->touch();

        // إشعار صاحب الموضوع والمشاركين السابقين (ما عدا كاتب الرد نفسه)
        $notifyIds = ForumPost::where('topic_id', $topic->id)
            ->whereNotNull('user_id')
            ->distinct()->pluck('user_id')
            ->merge([$topic->user_id])
            ->unique()
            ->reject(fn ($id) => $id === auth()->id() || $id === null)
            ->values();

        if ($notifyIds->isNotEmpty()) {
            $recipients = \App\Models\User::whereIn('id', $notifyIds)->get();
            foreach ($recipients as $recipient) {
                SafeNotify::send($recipient, new SectionAnnouncement(
                    'رد جديد في المنتدى: ' . $topic->title,
                    'كتب ' . auth()->user()->name . ' رداً جديداً في موضوع "' . $topic->title . '"',
                    $section->id
                ));
            }
        }

        return redirect()->route('forum.show', [$section, $topic])->with('success', 'تم إضافة الرد.');
    }

    public function editPost(CourseSection $section, ForumTopic $topic, ForumPost $post)
    {
        $this->authorize('view', $section);
        $this->ensureTopicOfSection($section, $topic);
        $this->ensurePostOfTopic($topic, $post);
        $this->ensureCanModeratePost($section, $post);
        return view('forum.edit-post', compact('section', 'topic', 'post'));
    }

    public function updatePost(Request $request, CourseSection $section, ForumTopic $topic, ForumPost $post)
    {
        $this->authorize('view', $section);
        $this->ensureTopicOfSection($section, $topic);
        $this->ensurePostOfTopic($topic, $post);
        $this->ensureCanModeratePost($section, $post);

        $data = $request->validate(['body' => 'required|string|min:1|max:5000']);
        $post->update($data);

        return redirect()->route('forum.show', [$section, $topic])->with('success', 'تم تحديث الرد.');
    }

    public function destroyPost(CourseSection $section, ForumTopic $topic, ForumPost $post)
    {
        $this->authorize('view', $section);
        $this->ensureTopicOfSection($section, $topic);
        $this->ensurePostOfTopic($topic, $post);
        $this->ensureCanModeratePost($section, $post);

        $post->delete(); // الردود المتفرعة تحته تُحذف تلقائياً (cascade)

        return redirect()->route('forum.show', [$section, $topic])->with('success', 'تم حذف الرد.');
    }

    /** تثبيت / إلغاء تثبيت الموضوع (دكتور الشعبة فقط). */
    public function togglePin(CourseSection $section, ForumTopic $topic)
    {
        $this->authorize('manage', $section);
        $this->ensureTopicOfSection($section, $topic);
        $topic->update(['is_pinned' => ! $topic->is_pinned]);
        return back()->with('success', $topic->is_pinned ? 'تم تثبيت الموضوع.' : 'تم إلغاء تثبيت الموضوع.');
    }

    /** قفل / فتح الموضوع (دكتور الشعبة فقط). */
    public function toggleLock(CourseSection $section, ForumTopic $topic)
    {
        $this->authorize('manage', $section);
        $this->ensureTopicOfSection($section, $topic);
        $topic->update(['is_locked' => ! $topic->is_locked]);
        return back()->with('success', $topic->is_locked ? 'تم قفل الموضوع.' : 'تم فتح الموضوع.');
    }

    /** الكتابة في المنتدى: الطالب المسجل في الشعبة أو دكتورها فقط. */
    protected function ensureCanPost(CourseSection $section): void
    {
        $user = auth()->user();
        $canPost = ($user->hasRole('instructor') && $user->isInstructorOf($section))
            || ($user->hasRole('student') && $user->isEnrolledIn($section));
        abort_unless($canPost, 403, 'لا يمكنك الكتابة في منتدى هذه الشعبة.');
    }

    /** تعديل/حذف موضوع: كاتبه أو دكتور الشعبة. */
    protected function ensureCanModerate(CourseSection $section, ForumTopic $topic): void
    {
        $user = auth()->user();
        $can = $topic->user_id === $user->id || ($user->hasRole('instructor') && $user->isInstructorOf($section));
        abort_unless($can, 403);
    }

    /** حذف موضوع: دكتور الشعبة فقط — كاتب الموضوع (إن كان طالباً) لا يحذفه،
     *  لأن الحذف يمسح معه ردود الآخرين (ومنها ردود الدكتور) عبر الـ cascade. */
    protected function ensureCanDeleteTopic(CourseSection $section): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole('instructor') && $user->isInstructorOf($section), 403);
    }

    /** تعديل/حذف رد: كاتبه أو دكتور الشعبة. */
    protected function ensureCanModeratePost(CourseSection $section, ForumPost $post): void
    {
        $user = auth()->user();
        $can = $post->user_id === $user->id || ($user->hasRole('instructor') && $user->isInstructorOf($section));
        abort_unless($can, 403);
    }

    protected function ensureTopicOfSection(CourseSection $section, ForumTopic $topic): void
    {
        abort_unless((int) $topic->section_id === (int) $section->id, 404);
    }

    protected function ensurePostOfTopic(ForumTopic $topic, ForumPost $post): void
    {
        abort_unless((int) $post->topic_id === (int) $topic->id, 404);
    }
}
