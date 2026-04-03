export interface TableColumn {
    key: string;
    label: string;
    sortable: boolean;
    width?: string;
    align?: 'left' | 'center' | 'right';
    hidden?: boolean;
}

export interface TableProps {
    columns: TableColumn[];
    sortable?: boolean;
    expandable?: boolean;
    showFileCount?: boolean;
    showCommentCount?: boolean;
    alternateRowColors?: boolean;
}
