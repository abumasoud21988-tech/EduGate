<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessage;
use App\Support\Messaging;
use App\Support\SafeNotify;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /** البريد الوارد: محادثات المستخدم مرتبة حسب آخر رسالة. */
    public function index()
    {
        $user = auth()->user();

        $conversations = $user->conversations()
            ->with(['participants.roles', 'lastMessage'])
            ->withCount(['messages as unread_count' => fn ($q) => $q
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')])
            ->get()
            ->sortByDesc(fn ($c) => $c->lastMessage?->created_at ?? $c->created_at)
            ->values();

        return view('messages.index', compact('conversations'));
    }

    /** عرض محادثة (وتعليمها كمقروءة للمشاهد). */
    public function show(Conversation $conversation)
    {
        $user = auth()->user();
        $this->ensureParticipant($conversation, $user);

        Messaging::markAsRead($conversation, $user);

        $conversation->load('participants.roles');
        $other = $conversation->otherParticipant($user);

        // الأحدث أولاً للترقيم، ثم تُعرض بالترتيب الزمني داخل الصفحة
        $messages = $conversation->messages()
            ->with('sender')
            ->orderByDesc('created_at')
            ->paginate(30);
        $messages->setCollection($messages->getCollection()->reverse()->values());

        return view('messages.show', compact('conversation', 'other', 'messages'));
    }

    /** صفحة رسالة جديدة: منتقي مستلمين (بحث بالاسم، مجمّع حسب الدور). */
    public function create(Request $request)
    {
        $user = auth()->user();
        $search = trim((string) $request->query('q', ''));
        $preselected = null;

        if ($request->query('to')) {
            $preselected = User::find($request->query('to'));
            if (! $preselected || ! Messaging::canMessage($user, $preselected)) {
                $preselected = null;
            }
        }

        $groups = Messaging::allowedRecipients($user);
        if ($search !== '') {
            foreach ($groups as &$group) {
                $group['users'] = $group['users']->filter(
                    fn ($u) => mb_stripos($u->name, $search) !== false || mb_stripos($u->email, $search) !== false
                )->values();
            }
            unset($group);
            $groups = array_values(array_filter($groups, fn ($g) => $g['users']->isNotEmpty()));
        }

        return view('messages.create', compact('groups', 'search', 'preselected'));
    }

    /** إرسال رسالة أولى لمستلم (إنشاء المحادثة إن لم تكن موجودة). */
    public function store(Request $request)
    {
        $user = auth()->user();
        $data = $request->validate([
            'recipient_id' => 'required|integer|exists:users,id',
            'body' => 'required|string|min:1|max:2000',
        ]);

        $recipient = User::findOrFail($data['recipient_id']);
        abort_unless(Messaging::canMessage($user, $recipient), 403, 'لا يمكنك مراسلة هذا المستخدم.');

        $conversation = Messaging::findOrCreateConversation($user, $recipient);
        $this->sendMessage($conversation, $user, $recipient, $data['body']);

        return redirect()->route('messages.show', $conversation)->with('success', 'تم إرسال الرسالة.');
    }

    /** الرد داخل محادثة موجودة. */
    public function reply(Request $request, Conversation $conversation)
    {
        $user = auth()->user();
        $this->ensureParticipant($conversation, $user);

        $data = $request->validate(['body' => 'required|string|min:1|max:2000']);

        $other = $conversation->otherParticipant($user);
        $this->sendMessage($conversation, $user, $other, $data['body']);

        return redirect()->route('messages.show', $conversation)->with('success', 'تم إرسال الرسالة.');
    }

    protected function sendMessage(Conversation $conversation, User $sender, ?User $recipient, string $body): Message
    {
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'body' => $body,
        ]);

        if ($recipient) {
            SafeNotify::send($recipient, new NewMessage($sender, $conversation, mb_substr($body, 0, 100)));
        }

        return $message;
    }

    protected function ensureParticipant(Conversation $conversation, User $user): void
    {
        $isParticipant = $conversation->participants()->where('users.id', $user->id)->exists();
        abort_unless($isParticipant, 403, 'هذه المحادثة ليست لك.');
    }
}
