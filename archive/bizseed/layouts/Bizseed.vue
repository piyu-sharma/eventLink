<script setup lang="ts">
import BizSeedFooter from '@/components/features/events/bizseed/BizSeedFooter.vue';
import BizSeedNavigation from '@/components/features/events/bizseed/BizSeedNavigation.vue';
import type { BizSeedFooterInfo, BizSeedSocialLink } from '@/types/bizseed';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const user = page.props.auth?.user;

// Footer company info
const companyInfo: BizSeedFooterInfo = {
    companyName: 'BizSeed by PassionSeed x CSII',
    address: 'Chaloem Rajakumari 60 Building, Chamchuri 10, Wang Mai, Pathum Wan, Bangkok 10330',
    phone: '+66 02 218 3555',
    email: 'contact@passionseed.org',
    latitude: 13.7377842,
    longitude: 100.5309292,
};

// Social links
const socialLinks: BizSeedSocialLink[] = [
    { id: 'facebook', platform: 'Facebook', url: 'https://www.facebook.com', iconUrl: '/storage/bizseed/partners/social_icons/facebook.svg' },
    { id: 'instagram', platform: 'Instagram', url: 'https://www.instagram.com', iconUrl: '/storage/bizseed/partners/social_icons/instagram.png' },
    { id: 'twitter', platform: 'X (Twitter)', url: 'https://twitter.com', iconUrl: '/storage/bizseed/partners/social_icons/X.png' },
    { id: 'linkedin', platform: 'LinkedIn', url: 'https://www.linkedin.com', iconUrl: '/storage/bizseed/partners/social_icons/linkedin.png' },
    { id: 'whatsapp', platform: 'WhatsApp', url: 'https://wa.me', iconUrl: '/storage/bizseed/partners/social_icons/whatsapp.png' },
    { id: 'google', platform: 'Google', url: 'https://www.google.com', iconUrl: '/storage/bizseed/partners/social_icons/google.png' },
];

// Navigation links
const navigationLinks: string[] = ['About Us', 'Tickets / Registration', 'Join Us', 'News and Articles'];
</script>

<template>
    <div>
        <BizSeedNavigation logo-url="/storage/bizseed/bizseed_logo.png" :user="user" />

        <slot />

        <BizSeedFooter :company-info="companyInfo" :social-links="socialLinks" :navigation-links="navigationLinks" />
    </div>
</template>
