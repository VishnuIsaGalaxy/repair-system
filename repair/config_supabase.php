<?php
/**
 * การตั้งค่า Supabase
 *
 * วิธีตั้งค่า:
 * 1. สร้างโปรเจกต์ที่ https://supabase.com
 * 2. ไปที่ SQL Editor รันไฟล์ supabase_schema.sql
 * 3. สร้าง Storage bucket ชื่อตามค่า bucket ด้านล่าง (เช่น repair-images) แล้วตั้ง Public
 * 4. คัดลอก Project URL + service_role key จาก Project Settings > API
 * 5. ใส่ค่าด้านล่าง แล้วตั้ง enabled = true
 *
 * หมายเหตุ: ใช้ service_role ที่ฝั่งเซิร์ฟเวอร์ PHP เท่านั้น ห้ามใส่ใน JavaScript ฝั่งเบราว์เซอร์
 */
return [
    // เปิด/ปิดการซิงก์ไป Supabase
    'enabled' => false,

    // เช่น https://xxxxxxxx.supabase.co
    'url' => 'postgresql://postgres:3123Mr*9*6*5*22@db.zslnfwvqnxnhqjcmjljv.supabase.co:5432/postgres',

    // แนะนำใช้ service_role key (ฝั่งเซิร์ฟเวอร์เท่านั้น)
    'service_role_key' => 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InpzbG5md3ZxbnhuaHFqY21qbGp2Iiwicm9sZSI6InNlcnZpY2Vfcm9sZSIsImlhdCI6MTc4Mzk3Njg1NiwiZXhwIjoyMDk5NTUyODU2fQ.bAm_hVaQwCdY73NY3PTe9tjq7GMpNKekS6hGu0KpRpg',

    // ชื่อตารางใน Postgres
    'table' => 'repairs',

    // ชื่อ Storage bucket สำหรับรูปภาพ
    'bucket' => 'repair-images',

    // อัปโหลดรูปขึ้น Storage ด้วยหรือไม่
    'upload_images' => true,
];
