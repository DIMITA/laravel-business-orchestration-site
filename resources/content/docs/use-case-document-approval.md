# Document Approval Workflow Use Case

Complete example of building a sophisticated document approval workflow with multiple approver levels, audit trails, and version control.

## Overview

This use case demonstrates how to implement a multi-step document approval process with workflow states, event sourcing for audit trails, and version control for document snapshots.

## Architecture

```
Document Submission
    ↓
Workflow (Approval states)
    ↓
Rule Engine (Routing to approvers)
    ↓
Event Sourcing (Audit trail)
    ↓
Sync Engine (Multi-device awareness)
    ↓
Version Engine (Document snapshots)
```

## Workflow States

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Dimita\BusinessOrchestration\Traits\HasVersions;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class Document extends Model
{
    use HasVersions;

    protected $fillable = ['title', 'content', 'author_id', 'status', 'category'];

    protected static function booted()
    {
        static::created(function ($document) {
            // Create approval workflow
            BusinessOrchestration::workflow()->createWorkflow([
                'name' => 'DocumentApproval',
                'entity_type' => 'document',
                'entity_id' => $document->id,
                'initial_state' => 'draft',
                'states' => [
                    'draft' => ['label' => 'Draft'],
                    'submitted' => ['label' => 'Awaiting First Review'],
                    'under_review' => ['label' => 'Under Review'],
                    'changes_requested' => ['label' => 'Changes Requested'],
                    'pending_final' => ['label' => 'Pending Final Approval'],
                    'approved' => ['label' => 'Approved'],
                    'published' => ['label' => 'Published'],
                    'archived' => ['label' => 'Archived'],
                    'rejected' => ['label' => 'Rejected'],
                ],
                'transitions' => [
                    'submit' => [
                        'from' => 'draft',
                        'to' => 'submitted',
                        'guard' => fn($wf, $data) => Document::find($data['entity_id'])->content !== null,
                    ],
                    'start_review' => [
                        'from' => 'submitted',
                        'to' => 'under_review',
                    ],
                    'request_changes' => [
                        'from' => ['under_review', 'pending_final'],
                        'to' => 'changes_requested',
                    ],
                    'resubmit' => [
                        'from' => 'changes_requested',
                        'to' => 'submitted',
                    ],
                    'recommend_approve' => [
                        'from' => 'under_review',
                        'to' => 'pending_final',
                    ],
                    'approve' => [
                        'from' => ['submitted', 'pending_final'],
                        'to' => 'approved',
                        'guard' => fn($wf, $data) => auth()->user()->hasRole('final_approver'),
                    ],
                    'reject' => [
                        'from' => ['under_review', 'pending_final'],
                        'to' => 'rejected',
                        'guard' => fn($wf, $data) => auth()->user()->hasRole(['reviewer', 'final_approver']),
                    ],
                    'publish' => [
                        'from' => 'approved',
                        'to' => 'published',
                        'guard' => fn($wf, $data) => auth()->user()->hasRole('publisher'),
                    ],
                    'archive' => [
                        'from' => ['approved', 'published'],
                        'to' => 'archived',
                    ],
                ],
            ]);

            // Log creation
            BusinessOrchestration::eventSourcing()->storeEvent(
                'DocumentCreated',
                Document::class,
                $document->id,
                ['author_id' => $document->author_id, 'category' => $document->category]
            );
        });

        static::updated(function ($document) {
            if ($document->isDirty('content')) {
                BusinessOrchestration::eventSourcing()->storeEvent(
                    'DocumentContentChanged',
                    Document::class,
                    $document->id,
                    ['changes' => $document->getChanges()]
                );
            }
        });
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function approvals()
    {
        return $this->hasMany(DocumentApproval::class);
    }

    public function comments()
    {
        return $this->hasMany(DocumentComment::class);
    }
}
```

## Approval Routing

```php
namespace App\Services;

use App\Models\Document;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class ApprovalRoutingService
{
    public function routeForApproval(Document $document): array
    {
        // Evaluate rules to determine approvers
        $category = $document->category;

        $approversRule = BusinessOrchestration::rule()->evaluate(
            "approvers_for_category_{$category}",
            [
                'category' => $category,
                'content_length' => strlen($document->content),
                'author' => ['department' => $document->author->department],
            ]
        );

        // Get approver groups based on category
        $approverGroups = $this->getApproverGroups($category);

        // Create approval records
        $approvals = [];
        foreach ($approverGroups as $index => $group) {
            $approvals[] = DocumentApproval::create([
                'document_id' => $document->id,
                'approver_role' => $group['role'],
                'level' => $group['level'],
                'order' => $group['order'],
                'status' => 'pending',
                'assigned_at' => now(),
            ]);
        }

        // Log routing decision
        BusinessOrchestration::eventSourcing()->storeEvent(
            'DocumentRoutedForApproval',
            Document::class,
            $document->id,
            ['approver_groups' => $approverGroups->count()]
        );

        return $approvals;
    }

    private function getApproverGroups($category)
    {
        // Get approval chain from config
        $chains = config('approval-chains', []);

        return collect($chains[$category] ?? [])->map(function ($group, $index) {
            return [
                'role' => $group['role'],
                'level' => $index,
                'order' => $index,
            ];
        });
    }
}
```

## Approval Process

```php
namespace App\Services;

use App\Models\Document;
use App\Models\DocumentApproval;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class DocumentApprovalService
{
    public function submitForApproval(Document $document)
    {
        // Create version before submission
        $version = BusinessOrchestration::version()->createVersion(
            $document,
            'Document submitted for approval'
        );

        // Route for approval
        $routingService = new ApprovalRoutingService();
        $approvals = $routingService->routeForApproval($document);

        // Update workflow
        $workflow = BusinessOrchestration::workflow()->getWorkflow('document', $document->id);
        BusinessOrchestration::workflow()->transition($workflow->id, 'submit');

        // Log event
        BusinessOrchestration::eventSourcing()->storeEvent(
            'DocumentSubmittedForApproval',
            Document::class,
            $document->id,
            [
                'version_id' => $version->id,
                'approval_count' => $approvals->count(),
            ]
        );

        return ['success' => true, 'approvals' => $approvals];
    }

    public function approveDocument(Document $document, User $approver, string $comments = null)
    {
        // Verify approver has permission
        if (!$this->canApprove($document, $approver)) {
            throw new \Exception('User not authorized to approve this document');
        }

        // Get current approval level
        $currentApproval = $document->approvals()
            ->where('status', 'pending')
            ->orderBy('level')
            ->first();

        if (!$currentApproval) {
            throw new \Exception('No pending approvals for this document');
        }

        // Update approval
        $currentApproval->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'comments' => $comments,
        ]);

        // Check if all approvals at this level are complete
        $remainingAtLevel = DocumentApproval::where('document_id', $document->id)
            ->where('level', $currentApproval->level)
            ->where('status', 'pending')
            ->count();

        $workflow = BusinessOrchestration::workflow()->getWorkflow('document', $document->id);

        if ($remainingAtLevel === 0) {
            // Move to next level or final approval
            $nextLevel = DocumentApproval::where('document_id', $document->id)
                ->where('level', '>', $currentApproval->level)
                ->orderBy('level')
                ->first();

            if ($nextLevel) {
                BusinessOrchestration::workflow()->transition($workflow->id, 'recommend_approve');
                $state = 'pending_final';
            } else {
                BusinessOrchestration::workflow()->transition($workflow->id, 'approve');
                $state = 'approved';
            }
        } else {
            $state = 'under_review';
        }

        $document->update(['status' => $state]);

        // Notify next approvers
        $this->notifyNextApprovers($document);

        // Log event
        BusinessOrchestration::eventSourcing()->storeEvent(
            'DocumentApproved',
            Document::class,
            $document->id,
            [
                'approved_by' => $approver->id,
                'level' => $currentApproval->level,
                'comments' => $comments,
            ]
        );

        return ['success' => true, 'next_state' => $state];
    }

    public function requestChanges(Document $document, User $reviewer, string $reason)
    {
        // Create version before marking changes requested
        $version = BusinessOrchestration::version()->createVersion(
            $document,
            "Changes requested by {$reviewer->name}: {$reason}"
        );

        // Update workflow
        $workflow = BusinessOrchestration::workflow()->getWorkflow('document', $document->id);
        BusinessOrchestration::workflow()->transition($workflow->id, 'request_changes');

        $document->update(['status' => 'changes_requested']);

        // Create comment
        DocumentComment::create([
            'document_id' => $document->id,
            'user_id' => $reviewer->id,
            'comment' => $reason,
            'type' => 'revision_request',
        ]);

        // Reset approvals
        $document->approvals()->where('status', 'pending')->update(['status' => 'expired']);

        // Log event
        BusinessOrchestration::eventSourcing()->storeEvent(
            'ChangesRequested',
            Document::class,
            $document->id,
            [
                'requested_by' => $reviewer->id,
                'reason' => $reason,
                'version_id' => $version->id,
            ]
        );

        return ['success' => true];
    }

    public function rejectDocument(Document $document, User $reviewer, string $reason)
    {
        // Create version
        BusinessOrchestration::version()->createVersion(
            $document,
            "Document rejected by {$reviewer->name}: {$reason}"
        );

        // Update workflow
        $workflow = BusinessOrchestration::workflow()->getWorkflow('document', $document->id);
        BusinessOrchestration::workflow()->transition($workflow->id, 'reject');

        $document->update(['status' => 'rejected']);

        // Update all pending approvals
        $document->approvals()->where('status', 'pending')->update([
            'status' => 'rejected',
            'rejected_by' => $reviewer->id,
            'rejected_at' => now(),
        ]);

        // Log event
        BusinessOrchestration::eventSourcing()->storeEvent(
            'DocumentRejected',
            Document::class,
            $document->id,
            ['rejected_by' => $reviewer->id, 'reason' => $reason]
        );

        return ['success' => true];
    }

    public function publishDocument(Document $document, User $publisher)
    {
        if ($document->status !== 'approved') {
            throw new \Exception('Only approved documents can be published');
        }

        // Create version
        BusinessOrchestration::version()->createVersion(
            $document,
            "Document published by {$publisher->name}"
        );

        // Update workflow
        $workflow = BusinessOrchestration::workflow()->getWorkflow('document', $document->id);
        BusinessOrchestration::workflow()->transition($workflow->id, 'publish');

        $document->update(['status' => 'published', 'published_at' => now()]);

        // Log event
        BusinessOrchestration::eventSourcing()->storeEvent(
            'DocumentPublished',
            Document::class,
            $document->id,
            ['published_by' => $publisher->id]
        );

        return ['success' => true];
    }

    public function getDocumentHistory(Document $document)
    {
        return [
            'versions' => BusinessOrchestration::version()->listVersions($document),
            'events' => BusinessOrchestration::eventSourcing()->getEvents(
                Document::class,
                $document->id
            ),
            'workflow' => BusinessOrchestration::workflow()->getWorkflow('document', $document->id),
            'approvals' => $document->approvals()->with('reviewer')->get(),
            'comments' => $document->comments()->with('user')->latest()->get(),
        ];
    }

    private function canApprove(Document $document, User $approver): bool
    {
        $pendingApproval = $document->approvals()
            ->where('status', 'pending')
            ->orderBy('level')
            ->first();

        if (!$pendingApproval) {
            return false;
        }

        return $approver->hasRole($pendingApproval->approver_role);
    }

    private function notifyNextApprovers(Document $document): void
    {
        $nextApprovals = $document->approvals()
            ->where('status', 'pending')
            ->orderBy('level')
            ->get();

        foreach ($nextApprovals as $approval) {
            // Send notification to role
            Notification::route('mail', $approval->approverRole->users)
                ->notify(new DocumentAwaitingApprovalNotification($document));
        }
    }
}
```

## Comment System

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentComment extends Model
{
    protected $fillable = [
        'document_id', 'user_id', 'comment', 'type', 'line_number',
    ];

    protected static function booted()
    {
        static::created(function ($comment) {
            BusinessOrchestration::eventSourcing()->storeEvent(
                'CommentAdded',
                DocumentComment::class,
                $comment->id,
                [
                    'document_id' => $comment->document_id,
                    'user_id' => $comment->user_id,
                    'type' => $comment->type,
                ]
            );
        });
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
```

## Benefits

1. **Multi-level approvals** - Support for approval chains
2. **Workflow enforcement** - Clear state transitions
3. **Complete audit trail** - All actions tracked with event sourcing
4. **Version control** - Snapshots at each stage
5. **Comments and feedback** - Collaborative approval process
6. **Flexible routing** - Rule-based approver assignment
7. **Notifications** - Automatic alerts to approvers

## Next Steps

- [Multi-Device Sync Use Case](/docs/use-case-multi-device-sync) - Data synchronization
- [API Reference](/docs/api-workflow-engine) - Workflow engine API
- [Best Practices](/docs/best-practices) - Production guidelines

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
