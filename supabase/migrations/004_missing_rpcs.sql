-- =====================================================================
-- AURORA SEWA KEBAYA — 004: RPC yang dipanggil frontend tapi belum ada
-- Idempotent. Jalankan SETELAH 001–003.
-- =====================================================================

-- ---------------------------------------------------------------------
-- Shipping / Ambil di Toko (kolom bookings)
-- ---------------------------------------------------------------------
alter table public.bookings add column if not exists pickup_method text not null default 'STORE_PICKUP';
alter table public.bookings add column if not exists shipping_recipient text;
alter table public.bookings add column if not exists shipping_phone text;
alter table public.bookings add column if not exists shipping_address text;
alter table public.bookings add column if not exists shipping_date date;
alter table public.bookings add column if not exists return_ship_date date;
alter table public.bookings add column if not exists return_arrival_date date;
alter table public.bookings add column if not exists shipping_notes text;
alter table public.bookings add column if not exists shipping_courier text;
alter table public.bookings add column if not exists shipping_tracking_number text;

-- ---------------------------------------------------------------------
-- PRODUCT SCHEDULE PUBLIC — wrapper anon-friendly dari product_schedule
-- ---------------------------------------------------------------------
create or replace function public.product_schedule_public(p_product_id uuid, p_start date, p_end date)
returns json
language sql
stable
security definer
set search_path = public
as $$
  select public.product_schedule(p_product_id, p_start, p_end);
$$;

-- ---------------------------------------------------------------------
-- UPDATE BOOKING (edit header + ganti item, cek availability)
-- ---------------------------------------------------------------------
create or replace function public.update_booking(p_booking_id uuid, p jsonb)
returns json
language plpgsql
security definer
set search_path = public
as $$
declare
  v_b bookings%rowtype;
  v_customer uuid := nullif(p->>'customer_id','')::uuid;
  v_start date := (p->>'start_date')::date;
  v_end date := (p->>'end_date')::date;
  v_event date := nullif(p->>'event_date','')::date;
  v_discount numeric := coalesce((p->>'discount')::numeric, 0);
  v_deposit numeric := coalesce((p->>'deposit')::numeric, 0);
  v_notes text := p->>'notes';
  v_items jsonb := coalesce(p->'items','[]'::jsonb);
  v_item jsonb;
  v_subtotal numeric := 0;
  v_total numeric;
  v_paid numeric;
  v_avail json;
