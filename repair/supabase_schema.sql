-- รันใน Supabase Dashboard > SQL Editor
-- สร้างตาราง repairs ให้ตรงกับระบบแจ้งซ่อม PHP

create table if not exists public.repairs (
  id bigint primary key,
  fullname text not null,
  booking_date date,
  booking_time time,
  building text not null default '',
  floor text not null default '',
  room text not null default '',
  details text not null default '',
  image text,
  after_image text,
  status text not null default 'รอตรวจสอบ',
  reject_reason text,
  user_confirmed boolean not null default false,
  confirmed_at timestamptz,
  rating smallint check (rating is null or (rating between 1 and 5)),
  rating_comment text,
  confirm_token text,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create index if not exists repairs_created_at_idx on public.repairs (created_at desc);
create index if not exists repairs_status_idx on public.repairs (status);

-- ใช้ service_role จาก PHP จึงปิด RLS ได้ หรือเปิดแล้วอนุญาต service_role
alter table public.repairs enable row level security;

-- นโยบายอ่านสาธารณะ (ถ้าต้องการเปิด dashboard/excel จากภายนอกในอนาคต)
drop policy if exists "Public read repairs" on public.repairs;
create policy "Public read repairs"
  on public.repairs for select
  using (true);

-- Storage: สร้าง bucket ชื่อ repair-images ที่ Storage > New bucket (Public)
-- หรือรันคำสั่งด้านล่าง (อาจต้องมีสิทธิ์)
insert into storage.buckets (id, name, public)
values ('repair-images', 'repair-images', true)
on conflict (id) do update set public = true;

drop policy if exists "Public read repair images" on storage.objects;
create policy "Public read repair images"
  on storage.objects for select
  using (bucket_id = 'repair-images');

drop policy if exists "Service upload repair images" on storage.objects;
create policy "Service upload repair images"
  on storage.objects for insert
  with check (bucket_id = 'repair-images');

drop policy if exists "Service update repair images" on storage.objects;
create policy "Service update repair images"
  on storage.objects for update
  using (bucket_id = 'repair-images');
