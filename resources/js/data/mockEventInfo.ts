export interface Social {
    platform: string;
    link: string;
}

export interface EventInfo {
    name: string;
    description: string;
    startDate: string;
    startTime: string;
    endDate: string;
    endTime: string;
    location: string;
    team: string[];
    socials?: Social[];
}

export const mockEventInfo: EventInfo = {
    name: 'Event Name 2025',
    description:
        'งานแสดงสินค้า บริการ สำหรับสถาบันเชิงพาณิชย์และสังคมไทย ที่ได้รับความนิยมจากผู้แสดงสินค้าและผู้เข้าร่วมงานมากกว่า 20 ปี พร้อมด้วยศูนย์กลางอาหารและสุขภาพท้องถิ่นไทยและต่อ โลกโซเชียลเพื่อตอบสนองตัวเช่นอากาศเช่นอุณหภูมิในการโฆษณาของสินค้าและรักษาจำนวนชุมชน ต้องให้พร้อมใช้ อำนาจศาสตร์ ไปแบบ เลือกสินค้า จากชิ้นส่วนของการชำระบำรุงนับผิดธรรมชาติ และลึกเจ้า',
    startDate: '29 SEP 25',
    startTime: 'Tuesday, 8:00 am',
    endDate: '15 OCT 25',
    endTime: 'Saturday, 7:00 pm',
    location: '3rd Floor The Street Shopping Mall',
    team: [
        'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=40&h=40&fit=crop&crop=face',
        'https://images.unsplash.com/photo-1494790108755-2616b612b395?w=40&h=40&fit=crop&crop=face',
        'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=40&h=40&fit=crop&crop=face',
        'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=40&h=40&fit=crop&crop=face',
        'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=40&h=40&fit=crop&crop=face',
        'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=40&h=40&fit=crop&crop=face',
    ],
    socials: [
        { platform: 'facebook', link: 'https://facebook.com/eventlink' },
        { platform: 'linkedin', link: 'https://linkedin.com/company/eventlink' },
        { platform: 'instagram', link: 'https://instagram.com/eventlink' },
        { platform: 'twitter', link: 'https://twitter.com/eventlink' },
        // google and whatsapp not included - will show as gray
    ],
};
