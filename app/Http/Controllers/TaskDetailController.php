<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventTask;
use App\Models\Organization;
use App\Models\TaskComment;
use App\Models\TaskDocument;
use App\Models\TaskFolder;
use App\Models\TaskRevisionAttachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TaskDetailController extends Controller
{
    public function show(Organization $organization, Event $event, EventTask $task): JsonResponse
    {
        $task->load([
            'folders.creator',
            'comments.user',
            'approvedBy',
            'revisionRequestedBy',
            'revisionAttachments.uploader',
        ]);

        $folders = $task->folders->map(function ($folder) {
            return [
                'id' => $folder->id,
                'name' => $folder->name,
                'created_by' => $folder->creator->display_name ?? $folder->creator->full_name ?? $folder->creator->email,
                'created_at' => $folder->created_at->toISOString(),
            ];
        });

        $comments = $task->comments->map(function ($comment) {
            return [
                'id' => $comment->id,
                'user_name' => $comment->user->display_name ?? $comment->user->full_name ?? $comment->user->email,
                'user_avatar' => $comment->user->avatar_path,
                'comment' => $comment->comment,
                'created_at' => $comment->created_at->toISOString(),
            ];
        });

        // Include approval data if task is approved
        $approvalData = null;

        \Log::info('Checking approval data for task', [
            'task_id' => $task->id,
            'approved_at' => $task->approved_at,
            'approval_complexity' => $task->approval_complexity,
            'approval_requirements' => $task->approval_requirements,
            'approval_work_quality' => $task->approval_work_quality,
            'approval_data_accuracy' => $task->approval_data_accuracy,
        ]);

        if ($task->approved_at || $task->approval_complexity) {
            $approvalData = [
                'taskComplexity' => $task->approval_complexity,
                'fulfilledRequirements' => $task->approval_requirements,
                'workQuality' => $task->approval_work_quality,
                'dataAccuracy' => $task->approval_data_accuracy,
                'comment' => $task->approval_comment,
                'approvedAt' => $task->approved_at?->toISOString(),
                'approvedBy' => $task->approvedBy ? [
                    'id' => $task->approvedBy->id,
                    'name' => $task->approvedBy->display_name ?? $task->approvedBy->full_name ?? $task->approvedBy->email,
                ] : null,
            ];

            \Log::info('Returning approval data for task', [
                'task_id' => $task->id,
                'has_approval_data' => true,
                'approval_data' => $approvalData,
            ]);
        } else {
            \Log::info('No approval data for task', [
                'task_id' => $task->id,
                'reason' => 'No approved_at or approval_complexity',
            ]);
        }

        // Include revision data if task has revision request
        $revisionData = null;

        if ($task->revision_requested_at || $task->revision_comment) {
            $attachments = $task->revisionAttachments->map(function ($attachment) {
                return [
                    'id' => $attachment->id,
                    'name' => $attachment->name,
                    'size' => $this->formatFileSize($attachment->file_size),
                    'type' => $attachment->mime_type,
                    'uploaded_by' => $attachment->uploader->display_name ?? $attachment->uploader->full_name ?? $attachment->uploader->email,
                    'uploaded_at' => $attachment->created_at->toISOString(),
                    'file_path' => $attachment->file_path,
                ];
            });

            $revisionData = [
                'comment' => $task->revision_comment,
                'dueDate' => $task->revision_due_date?->toISOString(),
                'requestedAt' => $task->revision_requested_at?->toISOString(),
                'requestedBy' => $task->revisionRequestedBy ? [
                    'id' => $task->revisionRequestedBy->id,
                    'name' => $task->revisionRequestedBy->display_name ?? $task->revisionRequestedBy->full_name ?? $task->revisionRequestedBy->email,
                ] : null,
                'attachments' => $attachments,
            ];
        }

        return response()->json([
            'folders' => $folders,
            'comments' => $comments,
            'approvalData' => $approvalData,
            'revisionData' => $revisionData,
        ]);
    }

    public function update(Request $request, Organization $organization, Event $event, EventTask $task): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|string|in:for_review,waiting,doing,revise,done,approved,cancelled',
            'approval_data' => 'sometimes|array',
            'approval_data.taskComplexity' => 'sometimes|string|in:low,medium,high',
            'approval_data.fulfilledRequirements' => 'sometimes|integer|min:0|max:100',
            'approval_data.workQuality' => 'sometimes|integer|min:0|max:5',
            'approval_data.dataAccuracy' => 'sometimes|integer|min:0|max:5',
            'approval_data.comment' => 'sometimes|string|nullable',
            'revision_data' => 'sometimes|array',
            'revision_data.comment' => 'sometimes|string',
            'revision_data.newDueDate' => 'sometimes|string|nullable',
            'revision_files' => 'sometimes|array',
            'revision_files.*' => 'file|max:10240',
        ]);

        $updateData = [
            'status' => $validated['status'],
        ];

        // If approval data is provided, save it to the database
        if (isset($validated['approval_data'])) {
            \Log::info('Saving approval data', [
                'task_id' => $task->id,
                'approval_data' => $validated['approval_data'],
            ]);

            $updateData['approval_complexity'] = $validated['approval_data']['taskComplexity'];
            $updateData['approval_requirements'] = $validated['approval_data']['fulfilledRequirements'];
            $updateData['approval_work_quality'] = $validated['approval_data']['workQuality'];
            $updateData['approval_data_accuracy'] = $validated['approval_data']['dataAccuracy'];
            $updateData['approval_comment'] = $validated['approval_data']['comment'];
            $updateData['approved_by'] = $request->user()->id;
            $updateData['approved_at'] = now();
        }

        // If revision data is provided, save it to the database
        if (isset($validated['revision_data'])) {
            \Log::info('Saving revision data', [
                'task_id' => $task->id,
                'revision_data' => $validated['revision_data'],
            ]);

            $updateData['revision_comment'] = $validated['revision_data']['comment'];
            $updateData['revision_due_date'] = !empty($validated['revision_data']['newDueDate'])
                ? $validated['revision_data']['newDueDate']
                : null;
            $updateData['revision_requested_by'] = $request->user()->id;
            $updateData['revision_requested_at'] = now();

            // Handle file uploads for revision
            if ($request->hasFile('revision_files')) {
                foreach ($request->file('revision_files') as $file) {
                    $fileName = time() . '_' . $file->getClientOriginalName();
                    $filePath = $file->storeAs('task-revisions/' . $task->id, $fileName, 'public');

                    TaskRevisionAttachment::create([
                        'event_task_id' => $task->id,
                        'name' => $file->getClientOriginalName(),
                        'file_path' => $filePath,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                        'uploaded_by' => $request->user()->id,
                    ]);
                }
            }
        }

        $task->update($updateData);

        \Log::info('Task updated', [
            'task_id' => $task->id,
            'update_data' => $updateData,
            'has_approval_data' => isset($validated['approval_data']),
            'has_revision_data' => isset($validated['revision_data']),
        ]);

        return response()->json([
            'success' => true,
            'task' => [
                'id' => $task->id,
                'status' => $task->status,
            ],
        ]);
    }

    public function createFolder(Request $request, Organization $organization, Event $event, EventTask $task): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $folder = TaskFolder::create([
            'event_task_id' => $task->id,
            'name' => $validated['name'],
            'created_by' => $request->user()->id,
        ]);

        $folder->load('creator');

        return response()->json([
            'folder' => [
                'id' => $folder->id,
                'name' => $folder->name,
                'created_by' => $folder->creator->display_name ?? $folder->creator->full_name ?? $folder->creator->email,
                'created_at' => $folder->created_at->toISOString(),
            ],
        ], 201);
    }

    public function getFolderDocuments(Organization $organization, Event $event, EventTask $task, TaskFolder $folder): JsonResponse
    {
        $folder->load('documents.uploader');

        $documents = $folder->documents->map(function ($document) {
            return [
                'id' => $document->id,
                'name' => $document->name,
                'size' => $this->formatFileSize($document->file_size),
                'type' => $document->mime_type,
                'uploaded_by' => $document->uploader->display_name ?? $document->uploader->full_name ?? $document->uploader->email,
                'uploaded_at' => $document->created_at->toISOString(),
            ];
        });

        return response()->json([
            'documents' => $documents,
        ]);
    }

    public function uploadDocument(Request $request, Organization $organization, Event $event, EventTask $task, TaskFolder $folder): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:10240', // 10MB max
        ]);

        $file = $request->file('file');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $filePath = $file->storeAs('task-documents/' . $folder->id, $fileName, 'public');

        $document = TaskDocument::create([
            'task_folder_id' => $folder->id,
            'name' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        $document->load('uploader');

        return response()->json([
            'document' => [
                'id' => $document->id,
                'name' => $document->name,
                'size' => $this->formatFileSize($document->file_size),
                'type' => $document->mime_type,
                'uploaded_by' => $document->uploader->display_name ?? $document->uploader->full_name ?? $document->uploader->email,
                'uploaded_at' => $document->created_at->toISOString(),
            ],
        ], 201);
    }

    public function downloadDocument(Organization $organization, Event $event, EventTask $task, TaskFolder $folder, TaskDocument $document)
    {
        if ($document->task_folder_id !== $folder->id) {
            return response()->json(['error' => 'Document not found in this folder'], 404);
        }

        return Storage::disk('public')->download($document->file_path, $document->name);
    }

    public function deleteDocument(Organization $organization, Event $event, EventTask $task, TaskFolder $folder, TaskDocument $document): JsonResponse
    {
        if ($document->task_folder_id !== $folder->id) {
            return response()->json(['error' => 'Document not found in this folder'], 404);
        }

        // Delete file from storage
        Storage::disk('public')->delete($document->file_path);

        // Delete record
        $document->delete();

        return response()->json(['message' => 'Document deleted successfully']);
    }

    public function addComment(Request $request, Organization $organization, Event $event, EventTask $task): JsonResponse
    {
        $validated = $request->validate([
            'comment' => 'required|string',
        ]);

        $comment = TaskComment::create([
            'event_task_id' => $task->id,
            'user_id' => $request->user()->id,
            'comment' => $validated['comment'],
        ]);

        $comment->load('user');

        return response()->json([
            'comment' => [
                'id' => $comment->id,
                'user_name' => $comment->user->display_name ?? $comment->user->full_name ?? $comment->user->email,
                'user_avatar' => $comment->user->avatar_path,
                'comment' => $comment->comment,
                'created_at' => $comment->created_at->toISOString(),
            ],
        ], 201);
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / (1024 * 1024), 1) . ' MB';
    }
}
