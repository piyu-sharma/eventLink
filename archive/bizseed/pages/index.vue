<script setup lang="ts">
import BizSeedBanner from '@/components/features/events/bizseed/BizSeedBanner.vue';
import BizSeedBenefits from '@/components/features/events/bizseed/BizSeedBenefits.vue';
import BizSeedCountdown from '@/components/features/events/bizseed/BizSeedCountdown.vue';
import BizSeedHighlights from '@/components/features/events/bizseed/BizSeedHighlights.vue';
import BizSeedKeyInfo from '@/components/features/events/bizseed/BizSeedKeyInfo.vue';
import BizSeedSpeakers from '@/components/features/events/bizseed/BizSeedSpeakers.vue';
import BizSeedSponsors from '@/components/features/events/bizseed/BizSeedSponsors.vue';
import BizSeedLayout from '@/layouts/events/Bizseed.vue';
import type { BizSeedHighlight, BizSeedPartner, BizSeedSpeaker, BizSeedSponsor } from '@/types/bizseed';
import { Head, router } from '@inertiajs/vue3';

// Event highlights data
const highlights: BizSeedHighlight[] = [
    { id: 1, label: 'ลงมือทำจริง', image: '/storage/bizseed/highlights/1.jpg' },
    { id: 2, label: 'ฝึกมุมมองแบบผู้ประกอบการ', image: '/storage/bizseed/highlights/2.jpg' },
    { id: 3, label: 'พื้นที่นี้พลาดได้', image: '/storage/bizseed/highlights/3.jpg' },
];

// Speakers data
const speakers: BizSeedSpeaker[] = [
    {
        id: 1,
        name: 'Tupthai Ritthaprom',
        title: 'CEO & Co-founder of HAAB',
        description: '250M+ baht in sales Visionary Entrepreneur',
        photoUrl: '/storage/bizseed/speakers/tupthai.png',
    },
    {
        id: 2,
        name: 'Pasu Akaniwan',
        title: 'CEO & Co-founder of Noc Care',
        description: 'BAScii Graduate Business Development',
        photoUrl: '/storage/bizseed/speakers/tonmai.png',
    },
    {
        id: 3,
        name: 'Pakorn Choochuay',
        title: 'Solopreneur & เจ้าของช่อง PakornWin',
        description: 'Business Consulting Why Consulting',
        photoUrl: '/storage/bizseed/speakers/pakorn.png',
    },
    {
        id: 4,
        name: 'Krittin Wichaidit',
        title: 'Co-founder of FlowIt',
        description: 'BAScii Student MC Host',
        photoUrl: '/storage/bizseed/speakers/krittin.png',
    },
];

// Benefits data
const benefits: string[] = [
    'เรียนรู้จาก CEO Startup พร้อมตอบ คำถาม Q&A อย่างใกล้ชิด',
    'มัดรวม 5 Workshops แบบเข้มข้น ที่จะทำให้คุณ go beyond limits',
    'Personalized Feedback',
    'Certificate PassionSeed x CSII',
    'โอกาส Networking กับเพื่อนที่มีความชอบ เหมือนกัน',
    'อาหารกลางวัน + SnackBox',
    'Project Consulting พาวางแผนเป้าหมายต่อใน Phase 2',
    'Journey Map By Passion Seed Exclusive',
];

// Key information data
const keyInfoItems: string[] = [
    'ลงมือทำจริง ไม่ใช่แค่นั่งฟังผู้เข้าร่วมจะไม่ได้แค่รับฟังบรรยาย แต่จะได้เล่นเกม ทำกิจกรรม ลงมือคิด ทดลอง และสร้างไอเดียของตัวเองแบบเรียลไทม์ ผ่านโจทย์และสถานการณ์สมมติที่ออกแบบมาให้คิดเป็น ทำเป็น และแก้ปัญหาเป็น',
    '🎁 พื้นที่ที่ "พลาดได้" โดยไม่ถูกตัดสินBizSeed ออกแบบให้เป็น Sandbox ที่ปลอดภัยต่อการลองผิด ลองทำ และตัดสินใจแบบไม่ต้องกลัวว่า "จะผิด" เพื่อให้เด็กได้ฝึกทักษะการยืดหยุ่น ความกล้าคิดกล้าทำ และการเรียนรู้จากผลลัพธ์จริง',
    '🚀 โฟกัสทักษะที่จำเป็นในโลกอนาคตตลอดกิจกรรมจะฝึก 21st Century Skills อย่างเข้มข้น ไม่ว่าจะเป็น Critical Thinking, Creativity, Decision-Making, Communication และ Leadership ซึ่งเป็นทักษะที่โรงเรียนไม่ค่อยสอน แต่ใช้ได้จริงตลอดชีวิต',
    '🌟 มีช่วงสะท้อนคิด และเชื่อมโยงกับตัวเองไม่ใช่แค่ทำกิจกรรมแล้วจบ แต่จะมีการชวนทบทวนสิ่งที่ทำ สิ่งที่เรียนรู้ และสิ่งที่เชื่อมโยงกับชีวิต เป้าหมาย หรือเส้นทางในอนาคต เพื่อให้เด็กเข้าใจตัวเองและมองเห็นศักยภาพของตัวเองชัดขึ้น',
    '🧑‍💻 ฝึกมุมมองแบบผู้ประกอบการตั้งแต่ยังเรียนอยู่กระบวนการ โจทย์ และเมนเทอร์จะช่วยปลูก Mindset ของผู้สร้าง (Entrepreneurial Mindset) เช่น การแก้ปัญหา การมองหาโอกาส การริเริ่ม และการเปลี่ยนความคิดให้ "ทำได้จริง"',
    '👯‍♀️ ได้แรงบันดาลใจทั้งจากเพื่อนและรุ่นพี่ต้นแบบไม่ต้องเรียนคนเดียว แต่จะได้เจอเพื่อนที่มีไฟเหมือนกัน แลกเปลี่ยนไอเดีย ทำงานร่วมกัน และได้เจอ Role Model ที่ประสบความสำเร็จจริง เพื่อเห็นภาพว่า "เราก็ไปถึงตรงนั้นได้เหมือนกัน"',
];

