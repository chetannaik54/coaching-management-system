<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Batch;
use App\Models\Student;
use App\Models\User;
use App\Services\MessageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MessageController extends Controller
{
    protected $messageService;

    public function __construct(MessageService $messageService)
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->messageService = $messageService;
    }

    /**
     * Display a listing of messages
     */
    public function index(Request $request)
    {
        $query = Message::with(['sender', 'recipients'])
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Search by subject or content
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $messages = $query->paginate(15);

        // Get statistics
        $stats = [
            'total' => Message::count(),
            'draft' => Message::draft()->count(),
            'sent' => Message::sent()->count(),
            'scheduled' => Message::scheduled()->count(),
            'failed' => Message::where('status', 'failed')->count(),
        ];

        return view('messages.index', compact('messages', 'stats'));
    }

    /**
     * Show the form for creating a new message
     */
    public function create()
    {
        $batches = Batch::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $students = Student::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $roles = ['student', 'teacher', 'admin'];

        return view('messages.create', compact('batches', 'students', 'roles'));
    }

    /**
     * Store a newly created message
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:announcement,fee_reminder,schedule_change,general',
            'target_type' => 'required|in:all,batch,student,role',
            'target_ids' => 'nullable|array',
            'target_ids.*' => 'integer',
            'delivery_method' => 'required|in:system,email,sms,whatsapp',
            'scheduled_at' => 'nullable|date|after:now',
            'send_now' => 'boolean',
        ]);

        // Validate target_ids based on target_type
        if ($validated['target_type'] !== 'all' && empty($validated['target_ids'])) {
            return back()->withErrors(['target_ids' => 'Please select at least one target.']);
        }

        try {
            DB::beginTransaction();

            $message = Message::create([
                'branch_id' => Auth::user()->branch_id,
                'sender_id' => Auth::id(),
                'subject' => $validated['subject'],
                'content' => $validated['content'],
                'type' => $validated['type'],
                'target_type' => $validated['target_type'],
                'target_ids' => $validated['target_ids'] ?? [],
                'delivery_method' => $validated['delivery_method'],
                'status' => $request->boolean('send_now') ? 'sent' : 'draft',
                'scheduled_at' => $validated['scheduled_at'],
            ]);

            // Generate recipients
            $recipients = $this->messageService->generateRecipients($message);
            $message->update(['total_recipients' => count($recipients)]);

            // Create recipient records
            foreach ($recipients as $recipient) {
                MessageRecipient::create($recipient);
            }

            // Send immediately if requested
            if ($request->boolean('send_now')) {
                $this->messageService->sendMessage($message);
            }

            DB::commit();

            $action = $request->boolean('send_now') ? 'sent' : 'saved as draft';
            return redirect()->route('messages.show', $message)
                ->with('success', "Message {$action} successfully!");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to create message: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified message
     */
    public function show(Message $message)
    {
        $message->load(['sender', 'recipients.user']);

        // Get delivery statistics
        $deliveryStats = [
            'total' => $message->recipients()->count(),
            'pending' => $message->recipients()->where('delivery_status', 'pending')->count(),
            'sent' => $message->recipients()->where('delivery_status', 'sent')->count(),
            'delivered' => $message->recipients()->where('delivery_status', 'delivered')->count(),
            'failed' => $message->recipients()->where('delivery_status', 'failed')->count(),
            'read' => $message->recipients()->where('delivery_status', 'read')->count(),
        ];

        return view('messages.show', compact('message', 'deliveryStats'));
    }

    /**
     * Get message history for a user
     */
    public function history(Request $request)
    {
        $query = Message::with(['sender', 'recipients' => function($q) {
            $q->where('user_id', Auth::id());
        }])
        ->whereHas('recipients', function($q) {
            $q->where('user_id', Auth::id());
        })
        ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by read status
        if ($request->filled('read_status')) {
            if ($request->read_status === 'read') {
                $query->whereHas('recipients', function($q) {
                    $q->where('user_id', Auth::id())
                      ->whereNotNull('read_at');
                });
            } elseif ($request->read_status === 'unread') {
                $query->whereHas('recipients', function($q) {
                    $q->where('user_id', Auth::id())
                      ->whereNull('read_at');
                });
            }
        }

        // Search by subject or content
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $messages = $query->paginate(15);

        // Get statistics for current user
        $stats = [
            'total' => Message::whereHas('recipients', function($q) {
                $q->where('user_id', Auth::id());
            })->count(),
            'unread' => Message::whereHas('recipients', function($q) {
                $q->where('user_id', Auth::id())
                  ->whereNull('read_at');
            })->count(),
            'read' => Message::whereHas('recipients', function($q) {
                $q->where('user_id', Auth::id())
                  ->whereNotNull('read_at');
            })->count(),
        ];

        return view('messages.history', compact('messages', 'stats'));
    }

    /**
     * Mark message as read for current user
     */
    public function markAsRead(Message $message)
    {
        $recipient = $message->recipients()
            ->where('user_id', Auth::id())
            ->first();

        if ($recipient && !$recipient->read_at) {
            $recipient->markAsRead();
        }

        return response()->json(['success' => true]);
    }

    /**
     * Get delivery tracking details for a message
     */
    public function tracking(Message $message)
    {
        $recipients = $message->recipients()
            ->with('user')
            ->orderBy('delivery_status')
            ->orderBy('user_id')
            ->get();

        // Group recipients by status
        $trackingData = [
            'pending' => $recipients->where('delivery_status', 'pending'),
            'sent' => $recipients->where('delivery_status', 'sent'),
            'delivered' => $recipients->where('delivery_status', 'delivered'),
            'failed' => $recipients->where('delivery_status', 'failed'),
            'read' => $recipients->where('delivery_status', 'read'),
        ];

        // Calculate delivery timeline
        $timeline = [];
        
        if ($message->created_at) {
            $timeline[] = [
                'event' => 'Message Created',
                'timestamp' => $message->created_at,
                'description' => "Message created by {$message->sender->name}",
                'icon' => 'create',
                'color' => 'blue'
            ];
        }

        if ($message->sent_at) {
            $timeline[] = [
                'event' => 'Message Sent',
                'timestamp' => $message->sent_at,
                'description' => "Message sent to {$message->total_recipients} recipients",
                'icon' => 'send',
                'color' => 'green'
            ];
        }

        // Add delivery milestones
        $firstDelivery = $recipients->whereNotNull('delivered_at')->sortBy('delivered_at')->first();
        if ($firstDelivery) {
            $timeline[] = [
                'event' => 'First Delivery',
                'timestamp' => $firstDelivery->delivered_at,
                'description' => "First message delivered to {$firstDelivery->user->name}",
                'icon' => 'delivered',
                'color' => 'green'
            ];
        }

        $firstRead = $recipients->whereNotNull('read_at')->sortBy('read_at')->first();
        if ($firstRead) {
            $timeline[] = [
                'event' => 'First Read',
                'timestamp' => $firstRead->read_at,
                'description' => "First message read by {$firstRead->user->name}",
                'icon' => 'read',
                'color' => 'purple'
            ];
        }

        // Sort timeline by timestamp
        usort($timeline, function($a, $b) {
            return $a['timestamp']->timestamp - $b['timestamp']->timestamp;
        });

        return view('messages.tracking', compact('message', 'trackingData', 'timeline'));
    }

    /**
     * Show the form for editing the message
     */
    public function edit(Message $message)
    {
        // Only allow editing draft messages
        if (!$message->isDraft()) {
            return redirect()->route('messages.show', $message)
                ->with('error', 'Only draft messages can be edited.');
        }

        $batches = Batch::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $students = Student::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $roles = ['student', 'teacher', 'admin'];

        return view('messages.edit', compact('message', 'batches', 'students', 'roles'));
    }

    /**
     * Update the specified message
     */
    public function update(Request $request, Message $message)
    {
        // Only allow updating draft messages
        if (!$message->isDraft()) {
            return redirect()->route('messages.show', $message)
                ->with('error', 'Only draft messages can be updated.');
        }

        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:announcement,fee_reminder,schedule_change,general',
            'target_type' => 'required|in:all,batch,student,role',
            'target_ids' => 'nullable|array',
            'target_ids.*' => 'integer',
            'delivery_method' => 'required|in:system,email,sms,whatsapp',
            'scheduled_at' => 'nullable|date|after:now',
            'send_now' => 'boolean',
        ]);

        // Validate target_ids based on target_type
        if ($validated['target_type'] !== 'all' && empty($validated['target_ids'])) {
            return back()->withErrors(['target_ids' => 'Please select at least one target.']);
        }

        try {
            DB::beginTransaction();

            // Update message
            $message->update([
                'subject' => $validated['subject'],
                'content' => $validated['content'],
                'type' => $validated['type'],
                'target_type' => $validated['target_type'],
                'target_ids' => $validated['target_ids'] ?? [],
                'delivery_method' => $validated['delivery_method'],
                'status' => $request->boolean('send_now') ? 'sent' : 'draft',
                'scheduled_at' => $validated['scheduled_at'],
            ]);

            // Regenerate recipients
            $message->recipients()->delete();
            $recipients = $this->messageService->generateRecipients($message);
            $message->update(['total_recipients' => count($recipients)]);

            foreach ($recipients as $recipient) {
                MessageRecipient::create($recipient);
            }

            // Send immediately if requested
            if ($request->boolean('send_now')) {
                $this->messageService->sendMessage($message);
            }

            DB::commit();

            $action = $request->boolean('send_now') ? 'sent' : 'updated';
            return redirect()->route('messages.show', $message)
                ->with('success', "Message {$action} successfully!");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to update message: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified message
     */
    public function destroy(Message $message)
    {
        // Only allow deleting draft messages
        if (!$message->isDraft()) {
            return redirect()->route('messages.index')
                ->with('error', 'Only draft messages can be deleted.');
        }

        try {
            $message->recipients()->delete();
            $message->delete();

            return redirect()->route('messages.index')
                ->with('success', 'Message deleted successfully!');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to delete message: ' . $e->getMessage()]);
        }
    }

    /**
     * Send a draft message
     */
    public function send(Message $message)
    {
        if (!$message->isDraft()) {
            return redirect()->route('messages.show', $message)
                ->with('error', 'Only draft messages can be sent.');
        }

        try {
            $this->messageService->sendMessage($message);

            return redirect()->route('messages.show', $message)
                ->with('success', 'Message sent successfully!');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to send message: ' . $e->getMessage()]);
        }
    }

    /**
     * Retry failed message deliveries
     */
    public function retry(Message $message)
    {
        try {
            $retryCount = $this->messageService->retryFailedDeliveries($message);

            return redirect()->route('messages.show', $message)
                ->with('success', "Retrying delivery for {$retryCount} failed recipients.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to retry deliveries: ' . $e->getMessage()]);
        }
    }

    /**
     * Get recipients for AJAX requests
     */
    public function getRecipients(Request $request)
    {
        $targetType = $request->get('target_type');
        $targetIds = $request->get('target_ids', []);

        if ($targetType === 'all') {
            $count = User::where('branch_id', Auth::user()->branch_id)->count();
            return response()->json(['count' => $count, 'recipients' => []]);
        }

        $recipients = $this->messageService->getTargetUsers($targetType, $targetIds);
        
        return response()->json([
            'count' => count($recipients),
            'recipients' => collect($recipients)->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->roles->first()->name ?? 'user',
                ];
            })->toArray()
        ]);
    }
}
