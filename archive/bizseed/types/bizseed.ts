export interface BizSeedHighlight {
    id: number;
    label: string;
    image: string;
}

export interface BizSeedSpeaker {
    id: number;
    name: string;
    title: string;
    description: string;
    photoUrl: string;
}

export interface BizSeedSponsor {
    id: number;
    name: string;
    logoUrl: string;
    websiteUrl: string;
}

export interface BizSeedPartner {
    id: number;
    name: string;
    logoUrl: string;
    websiteUrl: string;
}

export interface BizSeedFooterInfo {
    companyName: string;
    address: string;
    phone: string;
    email: string;
    latitude?: number;
    longitude?: number;
}

export interface BizSeedSocialLink {
    id: string;
    platform: string;
    url: string;
    iconUrl: string;
}