begin
  if auth.uid() is null then raise exception 'not_authenticated'; end if;

  select * into v_b from bookings where id = p_booking_id for update;
  if not found then raise exception 'booking_not_found'; end if;
  if v_b.status in ('RENTED','COMPLETED','RETURNED','CANCELLED') then
    raise exception 'booking_locked:%', v_b.status;
  end if;

  if v_customer is null or v_start is null or v_end is null or v_end < v_start then
    raise exception 'invalid_payload';
  end if;
  if jsonb_array_length(v_items) = 0 then raise exception 'items_required'; end if;

  -- Validasi availability untuk rentang baru (termasuk item lama yang tetap)
  for v_item in select * from jsonb_array_elements(v_items) loop
    v_avail := check_availability((v_item->>'product_id')::uuid, v_start, v_end);
    if (v_avail->>'available')::int < coalesce((v_item->>'quantity')::int, 1) then
      raise exception 'not_available:%:%', (v_item->>'product_id'), (v_avail->>'available');
    end if;
  end loop;

  update bookings set
    customer_id = v_customer,
    start_date = v_start,
    end_date = v_end,
    event_date = v_event,
    discount = v_discount,
    deposit = v_deposit,
    notes = v_notes
  where id = p_booking_id;

  delete from booking_items where booking_id = p_booking_id;

  for v_item in select * from jsonb_array_elements(v_items) loop
    insert into booking_items(booking_id, product_id, inventory_item_id, quantity, rental_price, subtotal, notes)
    values (
      p_booking_id,
      (v_item->>'product_id')::uuid,
      nullif(v_item->>'inventory_item_id','')::uuid,
      coalesce((v_item->>'quantity')::int, 1),
      coalesce((v_item->>'rental_price')::numeric, 0),
      coalesce((v_item->>'rental_price')::numeric, 0) * coalesce((v_item->>'quantity')::int, 1),
      v_item->>'notes'
    );
    v_subtotal := v_subtotal + coalesce((v_item->>'rental_price')::numeric, 0) * coalesce((v_item->>'quantity')::int, 1);
  end loop;

  v_total := v_subtotal - v_discount;
  if v_total < 0 then v_total := 0; end if;

  select coalesce(sum(amount),0) into v_paid from payments where invoice_id in (
    select id from invoices where booking_id = p_booking_id
  );
  if v_paid > v_total then
    raise exception 'paid_exceeds_new_total';
  end if;

  update bookings set subtotal = v_subtotal, total = v_total where id = p_booking_id;

  update invoices set
    subtotal = v_subtotal,
    discount = v_discount,
    deposit = v_deposit,
    total = v_total,
    paid = v_paid,
    remaining = v_total - v_paid,
    status = case when v_total - v_paid <= 0 then 'PAID'
                  when v_paid > 0 then 'PARTIAL'
                  else 'UNPAID' end
  where booking_id = p_booking_id;

  perform log_audit('update','booking', p_booking_id, 'Update booking ' || v_b.booking_number);

  return json_build_object(
    'booking_id', p_booking_id,
    'booking_number', v_b.booking_number,
    'subtotal', v_subtotal,
    'total', v_total
  );
end; $$;

-- ---------------------------------------------------------------------
-- CANCEL BOOKING (status + invoice; payment/DP tetap)
-- ---------------------------------------------------------------------
create or replace function public.cancel_booking(p_booking_id uuid)
returns json
language plpgsql
security definer
set search_path = public
as $$
declare
  v_b bookings%rowtype;
begin
  if auth.uid() is null then raise exception 'not_authenticated'; end if;

  select * into v_b from bookings where id = p_booking_id for update;
  if not found then raise exception 'booking_not_found'; end if;
  if v_b.status = 'CANCELLED' then raise exception 'booking_already_cancelled'; end if;
  if v_b.status in ('RENTED','COMPLETED','RETURNED') then
    raise exception 'booking_cannot_be_cancelled:%', v_b.status;
  end if;

  update bookings set status = 'CANCELLED' where id = p_booking_id;
  update invoices set status = 'CANCELLED', remaining = 0
    where booking_id = p_booking_id and status <> 'CANCELLED';

  perform log_audit('cancel','booking', p_booking_id, 'Cancel booking ' || v_b.booking_number);

  return json_build_object('booking_id', p_booking_id, 'status', 'CANCELLED');
end; $$;

-- ---------------------------------------------------------------------
-- CUSTOMER REQUESTS (pengajuan publik dari katalog /sewa)
-- ---------------------------------------------------------------------
create table if not exists public.customer_requests (
  id uuid primary key default gen_random_uuid(),
  name text not null,
  phone text not null,
  whatsapp text,
  email text,
  address text,
  city text,
  province text,
  postal_code text,
  product_id uuid references public.products(id) on delete set null,
  rental_start_date date not null,
  rental_end_date date not null,
  event_date date,
  fulfillment_method text default 'PICKUP',
  fitting_method text,
  fitting_date date,
  fitting_time text,
  notes text,
  terms_accepted boolean not null default false,
  status text not null default 'PENDING' check (status in ('PENDING','APPROVED','REJECTED')),
  rejection_reason text,
  processed_by uuid references auth.users(id),
  processed_at timestamptz,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);
create index if not exists idx_creq_status on public.customer_requests(status);
create index if not exists idx_creq_created on public.customer_requests(created_at desc);

drop trigger if exists trg_touch_customer_requests on public.customer_requests;
create trigger trg_touch_customer_requests
  before update on public.customer_requests
  for each row execute function public.touch_updated_at();

