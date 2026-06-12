-- KasiKonnect Supabase schema for the Vercel SPA.
-- Run this in the Supabase SQL editor.

create extension if not exists pgcrypto;

create or replace function public.set_updated_at()
returns trigger
language plpgsql
as $$
begin
  new.updated_at = now();
  return new;
end;
$$;

create table if not exists public.profiles (
  id uuid primary key references auth.users(id) on delete cascade,
  full_name text not null,
  student_email text not null unique,
  phone text,
  institution text not null,
  avatar_url text,
  role text not null default 'student',
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.sa_universities (
  name text primary key,
  short_name text not null,
  domains text[] not null
);

insert into public.sa_universities (name, short_name, domains)
values
  ('Cape Peninsula University of Technology', 'CPUT', array['cput.ac.za']),
  ('Central University of Technology', 'CUT', array['cut.ac.za']),
  ('Durban University of Technology', 'DUT', array['dut.ac.za']),
  ('Mangosuthu University of Technology', 'MUT', array['mut.ac.za']),
  ('Nelson Mandela University', 'NMU', array['mandela.ac.za']),
  ('North-West University', 'NWU', array['nwu.ac.za']),
  ('Rhodes University', 'RU', array['ru.ac.za']),
  ('Sefako Makgatho Health Sciences University', 'SMU', array['smu.ac.za']),
  ('Sol Plaatje University', 'SPU', array['spu.ac.za']),
  ('Stellenbosch University', 'SU', array['sun.ac.za', 'maties.com']),
  ('Tshwane University of Technology', 'TUT', array['tut.ac.za']),
  ('University of Cape Town', 'UCT', array['uct.ac.za']),
  ('University of Fort Hare', 'UFH', array['ufh.ac.za']),
  ('University of Johannesburg', 'UJ', array['uj.ac.za']),
  ('University of KwaZulu-Natal', 'UKZN', array['ukzn.ac.za']),
  ('University of Limpopo', 'UL', array['ul.ac.za']),
  ('University of Mpumalanga', 'UMP', array['ump.ac.za']),
  ('University of Pretoria', 'UP', array['up.ac.za']),
  ('University of South Africa', 'UNISA', array['unisa.ac.za']),
  ('University of the Free State', 'UFS', array['ufs.ac.za']),
  ('University of the Western Cape', 'UWC', array['uwc.ac.za']),
  ('University of the Witwatersrand', 'Wits', array['wits.ac.za']),
  ('University of Venda', 'Univen', array['univen.ac.za']),
  ('University of Zululand', 'Unizulu', array['unizulu.ac.za']),
  ('Vaal University of Technology', 'VUT', array['vut.ac.za']),
  ('Walter Sisulu University', 'WSU', array['wsu.ac.za'])
on conflict (name) do update
set
  short_name = excluded.short_name,
  domains = excluded.domains;

grant select on public.sa_universities to anon, authenticated;

create or replace function public.student_email_matches_institution(
  p_email text,
  p_institution text
)
returns boolean
language sql
stable
set search_path = public
as $$
  select exists (
    select 1
    from public.sa_universities u
    cross join lateral unnest(u.domains) as d(domain_name)
    where u.name = p_institution
      and (
        lower(trim(coalesce(p_email, ''))) like '%@' || lower(d.domain_name)
        or lower(trim(coalesce(p_email, ''))) like '%.' || lower(d.domain_name)
      )
  );
$$;

create or replace function public.current_user_email_verified()
returns boolean
language sql
security definer
stable
set search_path = auth, public
as $$
  select exists (
    select 1
    from auth.users u
    where u.id = auth.uid()
      and coalesce(u.email_confirmed_at, u.confirmed_at) is not null
  );
$$;

create or replace function public.current_user_profile_complete()
returns boolean
language sql
security definer
stable
set search_path = public
as $$
  select exists (
    select 1
    from public.profiles p
    where p.id = auth.uid()
      and nullif(trim(p.full_name), '') is not null
      and nullif(trim(p.student_email), '') is not null
      and nullif(trim(coalesce(p.phone, '')), '') is not null
      and nullif(trim(p.institution), '') is not null
      and public.student_email_matches_institution(p.student_email, p.institution)
  );
$$;

create or replace function public.current_user_marketplace_ready()
returns boolean
language sql
security definer
stable
set search_path = public
as $$
  select public.current_user_email_verified()
    and public.current_user_profile_complete();
$$;

grant execute on function public.student_email_matches_institution(text, text) to anon, authenticated;
grant execute on function public.current_user_email_verified() to authenticated;
grant execute on function public.current_user_profile_complete() to authenticated;
grant execute on function public.current_user_marketplace_ready() to authenticated;

create table if not exists public.listings (
  id uuid primary key default gen_random_uuid(),
  seller_id uuid not null constraint listings_seller_id_fkey references public.profiles(id) on delete cascade,
  title text not null,
  description text not null,
  category text not null,
  listing_type text not null check (listing_type in ('SALE', 'SWAP', 'SERVICE')),
  condition text check (condition in ('new', 'used', 'good', 'fair')),
  price numeric(12, 2),
  location text,
  delivery_methods text[] not null default array['Campus meetup']::text[],
  image_urls text[] not null default array[]::text[],
  status text not null default 'active' check (status in ('active', 'sold', 'deleted')),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.listing_comments (
  id uuid primary key default gen_random_uuid(),
  listing_id uuid not null references public.listings(id) on delete cascade,
  user_id uuid not null constraint listing_comments_user_id_fkey references public.profiles(id) on delete cascade,
  body text not null,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.listing_upvotes (
  listing_id uuid not null references public.listings(id) on delete cascade,
  user_id uuid not null references public.profiles(id) on delete cascade,
  created_at timestamptz not null default now(),
  primary key (listing_id, user_id)
);

create table if not exists public.cart_items (
  id uuid primary key default gen_random_uuid(),
  buyer_id uuid not null references public.profiles(id) on delete cascade,
  listing_id uuid not null references public.listings(id) on delete cascade,
  quantity integer not null default 1 check (quantity > 0 and quantity <= 20),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  unique (buyer_id, listing_id)
);

create table if not exists public.orders (
  id uuid primary key default gen_random_uuid(),
  buyer_id uuid not null constraint orders_buyer_id_fkey references public.profiles(id) on delete cascade,
  total_amount numeric(12, 2) not null default 0,
  status text not null default 'placed' check (status in ('placed', 'confirmed', 'fulfilled', 'cancelled')),
  delivery_method text not null check (delivery_method in ('Campus meetup', 'Collection', 'PUDO locker', 'Local courier')),
  delivery_notes text,
  buyer_phone text,
  payment_method text not null check (payment_method in ('COD', 'MANUAL_EFT', 'SNAPSCAN')),
  payment_reference text,
  payment_status text not null default 'pending',
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.order_items (
  id uuid primary key default gen_random_uuid(),
  order_id uuid not null references public.orders(id) on delete cascade,
  listing_id uuid not null references public.listings(id) on delete restrict,
  seller_id uuid not null references public.profiles(id) on delete cascade,
  title text not null,
  unit_price numeric(12, 2) not null default 0,
  quantity integer not null default 1 check (quantity > 0),
  line_total numeric(12, 2) not null default 0,
  created_at timestamptz not null default now()
);

create index if not exists idx_listings_status_created on public.listings(status, created_at desc);
create index if not exists idx_listings_seller on public.listings(seller_id);
create index if not exists idx_comments_listing on public.listing_comments(listing_id, created_at);
create index if not exists idx_cart_buyer on public.cart_items(buyer_id);
alter table public.orders add column if not exists payment_reference text;

create index if not exists idx_orders_buyer on public.orders(buyer_id, created_at desc);
create unique index if not exists idx_orders_payment_reference on public.orders(payment_reference) where payment_reference is not null;
create index if not exists idx_order_items_seller on public.order_items(seller_id);

create or replace view public.public_profiles as
select
  id,
  full_name,
  institution,
  avatar_url
from public.profiles;

grant select on public.public_profiles to anon, authenticated;

drop trigger if exists profiles_set_updated_at on public.profiles;
create trigger profiles_set_updated_at
before update on public.profiles
for each row execute function public.set_updated_at();

drop trigger if exists listings_set_updated_at on public.listings;
create trigger listings_set_updated_at
before update on public.listings
for each row execute function public.set_updated_at();

drop trigger if exists comments_set_updated_at on public.listing_comments;
create trigger comments_set_updated_at
before update on public.listing_comments
for each row execute function public.set_updated_at();

drop trigger if exists cart_items_set_updated_at on public.cart_items;
create trigger cart_items_set_updated_at
before update on public.cart_items
for each row execute function public.set_updated_at();

drop trigger if exists orders_set_updated_at on public.orders;
create trigger orders_set_updated_at
before update on public.orders
for each row execute function public.set_updated_at();

create or replace function public.checkout_cart(
  p_delivery_method text,
  p_delivery_notes text default '',
  p_buyer_phone text default '',
  p_payment_method text default 'COD'
)
returns table(order_id uuid, payment_reference text, total_amount numeric)
language plpgsql
security definer
set search_path = public
as $$
declare
  v_buyer uuid := auth.uid();
  v_order_id uuid;
  v_total numeric(12, 2);
  v_payment_reference text;
begin
  if v_buyer is null then
    raise exception 'Authentication required';
  end if;

  if not public.current_user_marketplace_ready() then
    raise exception 'Verified email and complete student profile are required';
  end if;

  if p_delivery_method not in ('Campus meetup', 'Collection', 'PUDO locker', 'Local courier') then
    raise exception 'Unsupported delivery method';
  end if;

  if p_payment_method not in ('COD', 'MANUAL_EFT', 'SNAPSCAN') then
    raise exception 'Unsupported payment method';
  end if;

  if exists (
    select 1
    from public.cart_items ci
    inner join public.listings l on l.id = ci.listing_id
    where ci.buyer_id = v_buyer
      and (
        l.status <> 'active'
        or l.listing_type not in ('SALE', 'SERVICE')
        or l.seller_id = v_buyer
      )
  ) then
    raise exception 'Cart contains listings that cannot be checked out';
  end if;

  select coalesce(sum(coalesce(l.price, 0) * ci.quantity), 0)
  into v_total
  from public.cart_items ci
  inner join public.listings l on l.id = ci.listing_id
  where ci.buyer_id = v_buyer
    and l.status = 'active'
    and l.listing_type in ('SALE', 'SERVICE')
    and l.seller_id <> v_buyer;

  if v_total <= 0 then
    raise exception 'Cart is empty';
  end if;

  v_payment_reference := 'KK-' || upper(substr(replace(gen_random_uuid()::text, '-', ''), 1, 10));

  insert into public.orders (
    buyer_id,
    delivery_method,
    delivery_notes,
    buyer_phone,
    payment_method,
    payment_reference,
    payment_status,
    total_amount,
    status
  )
  values (
    v_buyer,
    p_delivery_method,
    coalesce(p_delivery_notes, ''),
    coalesce(p_buyer_phone, ''),
    p_payment_method,
    v_payment_reference,
    case when p_payment_method = 'COD' then 'pay_on_delivery' else 'pending' end,
    v_total,
    'placed'
  )
  returning id into v_order_id;

  insert into public.order_items (
    order_id,
    listing_id,
    seller_id,
    title,
    unit_price,
    quantity,
    line_total
  )
  select
    v_order_id,
    l.id,
    l.seller_id,
    l.title,
    coalesce(l.price, 0),
    ci.quantity,
    coalesce(l.price, 0) * ci.quantity
  from public.cart_items ci
  inner join public.listings l on l.id = ci.listing_id
  where ci.buyer_id = v_buyer
    and l.status = 'active'
    and l.listing_type in ('SALE', 'SERVICE')
    and l.seller_id <> v_buyer;

  delete from public.cart_items
  where buyer_id = v_buyer;

  return query select v_order_id, v_payment_reference, v_total;
end;
$$;

grant execute on function public.checkout_cart(text, text, text, text) to authenticated;

create or replace function public.handle_new_user()
returns trigger
language plpgsql
security definer
set search_path = public
as $$
declare
  v_full_name text := coalesce(new.raw_user_meta_data ->> 'full_name', split_part(new.email, '@', 1), 'Student');
  v_student_email text := coalesce(new.email, '');
  v_phone text := coalesce(new.raw_user_meta_data ->> 'phone', '');
  v_institution text := coalesce(new.raw_user_meta_data ->> 'institution', '');
  v_avatar_url text := coalesce(new.raw_user_meta_data ->> 'avatar_url', '');
begin
  if v_institution <> '' and not public.student_email_matches_institution(v_student_email, v_institution) then
    v_institution := '';
  end if;

  insert into public.profiles (id, full_name, student_email, phone, institution, avatar_url)
  values (
    new.id,
    v_full_name,
    v_student_email,
    v_phone,
    v_institution,
    v_avatar_url
  )
  on conflict (id) do update
  set
    full_name = excluded.full_name,
    student_email = excluded.student_email,
    phone = excluded.phone,
    institution = excluded.institution,
    avatar_url = excluded.avatar_url,
    updated_at = now();
  return new;
end;
$$;

drop trigger if exists on_auth_user_created on auth.users;
create trigger on_auth_user_created
after insert on auth.users
for each row execute function public.handle_new_user();

alter table public.profiles enable row level security;
alter table public.listings enable row level security;
alter table public.listing_comments enable row level security;
alter table public.listing_upvotes enable row level security;
alter table public.cart_items enable row level security;
alter table public.orders enable row level security;
alter table public.order_items enable row level security;

drop policy if exists "Profiles are readable" on public.profiles;
drop policy if exists "Users read own profile" on public.profiles;
create policy "Users read own profile"
on public.profiles for select
using (auth.uid() = id);

drop policy if exists "Users insert own profile" on public.profiles;
create policy "Users insert own profile"
on public.profiles for insert
with check (
  auth.uid() = id
  and public.student_email_matches_institution(student_email, institution)
);

drop policy if exists "Users update own profile" on public.profiles;
create policy "Users update own profile"
on public.profiles for update
using (auth.uid() = id)
with check (
  auth.uid() = id
  and public.student_email_matches_institution(student_email, institution)
);

drop policy if exists "Active listings are readable" on public.listings;
create policy "Active listings are readable"
on public.listings for select
using (status = 'active' or seller_id = auth.uid());

drop policy if exists "Users create own listings" on public.listings;
create policy "Users create own listings"
on public.listings for insert
with check (
  auth.uid() = seller_id
  and public.current_user_marketplace_ready()
);

drop policy if exists "Users update own listings" on public.listings;
create policy "Users update own listings"
on public.listings for update
using (auth.uid() = seller_id)
with check (
  auth.uid() = seller_id
  and public.current_user_marketplace_ready()
);

drop policy if exists "Users delete own listings" on public.listings;
create policy "Users delete own listings"
on public.listings for delete
using (auth.uid() = seller_id);

drop policy if exists "Comments are readable" on public.listing_comments;
create policy "Comments are readable"
on public.listing_comments for select
using (true);

drop policy if exists "Users create own comments" on public.listing_comments;
create policy "Users create own comments"
on public.listing_comments for insert
with check (
  auth.uid() = user_id
  and public.current_user_marketplace_ready()
);

drop policy if exists "Users update own comments" on public.listing_comments;
create policy "Users update own comments"
on public.listing_comments for update
using (auth.uid() = user_id)
with check (
  auth.uid() = user_id
  and public.current_user_marketplace_ready()
);

drop policy if exists "Users delete own comments" on public.listing_comments;
create policy "Users delete own comments"
on public.listing_comments for delete
using (auth.uid() = user_id);

drop policy if exists "Upvotes are readable" on public.listing_upvotes;
create policy "Upvotes are readable"
on public.listing_upvotes for select
using (true);

drop policy if exists "Users create own upvotes" on public.listing_upvotes;
create policy "Users create own upvotes"
on public.listing_upvotes for insert
with check (
  auth.uid() = user_id
  and public.current_user_marketplace_ready()
);

drop policy if exists "Users delete own upvotes" on public.listing_upvotes;
create policy "Users delete own upvotes"
on public.listing_upvotes for delete
using (auth.uid() = user_id);

drop policy if exists "Users read own cart" on public.cart_items;
create policy "Users read own cart"
on public.cart_items for select
using (auth.uid() = buyer_id);

drop policy if exists "Users create own cart items" on public.cart_items;
create policy "Users create own cart items"
on public.cart_items for insert
with check (
  auth.uid() = buyer_id
  and public.current_user_marketplace_ready()
  and exists (
    select 1 from public.listings l
    where l.id = cart_items.listing_id
      and l.status = 'active'
      and l.listing_type in ('SALE', 'SERVICE')
      and l.seller_id <> auth.uid()
  )
);

drop policy if exists "Users update own cart items" on public.cart_items;
create policy "Users update own cart items"
on public.cart_items for update
using (auth.uid() = buyer_id)
with check (
  auth.uid() = buyer_id
  and public.current_user_marketplace_ready()
  and exists (
    select 1 from public.listings l
    where l.id = cart_items.listing_id
      and l.status = 'active'
      and l.listing_type in ('SALE', 'SERVICE')
      and l.seller_id <> auth.uid()
  )
);

drop policy if exists "Users delete own cart items" on public.cart_items;
create policy "Users delete own cart items"
on public.cart_items for delete
using (auth.uid() = buyer_id);

drop policy if exists "Order parties can read orders" on public.orders;
drop policy if exists "Buyers read own orders" on public.orders;
create policy "Buyers read own orders"
on public.orders for select
using (auth.uid() = buyer_id);

drop policy if exists "Users create own orders" on public.orders;
create policy "Users create own orders"
on public.orders for insert
with check (
  auth.uid() = buyer_id
  and public.current_user_marketplace_ready()
);

drop policy if exists "Buyers can update own open orders" on public.orders;
create policy "Buyers can update own open orders"
on public.orders for update
using (auth.uid() = buyer_id and status in ('placed', 'confirmed'))
with check (
  auth.uid() = buyer_id
  and public.current_user_marketplace_ready()
);

drop policy if exists "Order parties can read order items" on public.order_items;
create policy "Order parties can read order items"
on public.order_items for select
using (
  auth.uid() = seller_id
  or exists (
    select 1 from public.orders o
    where o.id = order_items.order_id and o.buyer_id = auth.uid()
  )
);

drop policy if exists "Buyers create items for own orders" on public.order_items;
create policy "Buyers create items for own orders"
on public.order_items for insert
with check (
  public.current_user_marketplace_ready()
  and
  exists (
    select 1 from public.orders o
    where o.id = order_items.order_id and o.buyer_id = auth.uid()
  )
);

insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values (
  'listing-images',
  'listing-images',
  true,
  5242880,
  array['image/jpeg', 'image/png', 'image/webp']
)
on conflict (id) do update
set
  public = excluded.public,
  file_size_limit = excluded.file_size_limit,
  allowed_mime_types = excluded.allowed_mime_types;

drop policy if exists "Listing images public read" on storage.objects;
create policy "Listing images public read"
on storage.objects for select
using (bucket_id = 'listing-images');

drop policy if exists "Users upload listing images" on storage.objects;
create policy "Users upload listing images"
on storage.objects for insert
with check (
  bucket_id = 'listing-images'
  and auth.role() = 'authenticated'
  and public.current_user_marketplace_ready()
  and (storage.foldername(name))[1] = auth.uid()::text
);

drop policy if exists "Users update own listing images" on storage.objects;
create policy "Users update own listing images"
on storage.objects for update
using (
  bucket_id = 'listing-images'
  and auth.role() = 'authenticated'
  and (storage.foldername(name))[1] = auth.uid()::text
)
with check (
  bucket_id = 'listing-images'
  and auth.role() = 'authenticated'
  and public.current_user_marketplace_ready()
  and (storage.foldername(name))[1] = auth.uid()::text
);

drop policy if exists "Users delete own listing images" on storage.objects;
create policy "Users delete own listing images"
on storage.objects for delete
using (
  bucket_id = 'listing-images'
  and auth.role() = 'authenticated'
  and (storage.foldername(name))[1] = auth.uid()::text
);