// Sponsors data
const sponsors: BizSeedSponsor[] = [
    { id: 1, name: 'KohKae', logoUrl: '/storage/bizseed/sponsors/kohkae.png', websiteUrl: 'https://www.kohkae.com/' },
    { id: 2, name: 'Lactasoy', logoUrl: '/storage/bizseed/sponsors/Lactasoy.png', websiteUrl: 'https://www.lactasoy.com/' },
];

// Partners data
const partners: BizSeedPartner[] = [
    { id: 1, name: 'PassionSeed', logoUrl: '/storage/bizseed/partners/passion_seed.png', websiteUrl: 'https://www.passionseed.org/' },
    { id: 2, name: 'CSII', logoUrl: '/storage/bizseed/partners/csii.png', websiteUrl: 'https://csii.chula.ac.th/' },
    { id: 3, name: 'Eventlink', logoUrl: '/storage/bizseed/partners/eventlink.png', websiteUrl: 'https://www.linkmyexpo.com/' },
];

// Navigation handlers
const handlePrimaryClick = () => {
    router.visit('/events/bizseed/ticket');
};
</script>

<template>
    <Head>
        <title>BizSeed - ค่ายพัฒนาทักษะแบบลงมือทำ สำหรับนักเรียนมัธยมปลาย | EventLink</title>
        <meta
            name="description"
            content="BizSeed คือค่ายพัฒนาทักษะแบบลงมือทำ สำหรับน้องมัธยมปลาย ที่อยากเปิดโลกด้านธุรกิจ การคิดสร้างสรรค์ และการแก้ปัญหา ผ่านกิจกรรมที่สนุก และครีเอทีฟ"
        />

        <!-- Open Graph / Facebook -->
        <meta property="og:type" content="event" />
        <meta property="og:title" content="BizSeed - ค่ายพัฒนาทักษะแบบลงมือทำ สำหรับนักเรียนมัธยมปลาย" />
        <meta
            property="og:description"
            content="เรียนรู้จาก CEO Startup พร้อมตอบคำถาม Q&A อย่างใกล้ชิด มัดรวม 5 Workshops แบบเข้มข้น ที่จะทำให้คุณ go beyond limits"
        />
        <meta property="og:image" content="/storage/bizseed/banner.png" />
        <meta property="og:image:width" content="1200" />
        <meta property="og:image:height" content="630" />

        <!-- Twitter -->
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" content="BizSeed - ค่ายพัฒนาทักษะแบบลงมือทำ สำหรับนักเรียนมัธยมปลาย" />
        <meta
            name="twitter:description"
            content="เรียนรู้จาก CEO Startup พร้อมตอบคำถาม Q&A อย่างใกล้ชิด มัดรวม 5 Workshops แบบเข้มข้น ที่จะทำให้คุณ go beyond limits"
        />
        <meta name="twitter:image" content="/storage/bizseed/banner.png" />
    </Head>

    <BizSeedLayout>
        <BizSeedBanner banner-image-url="/storage/bizseed/banner.png" cta-button-text="ลงทะเบียนเพื่อเข้าร่วมงาน" />

        <BizSeedCountdown :target-date="new Date('2025-10-31T15:00:00+07:00')" reminder-text="Sign up before the application closes!" />

        <BizSeedHighlights
            title="Event Highlights"
            description="BizSeed คือค่ายพัฒนาทักษะแบบลงมือทำ สำหรับน้องมัธยมปลาย ที่อยากเปิดโลกด้านธุรกิจ การคิดสร้างสรรค์ และการแก้ปัญหา ผ่านกิจกรรมที่สนุก และครีเอทีฟ"
            :highlights="highlights"
            primary-button-text="สมัครเข้าร่วมค่าย"
            secondary-button-text="ดูรายละเอียดกิจกรรม"
            :on-primary-click="handlePrimaryClick"
        />

        <BizSeedBenefits title="มางานนี้ได้อะไรบ้าง?" :benefits="benefits" />

        <BizSeedSpeakers title="Speaker List" :speakers="speakers" />

        <BizSeedKeyInfo title="Key Highlights ของ BizSeed" :info-items="keyInfoItems" />

        <BizSeedSponsors title="Sponsors and Partners" :sponsors="sponsors" :partners="partners" cta-button-text="Register Now!" />
    </BizSeedLayout>
</template>
