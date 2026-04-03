import type { TableColumn } from '@/types/table';

export const organizationTaskColumns: TableColumn[] = [
    {
        key: 'dueDate',
        label: 'Due',
        sortable: true,
        width: 'w-[120px]',
        align: 'left',
    },
    {
        key: 'status',
        label: 'Status',
        sortable: true,
        width: 'w-[120px]',
        align: 'left',
    },
    {
        key: 'category',
        label: 'Category',
        sortable: true,
        width: 'w-[140px]',
        align: 'left',
    },
    {
        key: 'description',
        label: 'Task',
        sortable: true,
        width: 'flex-1',
        align: 'left',
    },
    {
        key: 'assignedTo',
        label: 'Assigned to:',
        sortable: false,
        width: 'w-[140px]',
        align: 'left',
    },
    {
        key: 'priority',
        label: 'Priority',
        sortable: true,
        width: 'w-[120px]',
        align: 'center',
    },
    {
        key: 'actions',
        label: '',
        sortable: false,
        width: 'w-[200px]',
        align: 'right',
    },
];

export const approverTaskColumns: TableColumn[] = [
    {
        key: 'dueDate',
        label: 'Due',
        sortable: true,
        width: 'w-[120px]',
        align: 'left',
    },
    {
        key: 'status',
        label: 'Status',
        sortable: true,
        width: 'w-[120px]',
        align: 'left',
    },
    {
        key: 'description',
        label: 'Task',
        sortable: true,
        width: 'flex-1',
        align: 'left',
    },
    {
        key: 'priority',
        label: 'Priority',
        sortable: true,
        width: 'w-[100px]',
        align: 'center',
    },
    {
        key: 'team',
        label: 'Team',
        sortable: true,
        width: 'w-[140px]',
        align: 'left',
    },
    {
        key: 'fileCount',
        label: '',
        sortable: false,
        width: 'w-[60px]',
        align: 'center',
    },
    {
        key: 'commentCount',
        label: '',
        sortable: false,
        width: 'w-[60px]',
        align: 'center',
    },
    {
        key: 'actions',
        label: '',
        sortable: false,
        width: 'w-[100px]',
        align: 'center',
    },
];
