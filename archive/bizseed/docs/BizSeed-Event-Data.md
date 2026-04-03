# BizSeed Event Data

This document contains the original BizSeed event data that was used for the MVP. This data has been extracted from the seeders for reference purposes.

---

## Event Details

| Field | Value |
|-------|-------|
| **Name** | Bizseed |
| **Slug** | bizseed |
| **Status** | published |
| **Start Date** | 2025-11-01 09:00:00 |
| **End Date** | 2025-11-01 18:00:00 |
| **Venue** | Chaloem Rajakumari 60 Building, Chamchuri 10 Room 301 |
| **Capacity** | 30 seats |

### Description
> Grow Your Entrepreneurial Spirit - เรียนรู้จาก CEO Startup พร้อมตอบคำถาม Q&A อย่างใกล้ชิด, มัดรวม 5 Workshops แบบเข้มข้น ที่จะทำให้คุณ go beyond limits

---

## Organization Details

| Field | Value |
|-------|-------|
| **Name** | BizSeed |
| **Slug** | bizseed |
| **Address** | Bangkok, Thailand |
| **Logo** | /storage/logo_black_white.png |

### Description
> BizSeed helps entrepreneurs grow their business through workshops, networking events, and mentorship programs.

---

## Organizer User

| Field | Value |
|-------|-------|
| **Full Name** | BizSeed Organizer |
| **Display Name** | bizseed_organizer |
| **Email** | organizer@bizseed.com |
| **Password** | password (hashed) |
| **Job Title** | Event Organizer |
| **Organization** | BizSeed |
| **Location** | Bangkok, Thailand |

---

## Ticket

| Field | Value |
|-------|-------|
| **Name** | BizSeed Premium Ticket |
| **Price** | 1,890.00 THB |
| **Quantity** | 5 tickets total |
| **Max Per User** | 1 ticket |

### Ticket Description

```
✅ **What's Included:**
- เรียนรู้จาก CEO Startup พร้อมตอบคำถาม Q&A อย่างใกล้ชิด
- มัดรวม 5 Workshops แบบเข้มข้น ที่จะทำให้คุณ go beyond limits
- Personalized Feedback
- Certificate PassionSeed x CSII
- โอกาส Networking กับเพื่อนที่มีความชอบเหมือนกัน
- อาหารกลางวัน + SnackBox
- Project Consulting พาวางแผนเป้าหมายต่อใน Phase 2
- Journey Map By Passion Seed Exclusive

🗓 **Date:** 1 November, 2025
⏰ **Time:** 9:00 a.m. - 18:00 p.m.
🏢 **Location:** Chaloem Rajakumari 60 Building, Chamchuri 10 Room 301
🔥 **Only 30 seats available**
```

---

## Promotions (Commented Out in Original)

These promotions were defined but commented out:

| Name | Description | Value | Min Qty | Max Qty |
|------|-------------|-------|---------|---------|
| 2 Tickets - Save 200 THB | Buy 2 tickets and save 200 THB! | 200 | 2 | 2 |
| 3 Tickets - Save 300 THB | Buy 3 tickets and save 300 THB! | 300 | 3 | 3 |
| 4 Tickets - Save 400 THB | Buy 4 tickets and save 400 THB! | 400 | 4 | 4 |
| 5+ Tickets - Save 500 THB | Buy 5 or more tickets and save 500 THB! | 500 | 5 | null |

---

## Organizer Questions (Registration Form)

### Question 1: Thai Nickname
| Field | Value |
|-------|-------|
| **Thai** | ชื่อเล่น (ภาษาไทย) |
| **English** | Thai nickname |
| **Type** | text |
| **Required** | Yes |
| **Validation** | max: 100 |

### Question 2: English Nickname
| Field | Value |
|-------|-------|
| **Thai** | - |
| **English** | Nick Name (in English) |
| **Type** | text |
| **Required** | Yes |
| **Validation** | max: 100 |

### Question 3: Gender
| Field | Value |
|-------|-------|
| **Thai** | เพศ (Gender) |
| **English** | Gender |
| **Type** | radio |
| **Required** | Yes |
| **Options** | ชาย, หญิง, LGBTQ+, ไม่อยากความเห็น |

### Question 4: Education Level
| Field | Value |
|-------|-------|
| **Thai** | ระดับชั้นที่กำลังศึกษาอยู่ในปัจจุบัน |
| **English** | Current education level |
| **Type** | text |
| **Required** | Yes |
| **Validation** | max: 200 |

### Question 5: Coming Alone or With Friends
| Field | Value |
|-------|-------|
| **Thai** | มาจากนี้คนเดียวหรือมากับเพื่อน? |
| **English** | Coming alone or with friends? |
| **Type** | button_group |
| **Required** | Yes |
| **Options** | มาคนเดียว, มากับเพื่อนอีกกี่คน, มาเป็นกลุ่ม, มาเป็นโรงเรียน!! |

### Question 6: Line ID
| Field | Value |
|-------|-------|
| **Thai** | Line ID (ใช้สำหรับติดต่อในกรณีฉุกเฉิน) |
| **English** | Line ID for emergency contact |
| **Type** | text |
| **Required** | Yes |
| **Validation** | max: 100 |

### Question 7: Business Experience Rating
| Field | Value |
|-------|-------|
| **Thai** | ปีพื้นฐานการทำธุรกิจมาเล็วมากน้อยแค่ไหน |
| **English** | Business foundation experience |
| **Type** | rating |
| **Required** | Yes |
| **Options** | max: 10, labels: [ยังไม่เคยลอง, ประสบการณ์ตรม] |
| **Validation** | min: 1, max: 10 |

### Question 8: How Did You Hear About BizSeed
| Field | Value |
|-------|-------|
| **Thai** | คนรู้จักงาน BizSeed มาจากช่องทางใดบ้าง |
| **English** | How did you hear about BizSeed? |
| **Type** | checkbox |
| **Required** | Yes |
| **Options** | |

Options:
- ผ่าน EventLink
- Instagram feeds (post / reels) @passion__seed.th
- Tiktok @passion__seed.th
- IG story ของคนรู้จัก
- IG story ของพี่ ๆ Speakers
- กลุ่ม Facebook
- Line Group
- โปสเตอร์ (on-site)
- ผู้ปกครอง

---

## Notes

- This event was the MVP launch event for EventLink
- The organization was attached to the organizer as "owner" role
- The event was linked to the organization after creation
