<script setup lang="ts">
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Button from '@/components/ui/Button.vue';
import ApprovalDialog from '@/components/features/organiser/ApprovalDialog.vue';
import RevisionDialog from '@/components/features/organiser/RevisionDialog.vue';
import { Icon } from '@iconify/vue';
import { computed, ref, watch, onUnmounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';

interface TaskOwner {
    id: string;
    name: string;
    avatar?: string;
}

interface Task {
    id: string;
    title: string;
    description: string;
    status: string;
    priority: string;
    stage: string | null;
    category: string | null;
    owners?: TaskOwner[];
    team_name: string | null;
    plan_end_date?: string | null;
    created_at?: string;
    event_slug?: string;
}

interface Folder {
    id: string;
    name: string;
    created_by: string;
    created_at: string;
}

interface Document {
    id: string;
    name: string;
    size: string;
    type: string;
    uploaded_by: string;
    uploaded_at: string;
}

interface Comment {
    id: string;
    user_name: string;
    user_avatar?: string;
    comment: string;
    created_at: string;
}

interface Props {
    task: Task | null;
    open: boolean;
    isApproverView?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    isApproverView: false,
});
const emit = defineEmits<{
    'update:open': [value: boolean];
    'task-updated': [];
}>();

const page = usePage();
const organizationSlug = computed(() => (page.props as any).organization?.slug || '');
const eventSlug = computed(() => (page.props as any).event?.slug || '');

const isOpen = computed({
    get: () => props.open,
    set: (value) => emit('update:open', value),
});

const folders = ref<Folder[]>([]);
const comments = ref<Comment[]>([]);
const newComment = ref('');
const newFolderName = ref('');
const isCreatingFolder = ref(false);
const isLoadingDetails = ref(false);

// Folder view state
const selectedFolder = ref<Folder | null>(null);
const folderDocuments = ref<Document[]>([]);
const fileInputRef = ref<HTMLInputElement | null>(null);
const isUploadingFile = ref(false);

// Real-time countdown
const currentTime = ref(Date.now());
let countdownInterval: number | null = null;

// Notify approver checkbox
const notifyApprover = ref(false);

// Approval data
interface ApprovalData {
    taskComplexity: string;
    fulfilledRequirements: number;
    workQuality: number;
    dataAccuracy: number;
    comment: string;
    approvedAt?: string;
}

interface RevisionAttachment {
    id: string;
    name: string;
    size: string;
    type: string;
    uploaded_by: string;
    uploaded_at: string;
    file_path: string;
}

interface RevisionData {
    comment: string;
    dueDate?: string;
    requestedAt?: string;
    requestedBy?: {
        id: string;
        name: string;
    };
    attachments: RevisionAttachment[];
}

const approvalData = ref<ApprovalData | null>(null);
const revisionData = ref<RevisionData | null>(null);

// Track if task was updated (for refreshing list on close)
const taskWasUpdated = ref(false);

// Status dropdown
const showStatusDropdown = ref(false);
const showApprovalDialog = ref(false);
const showRevisionDialog = ref(false);

// Different status options for approver vs member
const availableStatuses = computed(() => {
    if (props.isApproverView) {
        // Approver can see all statuses
        return [
            { value: 'for_review', label: 'For Review' },
            { value: 'waiting', label: 'Waiting' },
            { value: 'doing', label: 'Doing' },
            { value: 'revise', label: 'Revising' },
            { value: 'done', label: 'Completed' },
            { value: 'approved', label: 'Approved' },
            { value: 'cancelled', label: 'Cancelled' },
        ];
    } else {
        // Members can only change status to "Doing" or "Completed"
        return [
            { value: 'doing', label: 'Doing' },
            { value: 'done', label: 'Completed' },
        ];
    }
});

const loadTaskDetails = async () => {
    if (!props.task) {
        console.error('No task provided to loadTaskDetails');
        return;
    }

    if (!props.task.id) {
        console.error('Task has no ID');
        return;
    }

    // Use event slug from task if available (approver view), otherwise from page props
    const taskEventSlug = props.task.event_slug || eventSlug.value;

    console.log('Loading task details:', {
        taskId: props.task.id,
        taskEventSlug,
        eventSlugFromTask: props.task.event_slug,
        eventSlugFromPage: eventSlug.value,
        organizationSlug: organizationSlug.value,
    });

    if (!taskEventSlug) {
        console.error('No event slug available for loading task details');
        console.error('Task event_slug:', props.task.event_slug);
        console.error('Page eventSlug:', eventSlug.value);
        return;
    }

    if (!organizationSlug.value) {
        console.error('No organization slug available');
        return;
    }

    try {
        isLoadingDetails.value = true;
        const url = `/org/${organizationSlug.value}/organiser/${taskEventSlug}/tasks/${props.task.id}`;
        console.log('========== LOADING TASK DETAILS ==========');
        console.log('URL:', url);
        console.log('Organization Slug:', organizationSlug.value);
        console.log('Event Slug (from task):', props.task.event_slug);
        console.log('Event Slug (from page):', eventSlug.value);
        console.log('Task ID:', props.task.id);
        console.log('Full Task Object:', JSON.stringify(props.task, null, 2));

        const response = await axios.get(url);

        console.log('Response received:', {
            status: response.status,
            data: response.data,
        });

        folders.value = response.data.folders || [];
        comments.value = response.data.comments || [];
        approvalData.value = response.data.approvalData || null;
        revisionData.value = response.data.revisionData || null;

        console.log('Task details loaded successfully:', {
            folders: folders.value.length,
            comments: comments.value.length,
            hasApprovalData: !!approvalData.value,
            approvalDataValue: approvalData.value,
            responseApprovalData: response.data.approvalData,
            hasRevisionData: !!revisionData.value,
            revisionDataValue: revisionData.value,
        });
        console.log('========================================');
    } catch (error) {
        console.error('========== TASK LOAD ERROR ==========');
        console.error('Error:', error);
        if (axios.isAxiosError(error)) {
            console.error('Status:', error.response?.status);
            console.error('Status Text:', error.response?.statusText);
            console.error('Response Data:', error.response?.data);
            console.error('Request URL:', error.config?.url);
            console.error('Request Method:', error.config?.method);
        }
        console.error('====================================');
    } finally {
        isLoadingDetails.value = false;
    }
};