-- RLS
alter table public.customer_requests enable row level security;
drop policy if exists p_creq_all on public.customer_requests;
create policy p_creq_all on public.customer_requests for all to authenticated using (true) with check (true);

-- ---------------------------------------------------------------------
-- SUBMIT CUSTOMER REQUEST (anon / public)
-- ---------------------------------------------------------------------
create or replace function public.submit_customer_request(p_data jsonb)
returns json
language plpgsql
security definer
set search_path = public
as $$
declare
  v_id uuid;
  v_name text := nullif(trim(coalesce(p_data->>'name','')),'');
  v_phone text := nullif(trim(coalesce(p_data->>'phone','')),'');
  v_product uuid := nullif(p_data->>'product_id','')::uuid;
  v_start date := (p_data->>'rental_start_date')::date;
  v_end date := (p_data->>'rental_end_date')::date;
begin
  if v_name is null then raise exception 'name_required'; end if;
  if v_phone is null then raise exception 'phone_required'; end if;
  if v_product is null then raise exception 'product_required'; end if;
  if v_start is null or v_end is null or v_end < v_start then raise exception 'invalid_dates'; end if;
  if coalesce((p_data->>'terms_accepted')::boolean, false) = false then
    raise exception 'terms_required';
  end if;

  insert into public.customer_requests (
    name, phone, whatsapp, email, address, city, province, postal_code,
    product_id, rental_start_date, rental_end_date, event_date,
    fulfillment_method, fitting_method, fitting_date, fitting_time,
    notes, terms_accepted, status
  ) values (
    v_name,
    v_phone,
    nullif(trim(coalesce(p_data->>'whatsapp','')),''),
    nullif(trim(coalesce(p_data->>'email','')),''),
    nullif(trim(coalesce(p_data->>'address','')),''),
    nullif(trim(coalesce(p_data->>'city','')),''),
    nullif(trim(coalesce(p_data->>'province','')),''),
    nullif(trim(coalesce(p_data->>'postal_code','')),''),
    v_product,
    v_start,
    v_end,
    nullif(p_data->>'event_date','')::date,
    coalesce(p_data->>'fulfillment_method','PICKUP'),
    nullif(p_data->>'fitting_method',''),
    nullif(p_data->>'fitting_date','')::date,
    nullif(p_data->>'fitting_time',''),
    nullif(trim(coalesce(p_data->>'notes','')),''),
    true,
    'PENDING'
  ) returning id into v_id;

  return json_build_object(
    'success', true,
    'id', v_id,
    'message', 'Pengajuan berhasil dikirim. Silakan tunggu konfirmasi admin.'
  );
end; $$;

-- ---------------------------------------------------------------------
-- ADMIN LIST CUSTOMER REQUESTS
-- ---------------------------------------------------------------------
create or replace function public.admin_list_customer_requests(p_status text default null)
returns json
language plpgsql
stable
security definer
set search_path = public
as $$
declare v_role text; v json;
begin
  select role into v_role from profiles where id = auth.uid() and status = 'ACTIVE';
  if v_role is null or v_role not in ('OWNER','ADMIN','KASIR','STAFF') then
    raise exception 'not_authenticated';
  end if;

  select coalesce(json_agg(row_to_json(t) order by t.created_at desc), '[]'::json) into v
  from (
    select cr.id, cr.name, cr.phone, cr.whatsapp, cr.email,
           cr.address, cr.city, cr.province, cr.postal_code,
           cr.product_id, p.name as product_name, p.photo_url as product_photo,
           cr.rental_start_date, cr.rental_end_date, cr.event_date,
           cr.fulfillment_method, cr.fitting_method, cr.fitting_date, cr.fitting_time,
           cr.notes, cr.status, cr.rejection_reason,
           cr.created_at, cr.processed_at
    from customer_requests cr
    left join products p on p.id = cr.product_id
    where (p_status is null or cr.status = p_status)
    limit 500
  ) t;

  return v;
