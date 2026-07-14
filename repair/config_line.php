<?php
/**
 * การตั้งค่าแจ้งเตือน LINE ให้กลุ่มช่างซ่อม
 *
 * LINE Notify ปิดบริการแล้ว (มี.ค. 2025) — ใช้ LINE Messaging API แทน
 *
 * วิธีตั้งค่าโดยย่อ:
 * 1. สร้าง LINE Official Account + Messaging API channel ที่ https://developers.line.biz
 * 2. คัดลอก Channel Access Token มาใส่ด้านล่าง
 * 3. เชิญบอทเข้ากลุ่มช่าง แล้วหา Group ID (จาก webhook หรือเครื่องมือ debug)
 * 4. ใส่ Group ID ด้านล่าง
 *
 * ถ้าไม่ใส่ค่าไว้ (ปล่อยว่าง) ระบบจะข้ามการแจ้งเตือนโดยไม่ error
 */
return [
    // ใส่ Channel Access Token (long-lived) ของ Messaging API
    'channel_access_token' => '',

    // ใส่ Group ID ของกลุ่มช่างซ่อม เช่น Cxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
    'group_id' => '',
];