const handleStatusSelection = (newStatus: string) => {
    // If "For Review" is selected in approver view, show approval dialog
    if (newStatus === 'for_review' && props.isApproverView) {
        showStatusDropdown.value = false;
        showApprovalDialog.value = true;
        return;
    }

    // If "Revising" is selected in approver view, show revision dialog
    if (newStatus === 'revise' && props.isApproverView) {
        showStatusDropdown.value = false;
        showRevisionDialog.value = true;
        return;
    }

    // Otherwise, update status directly
    updateTaskStatus(newStatus);
};

const updateTaskStatus = async (newStatus: string, approvalData?: any, skipEmit: boolean = false) => {
    if (!props.task) return;

    // Use event slug from task if available (approver view), otherwise from page props
    const taskEventSlug = props.task.event_slug || eventSlug.value;

    if (!taskEventSlug) {
        console.error('No event slug available for task update');
        return;
    }

    try {
        const payload: any = { status: newStatus };

        // Add approval data if provided
        if (approvalData) {
            payload.approval_data = approvalData;
            console.log('Sending approval data with payload:', payload);
        }

        const url = `/org/${organizationSlug.value}/organiser/${taskEventSlug}/tasks/${props.task.id}`;
        console.log('Updating task status:', { url, payload });

        const response = await axios.patch(url, payload);

        console.log('Update response:', response.data);

        // Update local task status
        props.task.status = newStatus;
        showStatusDropdown.value = false;

        // Emit event to parent to refresh task list (unless skipEmit is true for approval flow)
        if (!skipEmit) {
            emit('task-updated');
        }

        console.log('Task status updated successfully');
    } catch (error) {
        console.error('Failed to update task status:', error);
        if (axios.isAxiosError(error)) {
            console.error('Error response:', error.response?.data);
        }
    }
};

const handleApproval = async (data: any) => {
    console.log('========== HANDLING APPROVAL ==========');
    console.log('Approval data:', data);

    // Update status to "approved" with approval data, but skip emitting task-updated
    // to prevent modal from closing/refreshing
    await updateTaskStatus('approved', data, true);

    // Mark that task was updated so it refreshes when user closes the modal
    taskWasUpdated.value = true;

    // Close the approval dialog so user can see the approval block in the main modal
    showApprovalDialog.value = false;

    console.log('Reloading task details after approval...');
    // Reload task details to fetch the saved approval data from database
    await loadTaskDetails();

    console.log('Approval data after reload:', approvalData.value);
    console.log('======================================');

    // Main task detail modal stays open to show the approval information block
    // User can manually close it when done viewing the approval data
};

const handleRevisionRequest = async (data: any) => {
    console.log('========== HANDLING REVISION REQUEST ==========');
    console.log('Revision data:', data);

    if (!props.task) return;

    const taskEventSlug = props.task.event_slug || eventSlug.value;
    if (!taskEventSlug) {
        console.error('No event slug available');
        return;
    }

    try {
        // Create FormData for file uploads
        const formData = new FormData();
        formData.append('status', 'revise');
        formData.append('revision_data[comment]', data.comment);

        if (data.newDueDate) {
            formData.append('revision_data[newDueDate]', data.newDueDate);
        }

        // Append files
        if (data.files && data.files.length > 0) {
            data.files.forEach((file: File, index: number) => {
                formData.append(`revision_files[${index}]`, file);
            });
        }

        // Add _method field for Laravel to treat this as PATCH
        formData.append('_method', 'PATCH');

        await axios.post(
            `/org/${organizationSlug.value}/organiser/${taskEventSlug}/tasks/${props.task.id}`,
            formData,
            {
                headers: {
                    'Content-Type': 'multipart/form-data',
                },
            }
        );

        // Update local task status immediately
        props.task.status = 'revise';

        // Mark that task was updated so it refreshes when user closes the modal
        taskWasUpdated.value = true;

        // Close the revision dialog
        showRevisionDialog.value = false;

        // Reload task details to show revision block
        await loadTaskDetails();

        console.log('Revision request completed');
        console.log('Revision data after reload:', revisionData.value);
    } catch (error) {
        console.error('Failed to submit revision request:', error);
    }

    console.log('======================================');
};

// Watch for modal open AND task changes
watch([() => props.open, () => props.task], ([isOpen, task], [wasOpen, oldTask]) => {
    console.log('Modal state changed:', {
        isOpen,
        wasOpen,
        hasTask: !!task,
        taskChanged: task?.id !== oldTask?.id,
    });

    if (isOpen && task) {
        console.log('Loading task details for:', task.title || task.description);

        // Only load if we haven't already loaded this task or if task changed
        if (!oldTask || task.id !== oldTask.id || !wasOpen) {
            loadTaskDetails();
        }

        // Start countdown timer if not already running
        if (!countdownInterval) {
            countdownInterval = window.setInterval(() => {
                currentTime.value = Date.now();
            }, 1000);
        }
    } else {
        if (isOpen && !task) {
            console.error('Modal opened but no task provided!');
        }
        // Stop countdown timer when modal closes
        if (countdownInterval !== null) {
            clearInterval(countdownInterval);
            countdownInterval = null;
        }
    }
}, { immediate: true });

