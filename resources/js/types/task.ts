export enum TaskStage {
    PreEvent = 'pre-event',
    MidEvent = 'mid-event',
    PostEvent = 'post-event',
}

export enum TaskStatus {
    Revise = 'revise',
    Doing = 'doing',
    Waiting = 'waiting',
    Done = 'done',
    Approved = 'approved',
    Cancelled = 'cancelled',
}

export enum TaskPriority {
    Low = 'low',
    Medium = 'medium',
    High = 'high',
}

export enum TaskCategory {
    MainTasks = 'main-tasks',
    PR = 'pr',
    CrewManager = 'crew-manager',
    Operating = 'operating',
}

export interface TaskOwner {
    id: string;
    name: string;
    avatar?: string;
}

export interface Task {
    id: string;
    order: number;
    title: string;
    stage: TaskStage;
    category: string;
    description: string;
    status: TaskStatus;
    priority: TaskPriority;
    owners: TaskOwner[];
    dueDate: string;
    details?: string;
    subtasks?: Task[];
    attachments?: string[];
    taskCategory: TaskCategory;
    fileCount: number;
    commentCount: number;
    milestone?: string;
}

export interface TaskListData {
    tasks: Task[];
    totalCompletion: number;
    activeCategory: TaskCategory;
}