end; $$;

-- ---------------------------------------------------------------------
-- ADMIN PROCESS CUSTOMER REQUEST (APPROVE / REJECT)
-- ---------------------------------------------------------------------
create or replace function public.admin_process_customer_request(
  p_request_id uuid,
  p_action text,
  p_rejection_reason text default null
)
returns json
language plpgsql
security definer
set search_path = public
as $$
declare
  v_role text;
  r public.customer_requests%rowtype;
  v_customer uuid;
  v_cnum text;
begin
  select role into v_role from profiles where id = auth.uid() and status = 'ACTIVE';
  if v_role is null or v_role not in ('OWNER','ADMIN') then
    raise exception 'not_authorized';
  end if;

  select * into r from customer_requests where id = p_request_id for update;
  if not found then raise exception 'request_not_found'; end if;
  if r.status <> 'PENDING' then raise exception 'request_already_processed'; end if;

  if upper(p_action) = 'REJECT' then
    update customer_requests set
      status = 'REJECTED',
      rejection_reason = coalesce(nullif(trim(coalesce(p_rejection_reason,'')),''), 'Ditolak oleh admin'),
      processed_by = auth.uid(),
      processed_at = now()
    where id = p_request_id;
    return json_build_object('success', true, 'status', 'REJECTED');
  elsif upper(p_action) = 'APPROVE' then
    -- Cocokkan / buat pelanggan
    select id into v_customer from customers
    where phone = r.phone or (r.email is not null and email = r.email)
    limit 1;

    if v_customer is null then
      v_cnum := 'CST-' || to_char(now(),'YYYY') || '-' || lpad(nextval('seq_customer')::text, 6, '0');
      insert into customers (customer_code, name, phone, whatsapp, email, address, notes)
      values (v_cnum, r.name, r.phone, coalesce(r.whatsapp, r.phone), r.email, r.address,
              'Dibuat dari customer request')
      returning id into v_customer;
    end if;

    update customer_requests set
      status = 'APPROVED',
      processed_by = auth.uid(),
      processed_at = now()
    where id = p_request_id;

    perform log_audit('approve','customer_request', p_request_id, 'Approve request ' || r.name);
    return json_build_object('success', true, 'status', 'APPROVED', 'customer_id', v_customer);
  else
    raise exception 'invalid_action';
  end if;
end; $$;

-- ---------------------------------------------------------------------
-- GRANTS
-- ---------------------------------------------------------------------
-- Pastikan auth.uid() aman untuk JWT anon dengan sub kosong
-- (GoTrue kadang menimpa versi yang gagal cast "" -> uuid)
create or replace function auth.uid()
returns uuid
language sql
stable
as $$
  select nullif(
    coalesce(
      nullif(current_setting('request.jwt.claim.sub', true), ''),
      nullif(nullif(current_setting('request.jwt.claims', true), '')::jsonb ->> 'sub', '')
    ),
    ''
  )::uuid
$$;
grant execute on function auth.uid() to postgres, anon, authenticated, service_role;

grant usage on schema public to anon, authenticated, service_role;
grant execute on all functions in schema public to anon, authenticated, service_role;
alter default privileges in schema public grant execute on functions to anon, authenticated, service_role;

-- product_schedule_public & submit_customer_request aman untuk anon
grant execute on function public.product_schedule_public(uuid, date, date) to anon, authenticated, service_role;
grant execute on function public.submit_customer_request(jsonb) to anon, authenticated, service_role;
grant execute on function public.update_booking(uuid, jsonb) to authenticated, service_role;
grant execute on function public.cancel_booking(uuid) to authenticated, service_role;
grant execute on function public.admin_list_customer_requests(text) to authenticated, service_role;
grant execute on function public.admin_process_customer_request(uuid, text, text) to authenticated, service_role;

-- PostgREST schema cache
notify pgrst, 'reload schema';