onUnmounted(() => {
    if (countdownInterval !== null) {
        clearInterval(countdownInterval);
    }
});

const handleClose = () => {
    // If task was updated (approved), emit event to refresh the task list
    if (taskWasUpdated.value) {
        emit('task-updated');
        taskWasUpdated.value = false;
    }

    isOpen.value = false;
    newComment.value = '';
    newFolderName.value = '';
    isCreatingFolder.value = false;
    selectedFolder.value = null;
    folderDocuments.value = [];
};

const handleCreateFolder = async () => {
    if (!newFolderName.value.trim() || !props.task) return;

    // Use event slug from task
    const taskEventSlug = props.task.event_slug || eventSlug.value;
    if (!taskEventSlug) {
        console.error('No event slug available');
        return;
    }

    try {
        const response = await axios.post(
            `/org/${organizationSlug.value}/organiser/${taskEventSlug}/tasks/${props.task.id}/folders`,
            { name: newFolderName.value }
        );

        folders.value.push(response.data.folder);
        newFolderName.value = '';
        isCreatingFolder.value = false;
    } catch (error) {
        console.error('Failed to create folder:', error);
    }
};

const openFolder = async (folder: Folder) => {
    selectedFolder.value = folder;

    if (!props.task) return;

    // Use event slug from task
    const taskEventSlug = props.task.event_slug || eventSlug.value;
    if (!taskEventSlug) {
        console.error('No event slug available');
        return;
    }

    try {
        const response = await axios.get(
            `/org/${organizationSlug.value}/organiser/${taskEventSlug}/tasks/${props.task.id}/folders/${folder.id}`
        );
        folderDocuments.value = response.data.documents || [];
    } catch (error) {
        console.error('Failed to load folder documents:', error);
    }
};

const goBackToFolders = () => {
    selectedFolder.value = null;
    folderDocuments.value = [];
};

const triggerFileUpload = () => {
    fileInputRef.value?.click();
};

const handleFileUpload = async (event: Event) => {
    const target = event.target as HTMLInputElement;
    const files = target.files;

    if (!files || files.length === 0) return;
    if (!selectedFolder.value || !props.task) return;

    // Use event slug from task
    const taskEventSlug = props.task.event_slug || eventSlug.value;
    if (!taskEventSlug) {
        console.error('No event slug available');
        return;
    }

    try {
        isUploadingFile.value = true;

        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            const formData = new FormData();
            formData.append('file', file);

            const response = await axios.post(
                `/org/${organizationSlug.value}/organiser/${taskEventSlug}/tasks/${props.task.id}/folders/${selectedFolder.value.id}/documents`,
                formData,
                {
                    headers: {
                        'Content-Type': 'multipart/form-data',
                    },
                }
            );

            folderDocuments.value.push(response.data.document);
        }

        // Reset file input
        if (target) target.value = '';
    } catch (error) {
        console.error('Failed to upload file:', error);
    } finally {
        isUploadingFile.value = false;
    }
};

const formatFileSize = (bytes: number): string => {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};

const getFileIcon = (type: string): string => {
    if (type.includes('pdf')) return 'mdi:file-pdf-box';
    if (type.includes('word') || type.includes('document')) return 'mdi:file-word-box';
    if (type.includes('excel') || type.includes('spreadsheet')) return 'mdi:file-excel-box';
    if (type.includes('image')) return 'mdi:file-image-box';
    if (type.includes('video')) return 'mdi:file-video-box';
    if (type.includes('audio')) return 'mdi:file-music-box';
    if (type.includes('zip') || type.includes('rar')) return 'mdi:folder-zip';
    return 'mdi:file-document-box';
};

const handleDownloadDocument = (document: Document) => {
    if (!props.task || !selectedFolder.value) return;

    // Use event slug from task
    const taskEventSlug = props.task.event_slug || eventSlug.value;
    if (!taskEventSlug) {
        console.error('No event slug available');
        return;
    }

    const url = `/org/${organizationSlug.value}/organiser/${taskEventSlug}/tasks/${props.task.id}/folders/${selectedFolder.value.id}/documents/${document.id}`;
    window.open(url, '_blank');
};

const handleDeleteDocument = async (document: Document) => {
    if (!props.task || !selectedFolder.value) return;

    if (!confirm(`Are you sure you want to delete "${document.name}"?`)) return;

    // Use event slug from task
    const taskEventSlug = props.task.event_slug || eventSlug.value;
    if (!taskEventSlug) {
        console.error('No event slug available');
        return;
    }

    try {
        await axios.delete(
            `/org/${organizationSlug.value}/organiser/${taskEventSlug}/tasks/${props.task.id}/folders/${selectedFolder.value.id}/documents/${document.id}`
        );

        // Remove from local list
        folderDocuments.value = folderDocuments.value.filter(doc => doc.id !== document.id);
    } catch (error) {
        console.error('Failed to delete document:', error);
    }
};

const handleAddComment = async () => {
    if (!newComment.value.trim() || !props.task) return;

    // Use event slug from task
    const taskEventSlug = props.task.event_slug || eventSlug.value;
    if (!taskEventSlug) {
        console.error('No event slug available');
        return;
    }

    try {
        const response = await axios.post(
            `/org/${organizationSlug.value}/organiser/${taskEventSlug}/tasks/${props.task.id}/comments`,
            { comment: newComment.value }
        );

        comments.value.push(response.data.comment);
        newComment.value = '';
    } catch (error) {
        console.error('Failed to add comment:', error);
    }
};

const formatDate = (dateString: string | undefined) => {
    if (!dateString) return 'No due date';
    const date = new Date(dateString);
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${day}/${month}/${year}, ${hours}:${minutes}`;
};

const formatRelativeTime = (dateString: string | undefined) => {
    if (!dateString) return 'No deadline';
    const deadline = new Date(dateString);
    const diff = deadline.getTime() - currentTime.value;

    if (diff < 0) {
        // Overdue - show how much overdue
        const absDiff = Math.abs(diff);
        const days = Math.floor(absDiff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((absDiff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));

        if (days > 0) {
            return `${days} day${days !== 1 ? 's' : ''} overdue`;
        }
        return `${hours} hour${hours !== 1 ? 's' : ''} overdue`;
    }

    // Calculate remaining time - format with spaces around colons
    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((diff % (1000 * 60)) / 1000);

    // Pad with leading zeros
    const hh = String(hours).padStart(2, '0');
    const mm = String(minutes).padStart(2, '0');
    const ss = String(seconds).padStart(2, '0');

    if (days > 0) {
        const dd = String(days).padStart(2, '0');
        return `${dd} d : ${hh} h : ${mm} m : ${ss} s`;
    }
    return `${hh} h : ${mm} m : ${ss} s`;
};

const getDeadlineStatus = (dateString: string | undefined, priority: string): { label: string; color: string } => {
    if (!dateString) return { label: 'No Deadline', color: 'bg-gray-400' };

    const deadline = new Date(dateString);
    const diff = deadline.getTime() - currentTime.value;
    const hoursRemaining = diff / (1000 * 60 * 60);

    // Overdue
    if (diff < 0) {
        return { label: 'Overdue', color: 'bg-red-600' };
    }

    // Critical - less than 24 hours for high priority
    if (priority === 'high' && hoursRemaining < 24) {
        return { label: 'Critical', color: 'bg-red-500' };
    }

    // Urgent - less than 48 hours for high priority
    if (priority === 'high' && hoursRemaining < 48) {
        return { label: 'Urgent', color: 'bg-orange-600' };
    }

    // Warning - less than 72 hours for medium priority
    if (priority === 'medium' && hoursRemaining < 72) {
        return { label: 'Upcoming', color: 'bg-orange-500' };
    }

    // Low priority or plenty of time
    if (priority === 'low') {
        return { label: 'On Track', color: 'bg-green-500' };
    }

    return { label: 'Upcoming', color: 'bg-blue-500' };
};

const formatCreatedDate = (dateString: string | undefined) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    const day = date.getDate();
    const months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    const month = months[date.getMonth()];
    const year = date.getFullYear();
    return `${day} ${month}, ${year}`;
};

const getPriorityBadge = (priority: string): { label: string; bgColor: string; textColor: string; icon: string } => {
    const priorityLower = priority?.toLowerCase() || 'medium';

    if (priorityLower === 'high' || priorityLower === 'urgent') {
        return { label: 'High Priority', bgColor: 'bg-red-500', textColor: 'text-red-500', icon: 'mdi:flag' };
    }
    if (priorityLower === 'medium') {
        return { label: 'Medium Priority', bgColor: 'bg-yellow-500', textColor: 'text-yellow-500', icon: 'mdi:flag' };
    }
    if (priorityLower === 'low') {
        return { label: 'Low Priority', bgColor: 'bg-green-500', textColor: 'text-green-500', icon: 'mdi:flag' };
    }
    return { label: 'Medium Priority', bgColor: 'bg-yellow-500', textColor: 'text-yellow-500', icon: 'mdi:flag' };
};

const getStatusConfig = (status: string): { label: string; bgColor: string; textColor: string; hoverColor: string } => {
    const statusLower = status?.toLowerCase() || 'waiting';

    switch (statusLower) {
        case 'for_review':
            return {
                label: 'For Review',
                bgColor: 'bg-status-waiting',
                textColor: 'text-white',
                hoverColor: 'hover:bg-purple-600',
            };
        case 'waiting':
            return {
                label: 'Waiting',
                bgColor: 'bg-status-waiting',
                textColor: 'text-white',
                hoverColor: 'hover:bg-gray-500',
            };
        case 'doing':
            return {
                label: 'Doing',
                bgColor: 'bg-status-doing',
                textColor: 'text-white',
                hoverColor: 'hover:bg-blue-600',
            };
        case 'revise':
            return {
                label: 'Revising',
                bgColor: 'bg-status-revise',
                textColor: 'text-white',
                hoverColor: 'hover:bg-yellow-600',
            };
        case 'done':
            return {
                label: 'Completed',
                bgColor: 'bg-status-done',
                textColor: 'text-white',
                hoverColor: 'hover:bg-teal-600',
            };
        case 'approved':
            return {
                label: 'Approved',
                bgColor: 'bg-status-done',
                textColor: 'text-white',
                hoverColor: 'hover:bg-teal-600',
            };
        case 'cancelled':
            return {
                label: 'Cancelled',
                bgColor: 'bg-status-cancelled',
                textColor: 'text-white',
                hoverColor: 'hover:bg-red-700',
            };
        default:
            return {
                label: 'Waiting',
                bgColor: 'bg-status-waiting',
                textColor: 'text-white',
                hoverColor: 'hover:bg-gray-500',
            };
    }
};

const getLastInteraction = computed(() => {
    if (!props.task) return 'No activity yet';

    // Get all timestamps: task creation, comments, approval, revision
    const timestamps: Date[] = [];

    if (props.task.created_at) {
        timestamps.push(new Date(props.task.created_at));
    }

    if (comments.value.length > 0) {
        comments.value.forEach(comment => {
            timestamps.push(new Date(comment.created_at));
        });
    }

    if (approvalData.value?.approvedAt) {
        timestamps.push(new Date(approvalData.value.approvedAt));
    }

    if (revisionData.value?.requestedAt) {
        timestamps.push(new Date(revisionData.value.requestedAt));
    }

    if (timestamps.length === 0) return 'No activity yet';

    // Get most recent timestamp
    const lastActivity = new Date(Math.max(...timestamps.map(d => d.getTime())));
    const diff = currentTime.value - lastActivity.getTime();

    // Calculate time difference
    const seconds = Math.floor(diff / 1000);
    const minutes = Math.floor(seconds / 60);
    const hours = Math.floor(minutes / 60);
    const days = Math.floor(hours / 24);

    if (seconds < 60) {
        return 'Just now';
    } else if (minutes < 60) {
        return `${minutes} minute${minutes !== 1 ? 's' : ''} ago`;
    } else if (hours < 24) {
        return `${hours} hour${hours !== 1 ? 's' : ''} ago`;
    } else if (days < 30) {
        return `${days} day${days !== 1 ? 's' : ''} ago`;
    } else {
        const months = Math.floor(days / 30);
        return `${months} month${months !== 1 ? 's' : ''} ago`;
    }
});
</script>

<template>
    <BaseModal
        v-model:open="isOpen"
        size="full"
        :show-close="true"
        content-class="rounded-[20px] shadow-[0px_5px_25px_0px_rgba(0,0,0,0.3)] !max-w-[95vw] !w-[95vw] h-[90vh] overflow-hidden flex flex-col"
        body-class="p-0"
        @close="handleClose"
    >
        <!-- No Task Error State -->
        <div v-if="!task" class="flex flex-col items-center justify-center p-12">
            <Icon icon="mdi:alert-circle" class="h-16 w-16 text-red-500 mb-4" />
            <p class="text-lg font-semibold text-gray-900">No task data available</p>
            <p class="text-sm text-gray-500 mt-2">Please close and try again</p>
        </div>

        <div v-else class="flex flex-col h-full min-h-0 overflow-hidden">
            <!-- Loading Overlay -->
            <div v-if="isLoadingDetails" class="absolute inset-0 z-50 flex items-center justify-center bg-white/80 backdrop-blur-sm">
                <div class="flex flex-col items-center gap-3">
                    <div class="h-12 w-12 animate-spin rounded-full border-4 border-gray-200 border-t-primary"></div>
                    <p class="text-sm font-medium text-gray-600">Loading task details...</p>
                </div>
            </div>

            <!-- Header -->
            <div class="px-5 pt-5 pb-3">
                <h2 class="text-xl font-semibold text-gray-900 leading-snug">
                    {{ task.description || task.title || 'Untitled Task' }}
                </h2>
                <div class="mt-1 text-sm text-gray-600">
                    Team name • Created by {{ task.owners?.[0]?.name || 'Unknown' }} • {{ formatDate(task.created_at) }}
                </div>
            </div>

            <!-- FULL WIDTH DIVIDER -->
            <div class="px-5">
                <div class="h-[2px] w-full bg-eventlink rounded-full"></div>
            </div>

            <!-- Stage + Category Row -->
            <div class="flex items-center px-5 pt-9 pb-2">
                <div class="flex items-center gap-2">
                    <button class="flex items-center gap-1 rounded-full bg-primary px-3 py-1 text-sm text-white">
                        {{ task.stage || 'No Stage' }}
                        <Icon icon="mdi:chevron-down" class="h-4 w-4" />
                    </button>
                    <span v-if="task.category" class="text-sm text-primary">
                        #{{ task.category }}
                    </span>
                </div>

                <!-- RIGHT SIDE -->
                <span class="ml-auto text-xs text-gray-500 whitespace-nowrap">
                    Last interaction: {{ getLastInteraction }}
                </span>
            </div>



            <!-- Main Content -->
            <div class="flex flex-1 overflow-hidden min-h-0">
                <!-- Left Side - Attachments & Comments -->
                <div class="flex flex-1 flex-col overflow-hidden p-4 min-h-0">
                    <div class="flex flex-col gap-4 rounded-2xl border border-gray-500 bg-white p-4 h-full">
                        <!-- Attachments Section -->
                        <div class="mb-4">
                            <!-- Folders View -->
                            <div v-if="!selectedFolder">
                                <div class="mb-3 flex items-center justify-between">
                                    <h3 class="text-base font-semibold text-gray-900">Attachments</h3>
                                    <button class="text-gray-400 hover:text-gray-600">
                                        <Icon icon="mdi:refresh" class="h-5 w-5" />
                                    </button>
                                </div>

                                <div class="rounded-lg bg-gray-50 p-3">
                                    <div class="grid grid-cols-4 gap-3">
                                        <!-- Existing Folders -->
                                        <div v-for="folder in folders" :key="folder.id"
                                            class="flex flex-col items-center gap-2 rounded-lg p-3 transition-colors hover:bg-gray-100 cursor-pointer"
                                            @click="openFolder(folder)">
                                            <Icon icon="mdi:folder" class="h-16 w-16 text-gray-700" />
                                            <div class="text-center w-full">
                                                <p class="text-xs font-medium text-gray-900 truncate max-w-full px-1"
                                                    :title="folder.name">
                                                    {{ folder.name }}
                                                </p>
                                                <p class="text-[10px] text-gray-500 truncate max-w-full px-1"
                                                    :title="'Added by ' + folder.created_by">Added by {{
                                                        folder.created_by
                                                    }}</p>
                                                <p class="text-[10px] text-gray-400">{{
                                                    formatCreatedDate(folder.created_at)
                                                }}</p>
                                            </div>
                                        </div>

                                        <!-- Add New Folder -->
                                        <div v-if="!isCreatingFolder"
                                            class="flex flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-gray-300 p-3 transition-colors hover:border-gray-400 hover:bg-gray-100 cursor-pointer"
                                            @click="isCreatingFolder = true">
                                            <Icon icon="mdi:plus" class="h-16 w-16 text-gray-400" />
                                            <p class="text-xs font-medium text-gray-600">Add new</p>
                                        </div>

                                        <!-- Create Folder Form -->
                                        <div v-else
                                            class="flex flex-col items-center gap-2 rounded-lg border-2 border-purple-500 bg-white p-3">
                                            <Icon icon="mdi:folder" class="h-12 w-12 text-purple-600" />
                                            <input v-model="newFolderName" type="text" placeholder="Folder name"
                                                class="w-full rounded border border-gray-300 px-2 py-1 text-xs outline-none focus:border-purple-500"
                                                @keyup.enter="handleCreateFolder"
                                                @keyup.esc="isCreatingFolder = false" />
                                            <div class="flex gap-1">
                                                <button
                                                    class="rounded bg-purple-600 px-2 py-1 text-xs text-white hover:bg-purple-700"
                                                    @click="handleCreateFolder">
                                                    Create
                                                </button>
                                                <button
                                                    class="rounded bg-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-400"
                                                    @click="isCreatingFolder = false; newFolderName = ''">
                                                    Cancel
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Folder Documents View -->
                            <div v-else>
                                <div class="mb-3 flex items-center justify-between">
                                    <div class="flex items-center gap-2 min-w-0 flex-1">
                                        <button class="text-gray-600 hover:text-gray-900 flex-shrink-0"
                                            @click="goBackToFolders">
                                            <Icon icon="mdi:arrow-left" class="h-5 w-5" />
                                        </button>
                                        <Icon icon="mdi:folder" class="h-5 w-5 text-gray-700 flex-shrink-0" />
                                        <h3 class="text-base font-semibold text-gray-900 truncate"
                                            :title="selectedFolder.name">{{ selectedFolder.name }}</h3>
                                    </div>
                                    <button
                                        class="flex items-center gap-1 rounded-lg bg-purple-600 px-3 py-1.5 text-sm text-white hover:bg-purple-700"
                                        @click="triggerFileUpload" :disabled="isUploadingFile">
                                        <Icon icon="mdi:upload" class="h-4 w-4" />
                                        Upload
                                    </button>
                                    <input ref="fileInputRef" type="file" multiple class="hidden"
                                        @change="handleFileUpload" />
                                </div>

                                <div class="rounded-lg bg-gray-50 p-4">
                                    <!-- Documents List -->
                                    <div v-if="folderDocuments.length > 0" class="space-y-2">
                                        <div v-for="doc in folderDocuments" :key="doc.id"
                                            class="flex items-center gap-3 rounded-lg bg-white p-3 hover:bg-gray-50">
                                            <Icon :icon="getFileIcon(doc.type)"
                                                class="h-8 w-8 text-blue-600 flex-shrink-0" />
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-medium text-gray-900 truncate" :title="doc.name">
                                                    {{
                                                        doc.name }}</p>
                                                <p class="text-xs text-gray-500 truncate"
                                                    :title="doc.size + ' • Uploaded by ' + doc.uploaded_by">{{ doc.size
                                                    }} •
                                                    Uploaded by {{ doc.uploaded_by }}</p>
                                                <p class="text-xs text-gray-400">{{ formatCreatedDate(doc.uploaded_at)
                                                }}
                                                </p>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <button class="text-gray-400 hover:text-gray-600"
                                                    @click="handleDownloadDocument(doc)">
                                                    <Icon icon="mdi:download" class="h-5 w-5" />
                                                </button>
                                                <button class="text-gray-400 hover:text-red-600"
                                                    @click="handleDeleteDocument(doc)">
                                                    <Icon icon="mdi:delete" class="h-5 w-5" />
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Empty State -->
                                    <div v-else class="py-12 text-center">
                                        <Icon icon="mdi:file-document-outline"
                                            class="mx-auto h-16 w-16 text-gray-300" />
                                        <p class="mt-2 text-sm text-gray-500">No documents in this folder</p>
                                        <button
                                            class="mt-3 rounded-lg bg-purple-600 px-4 py-2 text-sm text-white hover:bg-purple-700"
                                            @click="triggerFileUpload">
                                            Upload your first document
                                        </button>
                                    </div>

                                    <!-- Uploading Indicator -->
                                    <div v-if="isUploadingFile"
                                        class="mt-4 flex items-center justify-center gap-2 text-sm text-gray-600">
                                        <Icon icon="mdi:loading" class="h-5 w-5 animate-spin" />
                                        <span>Uploading...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Approval Section -->
                    <div v-if="approvalData && task.status.toLowerCase() === 'approved'" class="mb-4">
                        <h3 class="mb-3 text-base font-semibold text-gray-900">Approved</h3>

                        <div class="rounded-lg bg-gray-50 p-4">
                            <div class="space-y-3">
                                <!-- Task Complexity -->
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-700">Task Complexity:</span>
                                    <span
                                        :class="[
                                            'rounded-full px-3 py-1 text-xs font-semibold',
                                            approvalData.taskComplexity === 'low' ? 'bg-green-500 text-white' : '',
                                            approvalData.taskComplexity === 'medium' ? 'bg-yellow-500 text-white' : '',
                                            approvalData.taskComplexity === 'high' ? 'bg-red-500 text-white' : ''
                                        ]"
                                    >
                                        {{ approvalData.taskComplexity.charAt(0).toUpperCase() + approvalData.taskComplexity.slice(1) }}
                                    </span>
                                </div>

                                <!-- Fulfilled Requirements -->
                                <div>
                                    <div class="mb-1 flex items-center justify-between text-sm">
                                        <span class="text-gray-700">Fulfilled Requirements:</span>
                                        <span class="font-semibold text-gray-900">{{ approvalData.fulfilledRequirements }}%</span>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200">
                                        <div
                                            class="h-full rounded-full bg-primary"
                                            :style="{ width: approvalData.fulfilledRequirements + '%' }"
                                        ></div>
                                    </div>
                                </div>

                                <!-- Work Quality -->
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-700">Work Quality:</span>
                                    <div class="flex gap-0.5">
                                        <Icon
                                            v-for="star in 5"
                                            :key="`quality-${star}`"
                                            icon="mdi:star"
                                            :class="[
                                                'h-5 w-5',
                                                star <= approvalData.workQuality ? 'text-yellow-400' : 'text-gray-300'
                                            ]"
                                        />
                                    </div>
                                </div>

                                <!-- Data Accuracy -->
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-700">Data Accuracy:</span>
                                    <div class="flex gap-0.5">
                                        <Icon
                                            v-for="star in 5"
                                            :key="`accuracy-${star}`"
                                            icon="mdi:star"
                                            :class="[
                                                'h-5 w-5',
                                                star <= approvalData.dataAccuracy ? 'text-yellow-400' : 'text-gray-300'
                                            ]"
                                        />
                                    </div>
                                </div>

                                <!-- Comment -->
                                <div v-if="approvalData.comment" class="pt-2">
                                    <span class="mb-1 block text-sm text-gray-700">Comment:</span>
                                    <p class="text-sm text-gray-600">{{ approvalData.comment }}</p>
                                </div>

                                <!-- Approved Date -->
                                <div v-if="approvalData.approvedAt" class="pt-1 text-xs text-gray-500">
                                    Approved on {{ formatDate(approvalData.approvedAt) }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Revision Requested Section -->
                    <div v-if="revisionData && task.status.toLowerCase() === 'revise'" class="mb-4">
                        <div class="rounded-lg border-l-4 border-orange-500 bg-white p-4 shadow-sm">
                            <!-- Header -->
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="text-base font-semibold text-gray-900">
                                    <Icon icon="mdi:alert-circle" class="mr-2 inline-block h-5 w-5 text-orange-500" />
                                    Revision Requested (1)
                                </h3>
                                <span v-if="revisionData.requestedAt" class="text-xs text-gray-500">
                                    {{ formatDate(revisionData.requestedAt) }}
                                </span>
                            </div>

                            <div class="space-y-3">
                                <!-- Revision Comment -->
                                <div v-if="revisionData.comment" class="rounded-lg bg-orange-50 p-3">
                                    <div class="prose prose-sm max-w-none text-sm text-gray-700" v-html="revisionData.comment"></div>
                                </div>

                                <!-- Attachments -->
                                <div v-if="revisionData.attachments && revisionData.attachments.length > 0" class="space-y-2">
                                    <div class="flex items-center gap-2 text-sm font-medium text-gray-700">
                                        <Icon icon="mdi:paperclip" class="h-4 w-4" />
                                        <span>Attached Files</span>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <a
                                            v-for="attachment in revisionData.attachments"
                                            :key="attachment.id"
                                            :href="`/storage/${attachment.file_path}`"
                                            download
                                            class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700 transition-colors hover:bg-gray-100"
                                        >
                                            <Icon icon="mdi:file-document" class="h-4 w-4 text-gray-500" />
                                            <span>{{ attachment.name }}</span>
                                        </a>
                                    </div>
                                </div>

                                <!-- New Due Date -->
                                <div v-if="revisionData.dueDate" class="flex items-center gap-2 text-sm">
                                    <Icon icon="mdi:calendar-clock" class="h-4 w-4 text-gray-500" />
                                    <span class="text-gray-700">New Due Date:</span>
                                    <span class="font-medium text-gray-900">{{ formatDate(revisionData.dueDate) }}</span>
                                </div>

                                <!-- Requested By Footer -->
                                <div v-if="revisionData.requestedBy" class="border-t border-gray-200 pt-3 text-xs text-gray-500">
                                    Requested by <span class="font-medium text-gray-700">{{ revisionData.requestedBy.name }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Comments Section -->
                    <div class="flex flex-col gap-4 rounded-2xl border border-gray-500 bg-white p-5 mt-5 h-full">
                        <div class="flex flex-1 flex-col">
                            <h3 class=" text-base font-semibold text-gray-900">Comments</h3>

                            <div class="flex-1 min-h-0 space-y-3 overflow-y-auto pr-2">
                                <!-- Existing Comments -->
                                <div v-for="comment in comments" :key="comment.id" class="flex gap-3">
                                    <div
                                        class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-gray-300 text-sm font-medium text-gray-700">
                                        {{ comment.user_name.charAt(0).toUpperCase() }}
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-medium text-gray-900">{{ comment.user_name
                                                }}</span>
                                            <span class="text-xs text-gray-500">{{ formatDate(comment.created_at)
                                                }}</span>
                                        </div>
                                        <p class="mt-1 text-sm text-gray-700">{{ comment.comment }}</p>
                                    </div>
                                </div>

                                <!-- Empty State -->
                                <div v-if="comments.length === 0" class="py-8 text-center text-sm text-gray-500">
                                    No comments yet. Be the first to comment!
                                </div>
                            </div>

                            <!-- Add Comment -->
                            <div
                                class="mt-3 flex items-center gap-2 rounded-full border border-purple-600 bg-white px-4 py-2 focus-within:ring-2 focus-within:ring-purple-200">
                                <div
                                    class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-gray-300 text-sm font-medium text-gray-700">
                                    U
                                </div>
                                <input v-model="newComment" type="text" placeholder="Comment on this post"
                                    class="flex-1 text-sm outline-none bg-transparent"
                                    @keyup.enter="handleAddComment" />
                                <button class="text-gray-400 hover:text-gray-600">
                                    <Icon icon="mdi:microphone" class="h-5 w-5" />
                                </button>
                                <button class="text-gray-400 hover:text-gray-600" @click="handleAddComment">
                                    <Icon icon="mdi:send" class="h-5 w-5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Sidebar -->
                <div class="w-64 bg-gray-50 px-3 py-4 overflow-y-auto">

                    <!-- Assigned To -->
                    <div class="mb-4 rounded-2xl bg-white shadow-sm">
                        <!-- Header -->
                        <div class="bg-primary text-white text-sm font-medium px-4 py-2 rounded-t-2xl">
                            Assigned to:
                        </div>

                        <!-- Content -->
                        <div class="p-4">
                            <div class="flex -space-x-2">
                                <div v-for="owner in task.owners?.slice(0, 2)" :key="owner.id"
                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-300 text-xs font-medium text-gray-700 border-2 border-white">
                                    {{ owner.name.charAt(0).toUpperCase() }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actual Contributors -->
                    <div class="mb-4 rounded-2xl bg-white shadow-sm">
                        <!-- Header -->
                        <div class="bg-primary text-white text-sm font-medium px-4 py-2 rounded-t-2xl">
                            Actual Contributors:
                        </div>

                        <!-- Content -->
                        <div class="p-4">
                            <div class="flex -space-x-2 flex-wrap">
                                <div v-for="owner in task.owners" :key="owner.id"
                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-300 text-xs font-medium text-gray-700 border-2 border-white">
                                    {{ owner.name.charAt(0).toUpperCase() }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Due Date Card -->
                    <div class="mb-4 rounded-2xl bg-white shadow-sm p-4">

                        <!-- Top line -->
                        <p class="mb-2 flex items-center gap-2 text-xs text-gray-500 whitespace-nowrap">
                            <Icon icon="mdi:calendar" class="h-4 w-4" />
                            Due {{ formatDate(task.plan_end_date) }}
                        </p>

                        <!-- Single line row (FIXED) -->
                        <div class="flex items-center gap-2 text-sm font-medium whitespace-nowrap overflow-hidden"
                            :class="getPriorityBadge(task.priority).textColor">
                            <!-- Icon -->
                            <Icon :icon="getPriorityBadge(task.priority).icon" class="h-4 w-4 flex-shrink-0" />

                            <!-- Time -->
                            <span class="truncate">
                                {{ formatRelativeTime(task.plan_end_date) }}
                            </span>

                            <!-- Priority Badge -->
                            <span
                                class=" inline-flex items-center rounded-full px-1 py-[3px] text-[10px] font-medium text-white flex-shrink-0"
                                :class="getPriorityBadge(task.priority).bgColor">
                                {{ getPriorityBadge(task.priority).label }}
                            </span>
                        </div>

                        <!-- Checkbox -->
                        <div v-if="task.status && ['waiting', 'doing'].includes(task.status.toLowerCase())"
                            class="mt-3 flex items-center gap-2">
                            <input v-model="notifyApprover" type="checkbox" id="notify-approver"
                                class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary cursor-pointer" />
                            <label for="notify-approver" class="text-xs text-gray-600 cursor-pointer">
                                Notify Approver when completed
                            </label>
                        </div>

                    </div>

                    <!-- Status Button -->
                    <div class="relative">
                        <button @click="showStatusDropdown = !showStatusDropdown"
                            class="w-full rounded-full px-4 py-2.5 text-sm font-medium flex items-center justify-center gap-2 transition"
                            :class="[
                                getStatusConfig(task.status).bgColor,
                                getStatusConfig(task.status).textColor
                            ]">
                            {{ getStatusConfig(task.status).label }}
                            <Icon icon="mdi:chevron-down" class="h-4 w-4" />
                        </button>

                        <!-- Dropdown Menu -->
                        <div
                            v-if="showStatusDropdown"
                            class="absolute bottom-full mb-2 w-full rounded-lg bg-white shadow-xl border border-gray-200 max-h-60 overflow-y-auto z-50"
                        >
                            <button
                                v-for="status in availableStatuses"
                                :key="status.value"
                                @click="handleStatusSelection(status.value)"
                                class="w-full px-4 py-2.5 text-left text-sm font-medium transition-colors first:rounded-t-lg last:rounded-b-lg flex items-center gap-2"
                                :class="task.status.toLowerCase() === status.value ? 'bg-gray-100' : 'hover:bg-gray-50'"
                            >
                                <span
                                    class="inline-block w-3 h-3 rounded-full"
                                    :class="getStatusConfig(status.value).bgColor"
                                ></span>
                                <span class="text-gray-900">{{ status.label }}</span>
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Approval Dialog -->
        <ApprovalDialog
            :open="showApprovalDialog"
            :task="task"
            @update:open="showApprovalDialog = $event"
            @approve="handleApproval"
        />

        <!-- Revision Dialog -->
        <RevisionDialog
            v-if="task"
            :open="showRevisionDialog"
            :task="task"
            @update:open="showRevisionDialog = $event"
            @request-revision="handleRevisionRequest"
        />
    </BaseModal>
</template>
