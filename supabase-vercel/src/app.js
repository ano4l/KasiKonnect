const app = document.querySelector("#app");
const config = window.KASIKONNECT_CONFIG || {};
const hasSupabaseConfig = Boolean(config.supabaseUrl && config.supabaseAnonKey);
let supabase = null;

const universities = [
  { name: "Cape Peninsula University of Technology", short: "CPUT", domains: ["cput.ac.za"] },
  { name: "Central University of Technology", short: "CUT", domains: ["cut.ac.za"] },
  { name: "Durban University of Technology", short: "DUT", domains: ["dut.ac.za"] },
  { name: "Mangosuthu University of Technology", short: "MUT", domains: ["mut.ac.za"] },
  { name: "Nelson Mandela University", short: "NMU", domains: ["mandela.ac.za"] },
  { name: "North-West University", short: "NWU", domains: ["nwu.ac.za"] },
  { name: "Rhodes University", short: "RU", domains: ["ru.ac.za"] },
  { name: "Sefako Makgatho Health Sciences University", short: "SMU", domains: ["smu.ac.za"] },
  { name: "Sol Plaatje University", short: "SPU", domains: ["spu.ac.za"] },
  { name: "Stellenbosch University", short: "SU", domains: ["sun.ac.za", "maties.com"] },
  { name: "Tshwane University of Technology", short: "TUT", domains: ["tut.ac.za"] },
  { name: "University of Cape Town", short: "UCT", domains: ["uct.ac.za"] },
  { name: "University of Fort Hare", short: "UFH", domains: ["ufh.ac.za"] },
  { name: "University of Johannesburg", short: "UJ", domains: ["uj.ac.za"] },
  { name: "University of KwaZulu-Natal", short: "UKZN", domains: ["ukzn.ac.za"] },
  { name: "University of Limpopo", short: "UL", domains: ["ul.ac.za"] },
  { name: "University of Mpumalanga", short: "UMP", domains: ["ump.ac.za"] },
  { name: "University of Pretoria", short: "UP", domains: ["up.ac.za"] },
  { name: "University of South Africa", short: "UNISA", domains: ["unisa.ac.za"] },
  { name: "University of the Free State", short: "UFS", domains: ["ufs.ac.za"] },
  { name: "University of the Western Cape", short: "UWC", domains: ["uwc.ac.za"] },
  { name: "University of the Witwatersrand", short: "Wits", domains: ["wits.ac.za"] },
  { name: "University of Venda", short: "Univen", domains: ["univen.ac.za"] },
  { name: "University of Zululand", short: "Unizulu", domains: ["unizulu.ac.za"] },
  { name: "Vaal University of Technology", short: "VUT", domains: ["vut.ac.za"] },
  { name: "Walter Sisulu University", short: "WSU", domains: ["wsu.ac.za"] }
];

const defaultCategories = [
  "Textbooks",
  "Electronics",
  "Furniture",
  "Fashion",
  "Study Gear",
  "Food",
  "Services",
  "Transport",
  "Sports",
  "Other"
];

const demoListings = [
  {
    id: "demo-1",
    seller_id: "demo-vendor-1",
    seller: { full_name: "Ari Maseko", institution: "University of Johannesburg" },
    title: "Engineering Graphics Kit",
    description: "Complete first-year drawing kit with compass set, scale ruler, clutch pencil and A3 folder. Lightly used and ready for campus pickup.",
    category: "Study Gear",
    condition: "good",
    listing_type: "SALE",
    price: 420,
    location: "Auckland Park, Johannesburg",
    delivery_methods: ["Campus meetup", "PUDO locker", "Local courier"],
    image_urls: [],
    status: "active",
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 4).toISOString()
  },
  {
    id: "demo-2",
    seller_id: "demo-vendor-2",
    seller: { full_name: "Lebo Daniels", institution: "University of Pretoria" },
    title: "iPad 9th Gen with Pencil",
    description: "64GB Wi-Fi iPad, screen protector fitted, includes first-generation Apple Pencil and charging cable. Ideal for notes and slides.",
    category: "Electronics",
    condition: "used",
    listing_type: "SALE",
    price: 5200,
    location: "Hatfield, Pretoria",
    delivery_methods: ["Campus meetup", "Manual courier"],
    image_urls: [],
    status: "active",
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 19).toISOString()
  },
  {
    id: "demo-3",
    seller_id: "demo-vendor-3",
    seller: { full_name: "Nomvula Radebe", institution: "University of Cape Town" },
    title: "Statistics Tutoring Session",
    description: "One hour session covering probability, hypothesis tests, regression and exam revision. Online or campus library.",
    category: "Services",
    condition: "new",
    listing_type: "SERVICE",
    price: 180,
    location: "Rondebosch, Cape Town",
    delivery_methods: ["Online", "Campus meetup"],
    image_urls: [],
    status: "active",
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 33).toISOString()
  },
  {
    id: "demo-4",
    seller_id: "demo-vendor-4",
    seller: { full_name: "Thando Naidoo", institution: "Durban University of Technology" },
    title: "Mini Fridge for Residence",
    description: "Bar fridge in good condition, freezer compartment works. Selling because I am moving out of res.",
    category: "Furniture",
    condition: "good",
    listing_type: "SALE",
    price: 1450,
    location: "Berea, Durban",
    delivery_methods: ["Collection", "Local courier"],
    image_urls: [],
    status: "active",
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 48).toISOString()
  },
  {
    id: "demo-5",
    seller_id: "demo-vendor-5",
    seller: { full_name: "Mila Jacobs", institution: "Stellenbosch University" },
    title: "Financial Accounting Textbook Bundle",
    description: "Second-year accounting bundle with notes and tabs. Clean pages, no missing sections.",
    category: "Textbooks",
    condition: "used",
    listing_type: "SALE",
    price: 690,
    location: "Stellenbosch Central",
    delivery_methods: ["Campus meetup", "PUDO locker"],
    image_urls: [],
    status: "active",
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 72).toISOString()
  },
  {
    id: "demo-6",
    seller_id: "demo-vendor-2",
    seller: { full_name: "Lebo Daniels", institution: "University of Pretoria" },
    title: "Matric Dance Suit Swap",
    description: "Navy slim-fit suit. Looking to swap for a 1TB external drive or good headphones.",
    category: "Fashion",
    condition: "good",
    listing_type: "SWAP",
    price: null,
    location: "Hatfield, Pretoria",
    delivery_methods: ["Campus meetup"],
    image_urls: [],
    status: "active",
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 88).toISOString()
  }
];

const state = {
  route: getRoute(),
  session: null,
  user: null,
  profile: null,
  listings: [],
  myListings: [],
  categories: defaultCategories,
  cart: [],
  orders: [],
  messages: [],
  savedListingIds: new Set(),
  comments: {},
  upvoteCounts: {},
  userUpvotes: new Set(),
  filters: {
    search: "",
    category: "All",
    institution: "All",
    type: "All",
    condition: "All",
    minPrice: "",
    maxPrice: "",
    sort: "newest"
  },
  toast: null,
  busy: false,
  supabaseError: "",
  remoteDataFallback: false,
  remoteDataFallbackMessage: "",
  previewAuth: false,
  previewEmailVerified: true,
  authSettings: null,
  authSettingsLoaded: false,
  authSettingsError: "",
  enabledOAuthProviders: [],
  recoveryMode: false
};

app.addEventListener("click", handleClick);
app.addEventListener("submit", handleSubmit);
app.addEventListener("change", handleChange);
window.addEventListener("hashchange", async () => {
  state.route = getRoute();
  await hydrateRouteData();
  render();
});

init();

async function init() {
  loadLocalDemoState();
  applyPreviewAuthState();
  render();
  await initSupabaseClient();
  await loadAuthSettings();

  if (supabase) {
    const { data } = await supabase.auth.getSession();
    state.session = data.session;
    state.user = data.session?.user || null;
    applyNextRouteFromUrl();

    supabase.auth.onAuthStateChange(async (event, session) => {
      state.session = session;
      state.user = session?.user || null;
      if (event === "PASSWORD_RECOVERY") {
        state.recoveryMode = true;
        location.hash = "#reset";
      }
      applyNextRouteFromUrl();
      await loadRemoteState();
      render();
    });
  }

  await loadRemoteState();
  await hydrateRouteData();
  render();
}

function applyPreviewAuthState() {
  const params = new URLSearchParams(window.location.search);
  const previewAuth = params.get("previewAuth");
  if (!["complete", "incomplete", "unverified"].includes(previewAuth)) return;
  if (!["127.0.0.1", "localhost"].includes(window.location.hostname)) return;

  supabase = {
    auth: {
      getSession: async () => ({ data: { session: { user: state.user } } }),
      onAuthStateChange: () => {},
      resend: async () => ({ data: {}, error: null }),
      resetPasswordForEmail: async () => ({ data: {}, error: null }),
      signOut: async () => ({ error: null }),
      updateUser: async () => ({ data: {}, error: null })
    }
  };
  const profileComplete = previewAuth !== "incomplete";
  const email = profileComplete ? "oauth.user@uj.ac.za" : "oauth.user@gmail.com";
  const verifiedAt = previewAuth === "unverified" ? null : new Date().toISOString();
  state.session = { user: { id: "preview-oauth-user" } };
  state.previewAuth = true;
  state.previewEmailVerified = Boolean(verifiedAt);
  state.user = {
    id: "preview-oauth-user",
    email,
    email_confirmed_at: verifiedAt,
    user_metadata: { full_name: "OAuth Student" }
  };
  state.profile = {
    id: "preview-oauth-user",
    full_name: "OAuth Student",
    student_email: email,
    phone: profileComplete ? "0712345678" : "",
    institution: profileComplete ? "University of Johannesburg" : "",
    avatar_url: ""
  };
}

async function initSupabaseClient() {
  if (state.previewAuth) return;
  if (!hasSupabaseConfig) return;
  try {
    const { createClient } = await import("https://esm.sh/@supabase/supabase-js@2.107.0");
    supabase = createClient(config.supabaseUrl, config.supabaseAnonKey, {
      auth: {
        autoRefreshToken: true,
        detectSessionInUrl: true,
        persistSession: true
      }
    });
  } catch (error) {
    state.supabaseError = "Supabase client could not load. The app is running in demo mode for this preview.";
    console.warn(error);
  }
}

async function loadAuthSettings() {
  const configuredProviders = configuredOAuthProviders();
  state.enabledOAuthProviders = configuredProviders;

  if (state.previewAuth || !hasSupabaseConfig) {
    state.authSettingsLoaded = true;
    return;
  }

  try {
    const response = await fetch(`${config.supabaseUrl.replace(/\/$/, "")}/auth/v1/settings`, {
      headers: {
        apikey: config.supabaseAnonKey,
        Authorization: `Bearer ${config.supabaseAnonKey}`
      }
    });
    if (!response.ok) throw new Error(`Auth settings returned HTTP ${response.status}`);

    const settings = await response.json();
    state.authSettings = settings;
    state.enabledOAuthProviders = configuredProviders.filter((provider) => settings.external?.[provider] === true);
  } catch (error) {
    state.authSettingsError = "OAuth provider status could not be verified.";
    state.enabledOAuthProviders = [];
    console.warn(error);
  } finally {
    state.authSettingsLoaded = true;
  }
}

function getRoute() {
  const hash = window.location.hash.replace(/^#\/?/, "");
  if (!hash) return { name: "home", id: null };
  const [name, id] = hash.split("/");
  return { name: name || "home", id: id || null };
}

async function loadRemoteState() {
  if (!supabase || state.previewAuth || state.remoteDataFallback) {
    loadDemoMarketplaceState();
    return;
  }

  if (state.user) {
    await ensureProfile();
  } else {
    state.profile = null;
  }

  await loadListings();
  if (state.remoteDataFallback) {
    loadDemoMarketplaceState();
    return;
  }

  await Promise.all([loadMyListings(), loadCart(), loadOrders()]);
  if (state.remoteDataFallback) loadDemoMarketplaceState();
}

function loadDemoMarketplaceState() {
  state.listings = readLocal("kk_listings", demoListings);
  state.myListings = state.listings.filter((listing) => isOwnListing(listing));
  state.cart = readLocal("kk_cart", []);
  state.messages = readLocal("kk_messages", demoMessages());
  state.savedListingIds = new Set(readLocal("kk_saved_listing_ids", []));
  state.orders = readLocal("kk_orders", []);
  state.comments = readLocal("kk_comments", {
    "demo-1": [
      { id: "c1", user_name: "Mpho", body: "Can you meet near the library tomorrow?", created_at: new Date().toISOString() }
    ]
  });
  state.upvoteCounts = readLocal("kk_upvote_counts", {
    "demo-1": 18,
    "demo-2": 31,
    "demo-3": 14,
    "demo-4": 22,
    "demo-5": 11,
    "demo-6": 9
  });
}

async function hydrateRouteData() {
  if (state.route.name !== "listing" || !state.route.id) return;
  await loadComments(state.route.id);
}

async function ensureProfile() {
  const { data: profile } = await supabase
    .from("profiles")
    .select("*")
    .eq("id", state.user.id)
    .maybeSingle();

  if (profile) {
    state.profile = profile;
    return;
  }

  const metadata = state.user.user_metadata || {};
  const fallback = {
    id: state.user.id,
    full_name: metadata.full_name || state.user.email?.split("@")[0] || "Student",
    student_email: state.user.email,
    phone: metadata.phone || "",
    institution: metadata.institution || "",
    avatar_url: metadata.avatar_url || ""
  };

  const { data, error } = await supabase.from("profiles").upsert(fallback).select("*").single();
  if (!error) state.profile = data;
}

async function loadListings() {
  const { data, error } = await supabase
    .from("listings")
    .select("*")
    .eq("status", "active")
    .order("created_at", { ascending: false });

  if (error) {
    if (isBackendSetupError(error)) {
      enableRemoteDataFallback();
      loadDemoMarketplaceState();
      return;
    }
    showToast(error.message, "error");
    state.listings = [];
    return;
  }

  state.remoteDataFallback = false;
  state.remoteDataFallbackMessage = "";
  state.listings = await attachPublicProfiles(data || [], "seller_id", "seller");
  if (state.remoteDataFallback) {
    loadDemoMarketplaceState();
    return;
  }
  const ids = state.listings.map((listing) => listing.id);
  if (!ids.length) {
    state.upvoteCounts = {};
    state.userUpvotes = new Set();
    return;
  }

  const { data: upvotes } = await supabase
    .from("listing_upvotes")
    .select("listing_id,user_id")
    .in("listing_id", ids);

  state.upvoteCounts = {};
  state.userUpvotes = new Set();
  for (const vote of upvotes || []) {
    state.upvoteCounts[vote.listing_id] = (state.upvoteCounts[vote.listing_id] || 0) + 1;
    if (vote.user_id === state.user?.id) state.userUpvotes.add(vote.listing_id);
  }
}

async function loadMyListings() {
  if (!supabase || !state.user) {
    if (supabase) state.myListings = [];
    return;
  }

  const { data, error } = await supabase
    .from("listings")
    .select("*")
    .eq("seller_id", state.user.id)
    .order("created_at", { ascending: false });

  if (error) {
    if (isBackendSetupError(error)) {
      enableRemoteDataFallback();
      return;
    }
    showToast(error.message, "error");
    return;
  }

  state.myListings = await attachPublicProfiles(data || [], "seller_id", "seller");
}

async function loadComments(listingId) {
  if (!supabase || state.previewAuth) return;
  const { data, error } = await supabase
    .from("listing_comments")
    .select("id,body,created_at,user_id")
    .eq("listing_id", listingId)
    .order("created_at", { ascending: true });

  if (!error) {
    state.comments[listingId] = await attachPublicProfiles(data || [], "user_id", "author");
  }
}

async function attachPublicProfiles(rows, idKey, targetKey) {
  if (!rows.length) return rows;
  const ids = unique(rows.map((row) => row[idKey]).filter(Boolean));
  if (!ids.length) return rows;

  const { data, error } = await supabase
    .from("public_profiles")
    .select("id,full_name,institution,avatar_url")
    .in("id", ids);

  if (error) {
    if (isBackendSetupError(error)) {
      enableRemoteDataFallback();
      return rows;
    }
    showToast(error.message, "error");
    return rows;
  }

  const profiles = new Map((data || []).map((profile) => [profile.id, profile]));
  return rows.map((row) => ({
    ...row,
    [targetKey]: profiles.get(row[idKey]) || null
  }));
}

async function attachCartListingSellers(cartItems) {
  const listings = cartItems.map((item) => item.listing).filter(Boolean);
  if (!listings.length) return cartItems;

  const hydratedListings = await attachPublicProfiles(listings, "seller_id", "seller");
  const listingsById = new Map(hydratedListings.map((listing) => [listing.id, listing]));
  return cartItems.map((item) => ({
    ...item,
    listing: listingsById.get(item.listing?.id) || item.listing
  }));
}

async function loadCart() {
  if (!supabase || !state.user) {
    if (supabase) state.cart = [];
    return;
  }

  const { data, error } = await supabase
    .from("cart_items")
    .select("id,quantity,listing:listings(*)")
    .eq("buyer_id", state.user.id)
    .order("created_at", { ascending: true });

  if (error) {
    if (isBackendSetupError(error)) enableRemoteDataFallback();
    return;
  }

  const cart = (data || []).filter((item) => item.listing);
  state.cart = await attachCartListingSellers(cart);
}

async function loadOrders() {
  if (!supabase || !state.user) {
    if (supabase) state.orders = [];
    return;
  }

  const { data, error } = await supabase
    .from("orders")
    .select("*, order_items(*)")
    .eq("buyer_id", state.user.id)
    .order("created_at", { ascending: false });

  if (error) {
    if (isBackendSetupError(error)) {
      enableRemoteDataFallback();
      return;
    }
    showToast(error.message, "error");
    return;
  }

  state.orders = await attachOrderItemSellers(data || []);
}

async function attachOrderItemSellers(orders) {
  const orderItems = orders.flatMap((order) => order.order_items || []);
  if (!orderItems.length) return orders;

  const hydratedItems = await attachPublicProfiles(orderItems, "seller_id", "seller");
  const itemsById = new Map(hydratedItems.map((item) => [item.id, item]));
  return orders.map((order) => ({
    ...order,
    order_items: (order.order_items || []).map((item) => itemsById.get(item.id) || item)
  }));
}

function render() {
  const view = {
    home: renderMarketingHome,
    overview: renderOverview,
    marketplace: renderMarketplace,
    listing: renderListing,
    mylistings: renderMyListings,
    messages: renderMessages,
    sell: renderListingForm,
    edit: renderListingForm,
    cart: renderCart,
    checkout: renderCheckout,
    orders: renderOrders,
    order: renderOrderDetail,
    account: renderAccount,
    auth: renderAuth,
    reset: renderResetPassword
  }[state.route.name] || renderMarketingHome;

  const isLanding = state.route.name === "home";
  const shouldGate = isProtectedRoute(state.route.name) && !hasMarketplaceAccess();

  app.innerHTML = `
    ${isLanding ? "" : renderNav()}
    ${isLanding ? "" : renderSetupNotice()}
    <main class="page-frame ${isLanding ? "landing-frame" : ""}">
      ${shouldGate ? renderAuthGate() : view()}
    </main>
    ${isLanding ? "" : renderFooter()}
    ${state.toast ? `<div class="toast toast-${state.toast.type}">${escapeHtml(state.toast.message)}</div>` : ""}
  `;
}

function renderNav() {
  const userName = state.profile?.full_name || state.user?.email?.split("@")[0] || "Student";
  const authenticated = hasMarketplaceAccess();
  return `
    <header class="topbar ${authenticated ? "" : "topbar-public"}">
      <a class="brand" href="${authenticated ? "#overview" : "#home"}" aria-label="KasiKonnect home">
        <span class="brand-mark"></span>
        <span>KasiKonnect</span>
      </a>
      ${authenticated ? `
        <nav class="nav-pills" aria-label="Primary navigation">
          <a class="${isRoute("overview")}" href="#overview">Home</a>
          <a class="${isRoute("marketplace")}" href="#marketplace">Marketplace</a>
          <a class="${isRoute("marketplace") && state.filters.type === "SWAP" ? "active" : ""}" href="#marketplace" data-type-chip="SWAP">Bartering</a>
          <a class="${isRoute("sell")}" href="#sell">Post</a>
          <a class="${isRoute("messages")}" href="#messages">Messages</a>
          <a class="${isRoute("account")}" href="#account">Dashboard</a>
          <a class="${isRoute("orders")}" href="#orders">Orders</a>
          <a class="${isRoute("cart")}" href="#cart">Cart <span class="cart-count">${cartCount()}</span></a>
        </nav>
      ` : `<nav class="nav-pills public-nav" aria-label="Public navigation"><a class="${isRoute("auth")}" href="#auth">Register</a></nav>`}
      <div class="nav-user">
        ${authenticated
          ? `<a class="avatar-chip" href="#account">${initials(userName)}</a><button class="icon-text" data-action="logout">Sign out</button>`
          : `<a class="icon-text dark" href="#auth">Create account</a>`}
      </div>
    </header>
  `;
}

function renderSetupNotice() {
  if (state.remoteDataFallback) {
    return `
      <aside class="setup-notice">
        <strong>Supabase database setup pending</strong>
        <span>${escapeHtml(state.remoteDataFallbackMessage || "Public browsing is using demo listings until the database schema is deployed.")}</span>
      </aside>
    `;
  }
  if (supabase) return "";
  if (state.supabaseError) {
    return `
      <aside class="setup-notice">
        <strong>Preview mode</strong>
        <span>${escapeHtml(state.supabaseError)}</span>
      </aside>
    `;
  }
  return `
    <aside class="setup-notice">
      <strong>Demo mode</strong>
      <span>Add Supabase env vars in Vercel to enable real OAuth, database writes, storage uploads, and order persistence.</span>
    </aside>
  `;
}

function renderMarketingHome() {
  return `
    <section class="marketing-landing full-bleed-landing white-storefront" aria-labelledby="landing-title">
      <div class="landing-commerce-shell">
        <div class="landing-window-top">
          <a class="landing-logo" href="#home" aria-label="KasiKonnect home">
            <span class="brand-mark"></span>
            <strong>KasiKonnect</strong>
          </a>
          <label><span>Search</span><input type="search" tabindex="-1" placeholder="Search campus deals"></label>
          <div class="landing-top-actions">
            <span>Orders</span>
            <span>Saved</span>
            <span>Cart</span>
            <a class="landing-avatar" href="#auth" aria-label="Create account">KK</a>
          </div>
        </div>
        <div class="landing-category-row">
          ${["All Categories", "Deals", "Textbooks", "Electronics", "Fashion", "Services", "Transport", "Study Gear"].map((item, index) => `<span class="${index === 0 ? "active" : ""}">${item}</span>`).join("")}
        </div>
        <div class="landing-market-grid">
          <aside class="landing-filter-card">
            <div class="filter-head"><strong>Price Range</strong><button type="button" tabindex="-1">Reset</button></div>
            <p>The average price is R300</p>
            <div class="range-graph"><span></span><span></span><span></span><span></span><span></span></div>
            <div class="range-row"><span>R20</span><span>R1300</span></div>
            <div class="filter-head"><strong>Star Rating</strong><span>4 stars & up</span></div>
            <div class="star-row">★★★★★</div>
            <div class="filter-head"><strong>Brand</strong><button type="button" tabindex="-1">Reset</button></div>
            ${["Adidas", "Columbia", "Demix", "Nike", "Xiaomi", "Asics"].map((brand, index) => `<label class="brand-check"><span>${brand}</span><input type="checkbox" ${index < 5 ? "checked" : ""} tabindex="-1"></label>`).join("")}
            <strong>Delivery Options</strong>
            <div class="delivery-toggle"><span>Standard</span><span>Pick up</span></div>
          </aside>
          <div class="landing-product-grid">
            ${[
              ["Smart Watch W22-6 Fitness", "Top item", "R 545"],
              ["Tennis Rackets for Beginners", "", "R 310"],
              ["Premium Boxing Gloves", "", "R 196"],
              ["Club Kit Recurve Archer", "", "R 489"],
              ["Campus Training Hoodie", "4.7/5", "R 155"],
              ["Lightweight White Sneakers", "Top item", "R 210"]
            ].map(([title, badge, price], index) => `
              <article class="landing-product-card ${index === 4 ? "feature" : ""}">
                <button type="button" class="heart-dot" tabindex="-1" aria-label="Save ${title}"></button>
                <div class="product-visual visual-${index + 1}"><span></span></div>
                ${badge ? `<mark>${badge}</mark>` : ""}
                <strong>${title}</strong>
                <em>${price}</em>
              </article>
            `).join("")}
          </div>
        </div>
        <div class="landing-signup-band">
          <div>
            <span class="eyebrow">Student-only C2C marketplace</span>
            <h1 id="landing-title">Trade safely after sign in.</h1>
            <p>The full marketplace is gated behind Supabase authentication, email verification, and a complete student profile.</p>
          </div>
          <div class="identity-actions">
            <a class="button dark landing-cta" href="#auth">Create your account</a>
            <a class="button ghost landing-cta secondary" href="#auth">Sign in</a>
          </div>
        </div>
      </div>
    </section>
  `;
}

function renderAuthGate() {
  return `
    <section class="auth-gate">
      <div class="auth-gate-media" aria-hidden="true"></div>
      <div class="auth-gate-copy">
        <span class="eyebrow">Account required</span>
        <h1>Create account to enter marketplace</h1>
        <p>The marketplace, listing details, seller dashboard, messaging, cart, and checkout open after Supabase authentication.</p>
        <div class="stacked-actions">
          <a class="button dark" href="#auth">Register or sign in</a>
          <a class="button ghost" href="#home">Back to landing</a>
        </div>
      </div>
    </section>
  `;
}

function renderOverview() {
  const featured = filteredListings().slice(0, 4);
  const vendors = popularVendors();
  const analytics = sellerAnalytics();
  const categoryChips = ["All", ...state.categories.slice(0, 8)];
  return `
    <section class="hero-panel">
      <div class="hero-browser-bar" aria-hidden="true">
        <div class="window-dots"><span></span><span></span><span></span></div>
      </div>
      <div class="hero-copy">
        <span class="eyebrow">Enterprise C2C trade infrastructure</span>
        <h1>A market you will <em>always</em> return to</h1>
        <p>Buy, sell, swap, message, and checkout with trusted student sellers across South African universities.</p>
        <form class="hero-search" data-form="quick-search">
          <input name="search" type="search" placeholder="Search products, services, swaps, or areas" value="${escapeAttr(state.filters.search)}">
          <button type="submit">Search</button>
        </form>
      </div>
    </section>

    <nav class="category-strip" aria-label="Popular categories">
      ${categoryChips.map((category) => `<a class="${category === "All" ? "active" : ""}" href="#marketplace" data-category-chip="${escapeAttr(category)}">${escapeHtml(category)}</a>`).join("")}
    </nav>

    <section class="metric-grid">
      ${metricCard("Featured Listings", featured.length, "Fresh stock from active student sellers")}
      ${metricCard("Popular Vendors", vendors.length, "Profiles with active sales and trust signals")}
      ${metricCard("Messages", analytics.messages, "Buyer questions and seller replies")}
      ${metricCard("Conversion", `${analytics.conversionRate}%`, "Cart and order intent from active listings")}
    </section>

    <section class="overview-layout">
      <div class="panel wide-panel">
        <div class="panel-head">
          <div>
            <span class="eyebrow">Featured Listings</span>
            <h2>Worth checking first</h2>
          </div>
          <a href="#marketplace" class="small-link">View all</a>
        </div>
        <div class="listing-row">
          ${featured.map(renderListingCard).join("") || emptyState("No listings yet", "Create the first campus listing.")}
        </div>
      </div>

      <aside class="panel vendors-panel">
        <div class="panel-head">
          <div>
            <span class="eyebrow">Popular Vendors</span>
            <h2>Trusted sellers</h2>
          </div>
        </div>
        <div class="vendor-list">
          ${vendors.map(renderVendor).join("") || emptyState("No vendors", "Vendors appear as listings are posted.")}
        </div>
      </aside>

      <aside class="panel action-panel">
        <span class="eyebrow">Today</span>
        <h2>${state.user ? "Your market desk" : "Join the student market"}</h2>
        <p>${state.user ? "Manage listings, watch your cart, and keep conversations moving." : "Register with a student email or use a magic link to get started."}</p>
        <div class="stacked-actions">
          <a class="button dark" href="${state.user ? "#sell" : "#auth"}">${state.user ? "Post listing" : "Create account"}</a>
          <a class="button ghost" href="#account">Open dashboard</a>
          <a class="button ghost" href="#messages">Messages</a>
        </div>
      </aside>
    </section>
  `;
}

function renderMarketplace() {
  const listings = filteredListings();
  const activeFilters = renderActiveFilterChips();
  const typeChips = ["All", "SALE", "SWAP", "SERVICE"];
  return `
    <section class="market-shell">
      <div class="market-hero">
        <div>
          <span class="eyebrow">Marketplace</span>
          <h1>Find campus deals faster</h1>
          <p>Facebook Marketplace style browsing with ecommerce-grade search, filters, sorting, seller trust, and quick actions.</p>
        </div>
        <form class="market-searchbar" data-form="quick-search">
          <input name="search" type="search" value="${escapeAttr(state.filters.search)}" placeholder="Search textbooks, iPad, fridge, tutoring, UJ, Rondebosch">
          <button class="button dark" type="submit">Search</button>
        </form>
        ${activeFilters}
        <div class="type-chip-row" aria-label="Marketplace type filters">
          ${typeChips.map((type) => `<button type="button" class="${state.filters.type === type ? "active" : ""}" data-type-chip="${escapeAttr(type)}">${type === "SWAP" ? "Bartering" : titleCase(type)}</button>`).join("")}
        </div>
        <div class="market-hero-preview" aria-hidden="true">
          <div class="preview-tile tall"><span>Saved</span><strong>${state.savedListingIds.size}</strong></div>
          <div class="preview-tile"><span>Cart</span><strong>${cartCount()}</strong></div>
          <div class="preview-tile accent"><span>Trust</span><strong>98</strong></div>
        </div>
      </div>
      <aside class="filter-panel">
        <div>
          <span class="eyebrow">Refine results</span>
          <h2>Filters</h2>
        </div>
        <form data-form="filters" class="filter-form">
          <label>Search<input name="search" type="search" value="${escapeAttr(state.filters.search)}" placeholder="What are you looking for?"></label>
          <label>Category${selectHtml("category", ["All", ...state.categories], state.filters.category)}</label>
          <label>Institution${selectHtml("institution", ["All", ...universities.map((u) => u.name)], state.filters.institution)}</label>
          <label>Type${selectHtml("type", ["All", "SALE", "SWAP", "SERVICE"], state.filters.type)}</label>
          <label>Condition${selectHtml("condition", ["All", "new", "good", "used", "fair"], state.filters.condition)}</label>
          <div class="two-col">
            <label>Min price<input name="minPrice" type="number" min="0" value="${escapeAttr(state.filters.minPrice)}" placeholder="R min"></label>
            <label>Max price<input name="maxPrice" type="number" min="0" value="${escapeAttr(state.filters.maxPrice)}" placeholder="R max"></label>
          </div>
          <label>Sort${selectHtml("sort", ["newest", "price-low", "price-high", "popular"], state.filters.sort)}</label>
          <div class="filter-actions">
            <button class="button dark" type="submit">Apply filters</button>
            <button class="button ghost" type="button" data-action="clear-filters">Clear</button>
          </div>
        </form>
      </aside>
      <div class="market-results">
        <div class="results-head">
          <div>
            <h2>${listings.length} listing${listings.length === 1 ? "" : "s"}</h2>
            <p>${marketplaceResultSummary(listings)}</p>
          </div>
          <div class="results-actions">
            <label class="sort-inline">Sort${selectHtml("sort", ["newest", "price-low", "price-high", "popular"], state.filters.sort)}</label>
            <a class="button dark" href="#sell">Post listing</a>
          </div>
        </div>
        <div class="market-grid">
          ${listings.map(renderListingCard).join("") || emptyState("No matching listings", "Adjust the filters or post a new item.")}
        </div>
      </div>
    </section>
  `;
}

function renderListing() {
  const listing = getListingById(state.route.id);
  if (!listing) return emptyState("Listing not found", "It may have been sold, removed, or filtered out.");
  const comments = state.comments[listing.id] || [];
  const ownListing = isOwnListing(listing);
  const canBuy = listing.status === "active" && listing.listing_type !== "SWAP" && !ownListing;
  return `
    <section class="detail-shell">
      <div class="detail-gallery">
        ${renderListingImage(listing, "detail-image")}
        <div class="thumb-strip">
          ${(listing.image_urls || []).slice(0, 5).map((url) => `<img src="${escapeAttr(url)}" alt="">`).join("")}
        </div>
      </div>
      <article class="detail-panel">
        <div class="detail-tags">
          <span>${escapeHtml(listing.category || "Other")}</span>
          <span>${escapeHtml(listing.condition || "campus-ready")}</span>
          <span>${escapeHtml(listing.listing_type || "SALE")}</span>
          <span>${escapeHtml(listing.status || "active")}</span>
        </div>
        <h1>${escapeHtml(listing.title)}</h1>
        <div class="detail-price">${listing.listing_type === "SWAP" ? "Swap offer" : formatPrice(listing.price)}</div>
        <p class="detail-location">${escapeHtml(listing.location || "South Africa")} - ${escapeHtml(listing.seller?.institution || "Student vendor")}</p>
        <p class="detail-description">${escapeHtml(listing.description)}</p>
        <div class="seller-card">
          <span class="avatar-chip">${initials(listing.seller?.full_name || "Vendor")}</span>
          <div>
            <strong>${escapeHtml(listing.seller?.full_name || "Student vendor")}</strong>
            <p>${escapeHtml(listing.seller?.institution || "Verified seller")} - ${sellerTrustScore(listing)} trust score</p>
          </div>
          <span class="verified-badge">Verified</span>
        </div>
        <div class="trust-grid">
          ${trustBadge("Student verified", "University email and profile checks")}
          ${trustBadge("Safe handover", (listing.delivery_methods || ["Campus meetup"]).slice(0, 2).join(" / "))}
          ${trustBadge("Seller activity", `${sellerListingCount(listing.seller_id)} active listing${sellerListingCount(listing.seller_id) === 1 ? "" : "s"}`)}
        </div>
        <div class="delivery-tags">
          ${(listing.delivery_methods || ["Campus meetup"]).map((method) => `<span>${escapeHtml(method)}</span>`).join("")}
        </div>
        <div class="detail-actions">
          <button class="button dark" data-action="add-cart" data-id="${listing.id}" ${canBuy ? "" : "disabled"}>Add to cart</button>
          <button class="button ghost" data-action="start-message" data-id="${listing.id}">Message seller</button>
          <button class="button ghost ${state.savedListingIds.has(listing.id) ? "is-active" : ""}" data-action="save-listing" data-id="${listing.id}">${state.savedListingIds.has(listing.id) ? "Saved" : "Save"}</button>
          <button class="button ghost ${state.userUpvotes.has(listing.id) ? "is-active" : ""}" data-action="toggle-upvote" data-id="${listing.id}">Upvote ${state.upvoteCounts[listing.id] || 0}</button>
          ${ownListing ? renderOwnerListingActions(listing) : ""}
        </div>
      </article>
      <section class="panel comments-panel">
        <div class="panel-head">
          <div>
            <span class="eyebrow">Comments</span>
            <h2>Questions and updates</h2>
          </div>
        </div>
        <div class="comment-list">
          ${comments.map(renderComment).join("") || `<p class="muted">No comments yet.</p>`}
        </div>
        <form data-form="comment" data-id="${listing.id}" class="comment-form">
          <textarea name="body" rows="3" placeholder="Ask about collection, condition, availability" required></textarea>
          <button class="button dark" type="submit">Post comment</button>
        </form>
      </section>
      <section class="panel message-panel">
        <div class="panel-head">
          <div>
            <span class="eyebrow">Private message</span>
            <h2>Start a seller chat</h2>
          </div>
        </div>
        <form data-form="message" data-id="${listing.id}" class="comment-form">
          <textarea name="body" rows="3" placeholder="Hi, is this still available for campus meetup?" required></textarea>
          <button class="button dark" type="submit">Send message</button>
        </form>
      </section>
    </section>
  `;
}

function renderListingForm() {
  const isEdit = state.route.name === "edit";
  const listing = isEdit ? getListingById(state.route.id) : null;
  if (isEdit && !listing) return emptyState("Listing not found", "Open your own listing from the marketplace.");
  if (isEdit && !isOwnListing(listing)) return emptyState("Not allowed", "Only the seller can edit this listing.");
  if (needsEmailVerification()) return renderEmailVerificationPrompt("Confirm your email before posting a listing.");
  if (needsProfileCompletion()) return renderProfileCompletionPrompt("Complete your student profile before posting a listing.");

  return `
    <section class="form-layout">
      <div>
        <span class="eyebrow">${isEdit ? "Edit listing" : "Create listing"}</span>
        <h1>${isEdit ? "Tune your listing" : "Post something useful"}</h1>
        <p>Photos upload to Supabase Storage, listing data saves to Postgres, and buyers can add sale/service listings to cart.</p>
        <div class="form-tips">
          <span>1. Clear title</span>
          <span>2. Honest condition</span>
          <span>3. Pickup method</span>
          <span>4. Real photos</span>
        </div>
        <div class="seller-flow-card">
          <div><strong>Photo</strong><span>Show condition clearly</span></div>
          <div><strong>Meetup</strong><span>Pick safe campus handover</span></div>
          <div><strong>Trust</strong><span>Keep profile details current</span></div>
        </div>
      </div>
      <form data-form="listing" data-id="${listing?.id || ""}" class="form-card">
        <label>Title<input name="title" required maxlength="120" value="${escapeAttr(listing?.title || "")}" placeholder="MacBook charger, textbook bundle, tutoring session"></label>
        <label>Description<textarea name="description" required rows="4" placeholder="Condition, what is included, pickup notes">${escapeHtml(listing?.description || "")}</textarea></label>
        <div class="two-col">
          <label>Category${selectHtml("category", state.categories, listing?.category || state.categories[0])}</label>
          <label>Type${selectHtml("listing_type", ["SALE", "SWAP", "SERVICE"], listing?.listing_type || "SALE")}</label>
        </div>
        <div class="two-col">
          <label>Price<input name="price" type="number" min="0" step="0.01" value="${escapeAttr(listing?.price || "")}" placeholder="0.00"></label>
          <label>Condition${selectHtml("condition", ["new", "used", "good", "fair"], listing?.condition || "good")}</label>
        </div>
        <label>Location<input name="location" value="${escapeAttr(listing?.location || state.profile?.institution || "")}" placeholder="Campus or suburb"></label>
        <fieldset>
          <legend>Delivery methods</legend>
          ${["Campus meetup", "Collection", "PUDO locker", "Local courier", "Online"].map((method) => {
            const checked = (listing?.delivery_methods || ["Campus meetup"]).includes(method) ? "checked" : "";
            return `<label class="check-row"><input type="checkbox" name="delivery_methods" value="${method}" ${checked}>${method}</label>`;
          }).join("")}
        </fieldset>
        <label>Images<input name="images" type="file" accept="image/png,image/jpeg,image/webp" multiple></label>
        ${renderExistingImageControls(listing)}
        <div class="image-preview" data-image-preview></div>
        <button class="button dark" type="submit">${isEdit ? "Save changes" : "Create listing"}</button>
      </form>
    </section>
  `;
}

function renderMyListings() {
  const owned = [...state.myListings].sort((a, b) => new Date(b.created_at || 0) - new Date(a.created_at || 0));
  const activeCount = owned.filter((listing) => listing.status === "active").length;
  const soldCount = owned.filter((listing) => listing.status === "sold").length;
  const deletedCount = owned.filter((listing) => listing.status === "deleted").length;

  return `
    <section class="seller-layout">
      <div class="panel">
        <div class="panel-head">
          <div>
            <span class="eyebrow">Seller desk</span>
            <h1>My listings</h1>
          </div>
          <a class="button dark" href="#sell">New listing</a>
        </div>
        <div class="seller-stats">
          ${metricCard("Active", activeCount, "Visible in marketplace")}
          ${metricCard("Sold", soldCount, "Completed or unavailable")}
          ${metricCard("Deleted", deletedCount, "Hidden from buyers")}
        </div>
        <div class="seller-list">
          ${owned.map(renderSellerListingRow).join("") || emptyState("No listings yet", "Create a listing to start selling on campus.")}
        </div>
      </div>
      <aside class="panel checkout-summary">
        <span class="eyebrow">CRUD controls</span>
        <h2>Manage status</h2>
        <p>Edit listing details, mark unavailable items as sold, restore them to the marketplace, or hide them from buyers.</p>
      </aside>
    </section>
  `;
}

function renderMessages() {
  const messages = [...state.messages].sort((a, b) => new Date(b.created_at || 0) - new Date(a.created_at || 0));
  const selected = state.route.id
    ? messages.find((message) => message.id === state.route.id)
    : messages[0];

  return `
    <section class="messages-layout">
      <aside class="message-list-panel">
        <div class="panel-head">
          <div>
            <span class="eyebrow">Messaging</span>
            <h1>Buyer chats</h1>
          </div>
        </div>
        <div class="message-status-card">
          <strong>Context-first chats</strong>
          <p>Every thread stays tied to a listing, seller and campus handover path.</p>
        </div>
        <div class="message-list">
          ${messages.map((message) => renderMessageThread(message, selected?.id === message.id)).join("") || emptyState("No messages yet", "Message a seller from a listing detail page.")}
        </div>
      </aside>
      <article class="message-thread-panel">
        ${selected ? renderMessageConversation(selected) : emptyState("Choose a conversation", "Seller replies and buyer questions appear here.")}
      </article>
    </section>
  `;
}

function renderCart() {
  const total = cartTotal();
  return `
    <section class="cart-layout">
      <div class="panel">
        <div class="panel-head">
          <div>
            <span class="eyebrow">Cart</span>
            <h1>Your checkout list</h1>
          </div>
          <span class="cart-total">${formatPrice(total)}</span>
        </div>
        <div class="cart-list">
          ${state.cart.map(renderCartItem).join("") || emptyState("Cart is empty", "Add a sale or service listing from the marketplace.")}
        </div>
      </div>
      <aside class="panel checkout-summary">
        <span class="eyebrow">Next step</span>
        <h2>Choose payment and delivery</h2>
        <p>COD, manual EFT and SnapScan options are created at checkout. Sellers receive an order email through the Resend edge function.</p>
        <a class="button dark ${state.cart.length ? "" : "disabled"}" href="${state.cart.length ? "#checkout" : "#cart"}">Go to checkout</a>
      </aside>
    </section>
  `;
}

function renderCheckout() {
  if (!state.cart.length) return emptyState("Cart is empty", "Add listings before checkout.");
  if (needsEmailVerification()) return renderEmailVerificationPrompt("Confirm your email before checkout.");
  if (needsProfileCompletion()) return renderProfileCompletionPrompt("Complete your student profile before checkout.");
  const eft = config.eft || {};
  const eftReference = `${eft.referencePrefix || "KK"}-${state.user?.id?.slice(0, 6) || "ORDER"}`;
  return `
    <section class="checkout-layout">
      <form data-form="checkout" class="form-card checkout-form">
        <span class="eyebrow">Checkout</span>
        <h1>Confirm order</h1>
        <div class="two-col">
          <label>Delivery method
            ${selectHtml("delivery_method", ["Campus meetup", "Collection", "PUDO locker", "Local courier"], "Campus meetup")}
          </label>
          <label>Payment method
            ${selectHtml("payment_method", ["COD", "MANUAL_EFT", "SNAPSCAN"], "COD")}
          </label>
        </div>
        <label>Delivery notes<textarea name="delivery_notes" rows="3" placeholder="Preferred time, locker branch, campus gate, or courier address"></textarea></label>
        <label>Phone number<input name="buyer_phone" value="${escapeAttr(state.profile?.phone || "")}" placeholder="0712345678"></label>
        <div class="payment-info">
          <div>
            <strong>Manual EFT</strong>
            <p>${escapeHtml(eft.bankName || "Bank to be configured")} - ${escapeHtml(eft.accountHolder || "KasiKonnect")}</p>
            <p>Account: ${escapeHtml(eft.accountNumber || "Add EFT_ACCOUNT_NUMBER")}</p>
            <p>Reference: ${escapeHtml(eftReference)}</p>
          </div>
          <div>
            <strong>SnapScan</strong>
            <p>Merchant: ${escapeHtml(config.snapscanMerchantId || "Add SNAPSCAN_MERCHANT_ID")}</p>
            ${config.snapscanPaymentUrl ? `<a class="payment-link" href="${escapeAttr(config.snapscanPaymentUrl)}" target="_blank" rel="noreferrer">Open SnapScan payment</a>` : `<p>Add SNAPSCAN_PAYMENT_URL for a direct payment link.</p>`}
          </div>
          <div>
            <strong>Cash on delivery</strong>
            <p>Buyer and seller confirm handover details by phone or comments before collection.</p>
          </div>
        </div>
        <button class="button dark" type="submit">Place order</button>
      </form>
      <aside class="panel order-summary">
        <span class="eyebrow">Order summary</span>
        ${state.cart.map(renderCartItem).join("")}
        <div class="summary-line"><span>Total</span><strong>${formatPrice(cartTotal())}</strong></div>
      </aside>
    </section>
  `;
}

function renderOrders() {
  const orders = [...state.orders].sort((a, b) => new Date(b.created_at || 0) - new Date(a.created_at || 0));
  return `
    <section class="orders-layout">
      <div class="panel">
        <div class="panel-head">
          <div>
            <span class="eyebrow">Orders</span>
            <h1>Payment and delivery desk</h1>
          </div>
          <a class="button ghost" href="#marketplace">Keep shopping</a>
        </div>
        <div class="order-list">
          ${orders.map(renderOrderCard).join("") || emptyState("No orders yet", "Checkout an item to receive payment and delivery instructions.")}
        </div>
      </div>
      <aside class="panel checkout-summary">
        <span class="eyebrow">Checkout support</span>
        <h2>What happens after ordering?</h2>
        <p>Each order gets a reference, buyer confirmation, seller notification, and delivery method details for COD, EFT, or SnapScan.</p>
      </aside>
    </section>
  `;
}

function renderOrderDetail() {
  const order = state.orders.find((item) => item.id === state.route.id);
  if (!order) {
    return `
      <section class="orders-layout">
        <div class="panel">
          ${emptyState("Order not found", "Orders appear here after checkout.")}
          <a class="button dark" href="#orders">Back to orders</a>
        </div>
      </section>
    `;
  }

  const items = order.order_items || [];
  return `
    <section class="order-detail-layout">
      <article class="panel order-detail-panel">
        <div class="panel-head">
          <div>
            <span class="eyebrow">Order confirmation</span>
            <h1>${escapeHtml(order.payment_reference || shortId(order.id))}</h1>
          </div>
          <span class="status-pill">${escapeHtml(order.status || "placed")}</span>
        </div>
        <div class="order-meta-grid">
          <div><span>Total</span><strong>${formatPrice(order.total_amount)}</strong></div>
          <div><span>Payment</span><strong>${formatPaymentMethod(order.payment_method)}</strong></div>
          <div><span>Delivery</span><strong>${escapeHtml(order.delivery_method || "Campus meetup")}</strong></div>
          <div><span>Status</span><strong>${escapeHtml(order.payment_status || "pending")}</strong></div>
        </div>
        <div class="order-lines">
          ${items.map(renderOrderLine).join("")}
        </div>
        ${order.delivery_notes ? `<div class="note-box"><strong>Delivery notes</strong><p>${escapeHtml(order.delivery_notes)}</p></div>` : ""}
      </article>
      <aside class="panel order-instructions">
        <span class="eyebrow">Next steps</span>
        <h2>Payment instructions</h2>
        ${renderPaymentInstructions(order)}
        <a class="button ghost" href="#orders">All orders</a>
      </aside>
    </section>
  `;
}

function renderAccount() {
  if (!state.user && hasSupabaseConfig) return renderAuth();
  const profileReady = !supabase || !state.user || isProfileComplete();
  const emailReady = !supabase || !state.user || isEmailVerified();
  const analytics = sellerAnalytics();
  const activeListings = state.myListings.filter((listing) => listing.status === "active");
  const soldListings = state.myListings.filter((listing) => listing.status === "sold");
  const savedListings = state.listings.filter((listing) => state.savedListingIds.has(listing.id));
  const reviewScore = analytics.messages ? "4.8" : "New";
  return `
    <section class="dashboard-shell">
      <div class="dashboard-hero">
        <div>
          <span class="eyebrow">Profile / Admin dashboard UX</span>
          <h1>Seller dashboard</h1>
          <p>Track active listings, sold items, saved items, reviews, messages, and Analytics sellers love.</p>
        </div>
        <div class="dashboard-preview-stack" aria-hidden="true">
          <span></span><span></span><span></span>
        </div>
        <div class="dashboard-status">
          ${emailReady ? `<div class="profile-status ready">Email verified</div>` : `<div class="profile-status needs-work">Email verification pending</div>`}
          ${profileReady ? `<div class="profile-status ready">Profile ready</div>` : `<div class="profile-status needs-work">Complete profile to unlock selling</div>`}
        </div>
      </div>

      <section class="metric-grid dashboard-metrics">
        ${metricCard("Views", analytics.views, "Estimated product card views")}
        ${metricCard("Clicks", analytics.clicks, "Detail opens, saves, and upvotes")}
        ${metricCard("Messages", analytics.messages, "Buyer conversations")}
        ${metricCard("Conversion rate", `${analytics.conversionRate}%`, "Orders and carts from active listings")}
      </section>

      <section class="dashboard-grid">
        <div class="dashboard-section">
          <div class="panel-head">
            <div><span class="eyebrow">Active listings</span><h2>${activeListings.length} live</h2></div>
            <a class="small-link" href="#sell">Post listing</a>
          </div>
          <div class="seller-list compact-list">
            ${activeListings.slice(0, 3).map(renderSellerListingRow).join("") || emptyState("No active listings", "Post a product, swap, or service.")}
          </div>
        </div>

        <div class="dashboard-section">
          <div class="panel-head">
            <div><span class="eyebrow">Sold items</span><h2>${soldListings.length} completed</h2></div>
            <a class="small-link" href="#mylistings">Manage</a>
          </div>
          <div class="seller-list compact-list">
            ${soldListings.slice(0, 3).map(renderSellerListingRow).join("") || emptyState("No sold items", "Mark listings sold when they leave the market.")}
          </div>
        </div>

        <div class="dashboard-section">
          <div class="panel-head">
            <div><span class="eyebrow">Saved items</span><h2>${savedListings.length} saved</h2></div>
            <a class="small-link" href="#marketplace">Browse</a>
          </div>
          <div class="saved-grid">
            ${savedListings.slice(0, 4).map(renderListingCard).join("") || emptyState("No saved items", "Save listings you want to revisit.")}
          </div>
        </div>

        <div class="dashboard-section reviews-section">
          <span class="eyebrow">Reviews</span>
          <h2>${reviewScore}</h2>
          <p class="muted">Review quality is built from buyer messaging, order follow-through, and verified student profile trust signals.</p>
          <div class="review-row"><strong>Fast replies</strong><span>${analytics.messages ? "Excellent" : "Start messaging"}</span></div>
          <div class="review-row"><strong>Campus handovers</strong><span>Verified methods</span></div>
          <div class="review-row"><strong>Profile trust</strong><span>${profileReady ? "Complete" : "Needs work"}</span></div>
        </div>

        <form data-form="account" class="form-card dashboard-profile-form">
          <span class="eyebrow">Student identity</span>
          <h2>Profile details</h2>
          <label>Full name<input name="full_name" required value="${escapeAttr(state.profile?.full_name || "")}"></label>
          <label>Student email<input name="student_email" type="email" required value="${escapeAttr(state.profile?.student_email || state.user?.email || "")}"></label>
          <label>Phone<input name="phone" value="${escapeAttr(state.profile?.phone || "")}"></label>
          <label>Institution${selectHtml("institution", universities.map((u) => u.name), state.profile?.institution || universities[0].name)}</label>
          <button class="button dark" type="submit">Save profile</button>
        </form>
      </section>
    </section>
  `;
}

function renderEmailVerificationPrompt(message) {
  return `
    <section class="form-layout">
      <div>
        <span class="eyebrow">Email required</span>
        <h1>Verify your email</h1>
        <p>${escapeHtml(message)} Supabase email confirmation keeps student marketplace accounts trustworthy.</p>
      </div>
      <div class="form-card profile-completion-card">
        <div class="profile-status needs-work">Email verification pending</div>
        <p>Open the confirmation email sent to ${escapeHtml(state.user?.email || "your inbox")} and follow the link back to KasiKonnect.</p>
        <button class="button dark" data-action="resend-verification">Resend verification</button>
        <a class="button ghost" href="#auth">Back to sign in</a>
      </div>
    </section>
  `;
}

function renderProfileCompletionPrompt(message) {
  return `
    <section class="form-layout">
      <div>
        <span class="eyebrow">Profile required</span>
        <h1>Finish your student profile</h1>
        <p>${escapeHtml(message)} OAuth and magic-link accounts need the same student details as password signups.</p>
      </div>
      <div class="form-card profile-completion-card">
        <div class="profile-status needs-work">Missing student profile details</div>
        <p>We need your full name, student email, phone number, and South African university before this action can continue.</p>
        <a class="button dark" href="#account">Complete profile</a>
      </div>
    </section>
  `;
}

function renderAuth() {
  return `
    <section class="auth-layout identity-auth simple-auth">
      <div class="auth-copy">
        <div class="auth-art-panel" aria-hidden="true">
          <div class="auth-gradient-sheet">
            <span>KasiKonnect</span>
            <strong>Verified campus market access</strong>
          </div>
          <div class="auth-partner-row"><span>UJ</span><span>UCT</span><span>UP</span><span>Wits</span></div>
        </div>
      </div>
      <div class="auth-panels">
        <form data-form="magic-link" class="form-card primary-auth-card auth-main-card">
          <span class="eyebrow">Get Started Now</span>
          <h1>Create account</h1>
          <p>Use Google or a magic email link, then complete your student profile once you are inside.</p>
          <div class="auth-fast-actions">
            ${renderOAuthControls()}
            <button class="button ghost magic-button" type="submit">Continue with magic email</button>
          </div>
          <label>Full name<input name="full_name" required autocomplete="name" placeholder="Your full name"></label>
          <label>Student email<input name="email" type="email" required autocomplete="email" placeholder="you@university.ac.za"></label>
          <div class="two-col">
            <label>Phone<input name="phone" required autocomplete="tel" placeholder="0712345678"></label>
            <label>Institution${selectHtml("institution", universities.map((u) => u.name), universities[0].name)}</label>
          </div>
        </form>
        <div class="auth-secondary-grid">
          <form data-form="login" class="form-card compact-card">
            <h2>Member login</h2>
            <label>Email<input name="email" type="email" required></label>
            <label>Password<input name="password" type="password" required></label>
            <button class="button dark" type="submit">Login</button>
          </form>
          <form data-form="register" class="form-card compact-card password-signup-card">
            <h2>Password signup</h2>
            <label>Full name<input name="full_name" required autocomplete="name"></label>
            <label>Student email<input name="email" type="email" required autocomplete="email" placeholder="you@university.ac.za"></label>
            <label>Phone number<input name="phone" required autocomplete="tel" placeholder="0712345678"></label>
            <label>Institution${selectHtml("institution", universities.map((u) => u.name), universities[0].name)}</label>
            <label>Password<input name="password" type="password" required minlength="8" autocomplete="new-password"></label>
            <button class="button ghost" type="submit">Sign up with password</button>
          </form>
          <form data-form="recovery" class="form-card compact-card">
            <h2>Password recovery</h2>
            <label>Email<input name="email" type="email" required></label>
            <button class="button ghost" type="submit">Send reset link</button>
          </form>
        </div>
      </div>
    </section>
  `;
}

function renderOAuthControls() {
  const providers = authProvidersForDisplay();
  if (providers.length) {
    return `
      <div class="oauth-row">
        ${providers.map((provider) => `<button class="button ghost oauth-button" data-action="oauth" data-provider="${escapeAttr(provider)}">Continue with ${titleCase(provider)}</button>`).join("")}
      </div>
    `;
  }

  if (hasSupabaseConfig && state.authSettingsLoaded) {
    const detail = state.authSettingsError || "OAuth providers are not enabled in Supabase Auth yet.";
    return `<p class="oauth-disabled-note">${escapeHtml(detail)}</p>`;
  }

  return `<p class="oauth-disabled-note">Checking OAuth provider availability.</p>`;
}

function authProvidersForDisplay() {
  if (!hasSupabaseConfig || state.previewAuth) return configuredOAuthProviders();
  if (!state.authSettingsLoaded) return [];
  return state.enabledOAuthProviders;
}

function renderResetPassword() {
  if (!supabase && !state.previewAuth) return renderAuth();
  return `
    <section class="form-layout">
      <div>
        <span class="eyebrow">Password reset</span>
        <h1>Choose a new password</h1>
        <p>Use the reset link from your email, then set a new password for your KasiKonnect account.</p>
      </div>
      <form data-form="reset-password" class="form-card">
        <label>New password<input name="password" type="password" required minlength="8" autocomplete="new-password"></label>
        <label>Confirm password<input name="confirm_password" type="password" required minlength="8" autocomplete="new-password"></label>
        <button class="button dark" type="submit">Update password</button>
      </form>
    </section>
  `;
}

async function handleClick(event) {
  const categoryChip = event.target.closest("[data-category-chip]");
  if (categoryChip) {
    event.preventDefault();
    state.filters.category = categoryChip.dataset.categoryChip || "All";
    location.hash = "#marketplace";
    render();
    return;
  }

  const typeChip = event.target.closest("[data-type-chip]");
  if (typeChip) {
    event.preventDefault();
    state.filters.type = typeChip.dataset.typeChip || "All";
    location.hash = "#marketplace";
    render();
    return;
  }

  const target = event.target.closest("[data-action]");
  if (!target) return;
  const action = target.dataset.action;
  const id = target.dataset.id;

  if (action === "logout") {
    if (supabase) await supabase.auth.signOut();
    state.user = null;
    state.profile = null;
    showToast("Signed out", "success");
    location.hash = "#home";
    render();
  }

  if (action === "oauth") {
    if (!requireSupabase()) return;
    const provider = target.dataset.provider;
    if (!authProvidersForDisplay().includes(provider)) {
      showToast("OAuth providers are not enabled in Supabase Auth yet.", "error");
      return;
    }
    await supabase.auth.signInWithOAuth({
      provider,
      options: { redirectTo: redirectUrl("overview") }
    });
  }

  if (action === "resend-verification") {
    await resendVerificationEmail();
  }

  if (action === "clear-filters") {
    resetFilters();
    render();
  }

  if (action === "save-listing") {
    toggleSavedListing(id);
  }

  if (action === "start-message") {
    startMessage(id);
  }

  if (action === "add-cart") {
    await addToCart(id);
  }

  if (action === "remove-cart") {
    await removeFromCart(id);
  }

  if (action === "toggle-upvote") {
    await toggleUpvote(id);
  }

  if (action === "delete-listing") {
    await deleteListing(id);
  }

  if (action === "listing-status") {
    await updateListingStatus(id, target.dataset.status);
  }
}

async function handleSubmit(event) {
  const form = event.target.closest("[data-form]");
  if (!form) return;
  event.preventDefault();
  const formName = form.dataset.form;
  const data = Object.fromEntries(new FormData(form).entries());

  if (formName === "quick-search") {
    state.filters.search = data.search || "";
    location.hash = "#marketplace";
    render();
  }

  if (formName === "filters") {
    state.filters = { ...state.filters, ...data };
    render();
  }

  if (formName === "register") await register(data);
  if (formName === "login") await login(data);
  if (formName === "recovery") await sendPasswordRecovery(data);
  if (formName === "reset-password") await updatePassword(data);
  if (formName === "magic-link") await sendMagicLink(data);
  if (formName === "listing") await saveListing(form);
  if (formName === "comment") await saveComment(form.dataset.id, data.body);
  if (formName === "message") await saveMessage(form.dataset.id, data.body);
  if (formName === "checkout") await placeOrder(data);
  if (formName === "account") await saveAccount(data);
}

function handleChange(event) {
  const input = event.target;
  if (input.name === "sort" && input.closest(".sort-inline")) {
    state.filters.sort = input.value;
    render();
    return;
  }
  if (input.name !== "images") return;
  const preview = input.closest("form")?.querySelector("[data-image-preview]");
  if (!preview) return;
  const files = [...input.files].slice(0, 5);
  preview.innerHTML = files.map((file) => `
    <span class="pending-image">
      <strong>${escapeHtml(file.name)}</strong>
      <small>${Math.ceil(file.size / 1024)} KB</small>
    </span>
  `).join("");
}

async function register(data) {
  if (!requireSupabase()) return;
  const domainError = validateStudentEmail(data.email, data.institution);
  if (domainError) {
    showToast(domainError, "error");
    return;
  }

  const { error } = await supabase.auth.signUp({
    email: data.email,
    password: data.password,
    options: {
      emailRedirectTo: redirectUrl("overview"),
      data: {
        full_name: data.full_name,
        phone: data.phone,
        institution: data.institution
      }
    }
  });

  if (error) {
    showToast(error.message, "error");
  } else {
    showToast("Check your email to verify your account.", "success");
  }
}

async function login(data) {
  if (!requireSupabase()) return;
  const { error } = await supabase.auth.signInWithPassword({
    email: data.email,
    password: data.password
  });

  if (error) {
    showToast(error.message, "error");
  } else {
    showToast("Welcome back", "success");
    location.hash = "#overview";
  }
}

async function sendPasswordRecovery(data) {
  if (!requireSupabase()) return;
  const { error } = await supabase.auth.resetPasswordForEmail(data.email, {
    redirectTo: redirectUrl("reset")
  });

  if (error) {
    showToast(error.message, "error");
  } else {
    showToast("Password reset link sent. Check your inbox.", "success");
  }
}

async function updatePassword(data) {
  if (!requireSupabase()) return;
  if (String(data.password || "").length < 8) {
    showToast("Password must be at least 8 characters.", "error");
    return;
  }
  if (data.password !== data.confirm_password) {
    showToast("Passwords do not match.", "error");
    return;
  }

  const { error } = await supabase.auth.updateUser({ password: data.password });
  if (error) {
    showToast(error.message, "error");
  } else {
    state.recoveryMode = false;
    showToast("Password updated. You can continue using KasiKonnect.", "success");
    location.hash = state.user ? "#account" : "#auth";
  }
}

async function resendVerificationEmail() {
  if (!requireSupabase()) return;
  if (!state.user?.email) {
    showToast("Sign in first so we know which email to verify.", "error");
    location.hash = "#auth";
    return;
  }

  const { error } = await supabase.auth.resend({
    type: "signup",
    email: state.user.email,
    options: { emailRedirectTo: redirectUrl("overview") }
  });

  if (error) {
    showToast(error.message, "error");
  } else {
    showToast("Verification email sent. Check your inbox.", "success");
  }
}

async function sendMagicLink(data) {
  if (!requireSupabase()) return;
  const domainError = validateStudentEmail(data.email, data.institution);
  if (domainError) {
    showToast(domainError, "error");
    return;
  }

  const { error } = await supabase.auth.signInWithOtp({
    email: data.email,
    options: {
      emailRedirectTo: redirectUrl("overview"),
      shouldCreateUser: true,
      data: {
        full_name: data.full_name,
        phone: data.phone,
        institution: data.institution
      }
    }
  });

  if (error) {
    showToast(error.message, "error");
  } else {
    showToast("Magic link sent. Check your inbox.", "success");
  }
}

async function saveListing(form) {
  if (needsEmailVerification()) {
    location.hash = "#account";
    showToast("Confirm your email before posting.", "error");
    return;
  }
  if (needsProfileCompletion()) {
    location.hash = "#account";
    showToast("Complete your student profile before posting.", "error");
    return;
  }

  const formData = new FormData(form);
  const id = form.dataset.id;
  const deliveryMethods = formData.getAll("delivery_methods");
  const files = [...(form.querySelector("input[name='images']")?.files || [])].slice(0, 5);
  const current = getListingById(id);
  const currentImages = current?.image_urls || [];
  const keepIndexes = new Set(formData.getAll("keep_image_indexes").map((value) => Number(value)));
  const keptImages = id
    ? currentImages.filter((_url, index) => keepIndexes.has(index))
    : [];
  const removedImages = currentImages.filter((url, index) => !keepIndexes.has(index));
  const listing = {
    title: String(formData.get("title") || "").trim(),
    description: String(formData.get("description") || "").trim(),
    category: formData.get("category"),
    listing_type: formData.get("listing_type"),
    price: formData.get("listing_type") === "SWAP" ? null : Number(formData.get("price") || 0),
    condition: formData.get("condition"),
    location: String(formData.get("location") || "").trim(),
    delivery_methods: deliveryMethods.length ? deliveryMethods : ["Campus meetup"],
    status: current?.status && current.status !== "deleted" ? current.status : "active"
  };

  if (!listing.title || !listing.description) {
    showToast("Title and description are required.", "error");
    return;
  }

  if (!supabase || state.previewAuth) {
    const uploadedUrls = files.length ? await filesToDataUrls(files, Math.max(0, 5 - keptImages.length)) : [];
    const image_urls = [...keptImages, ...uploadedUrls].slice(0, 5);
    if (id) {
      state.listings = state.listings.map((item) => item.id === id ? { ...item, ...listing, image_urls } : item);
      state.myListings = state.myListings.map((item) => item.id === id ? { ...item, ...listing, image_urls } : item);
    } else {
      const sellerId = state.user?.id || "demo-user";
      const created = {
        ...listing,
        id: crypto.randomUUID(),
        seller_id: sellerId,
        seller: state.profile || { full_name: "Demo Student", institution: "University of Johannesburg" },
        image_urls,
        created_at: new Date().toISOString()
      };
      state.listings.unshift(created);
      state.myListings.unshift(created);
    }
    writeLocal("kk_listings", state.listings);
    showToast(id ? "Listing updated" : "Listing created", "success");
    location.hash = "#marketplace";
    render();
    return;
  }

  if (!state.user) {
    location.hash = "#auth";
    showToast("Sign in to create listings.", "error");
    return;
  }

  const uploadedUrls = files.length ? await uploadListingImages(files) : [];
  const payload = {
    ...listing,
    seller_id: state.user.id,
    image_urls: [...keptImages, ...uploadedUrls].slice(0, 5)
  };

  const request = id
    ? supabase.from("listings").update(payload).eq("id", id).eq("seller_id", state.user.id).select().single()
    : supabase.from("listings").insert(payload).select().single();

  const { data, error } = await request;
  if (error) {
    showToast(error.message, "error");
    return;
  }

  if (removedImages.length) await removeListingImages(removedImages);
  showToast(id ? "Listing updated" : "Listing created", "success");
  await Promise.all([loadListings(), loadMyListings()]);
  location.hash = `#listing/${data.id}`;
}

async function uploadListingImages(files) {
  const urls = [];
  for (const file of files) {
    const ext = file.name.split(".").pop()?.toLowerCase() || "jpg";
    const path = `${state.user.id}/${crypto.randomUUID()}.${ext}`;
    const { error } = await supabase.storage.from("listing-images").upload(path, file, {
      cacheControl: "3600",
      upsert: false
    });
    if (error) {
      showToast(error.message, "error");
      continue;
    }
    const { data } = supabase.storage.from("listing-images").getPublicUrl(path);
    urls.push(data.publicUrl);
  }
  return urls;
}

async function removeListingImages(imageUrls) {
  if (!supabase || state.previewAuth) return;
  const paths = imageUrls
    .map((url) => storagePathFromPublicUrl(url))
    .filter(Boolean);

  if (!paths.length) return;
  await supabase.storage.from("listing-images").remove(paths).catch(() => null);
}

function storagePathFromPublicUrl(url) {
  try {
    const pathname = new URL(url).pathname;
    const marker = "/listing-images/";
    const index = pathname.indexOf(marker);
    if (index === -1) return "";
    return decodeURIComponent(pathname.slice(index + marker.length));
  } catch {
    return "";
  }
}

function filesToDataUrls(files, limit = 5) {
  return Promise.all(
    files.slice(0, limit).map((file) => new Promise((resolve) => {
      const reader = new FileReader();
      reader.onload = () => resolve(String(reader.result || ""));
      reader.onerror = () => resolve("");
      reader.readAsDataURL(file);
    }))
  ).then((urls) => urls.filter(Boolean));
}

async function deleteListing(id) {
  if (!confirm("Delete this listing?")) return;
  await updateListingStatus(id, "deleted", { silentConfirm: true });
}

async function updateListingStatus(id, status, options = {}) {
  if (!["active", "sold", "deleted"].includes(status)) return;
  if (status === "deleted" && !options.silentConfirm && !confirm("Hide this listing from buyers?")) return;

  if (!supabase || state.previewAuth) {
    state.listings = state.listings.map((listing) => listing.id === id ? { ...listing, status } : listing);
    state.myListings = state.myListings.map((listing) => listing.id === id ? { ...listing, status } : listing);
    writeLocal("kk_listings", state.listings);
    showToast(listingStatusMessage(status), "success");
    location.hash = "#mylistings";
    render();
    return;
  }

  const { error } = await supabase
    .from("listings")
    .update({ status })
    .eq("id", id)
    .eq("seller_id", state.user?.id);
  if (error) showToast(error.message, "error");
  else {
    await Promise.all([loadListings(), loadMyListings()]);
    showToast(listingStatusMessage(status), "success");
    location.hash = "#mylistings";
    render();
  }
}

async function saveComment(listingId, body) {
  if (!body.trim()) return;
  if (needsEmailVerification()) {
    location.hash = "#account";
    showToast("Confirm your email before commenting.", "error");
    return;
  }
  if (needsProfileCompletion()) {
    location.hash = "#account";
    showToast("Complete your student profile before commenting.", "error");
    return;
  }
  if (!supabase || state.previewAuth) {
    const comment = {
      id: crypto.randomUUID(),
      user_name: "Demo Student",
      body,
      created_at: new Date().toISOString()
    };
    state.comments[listingId] = [...(state.comments[listingId] || []), comment];
    writeLocal("kk_comments", state.comments);
    render();
    return;
  }
  if (!state.user) {
    location.hash = "#auth";
    showToast("Sign in to comment.", "error");
    return;
  }
  const { error } = await supabase.from("listing_comments").insert({
    listing_id: listingId,
    user_id: state.user.id,
    body
  });
  if (error) showToast(error.message, "error");
  else {
    await loadComments(listingId);
    render();
  }
}

async function saveMessage(listingId, body) {
  const listing = getListingById(listingId);
  if (!listing || !body.trim()) return;
  if (needsEmailVerification()) {
    location.hash = "#account";
    showToast("Confirm your email before messaging sellers.", "error");
    return;
  }
  if (needsProfileCompletion()) {
    location.hash = "#account";
    showToast("Complete your student profile before messaging sellers.", "error");
    return;
  }

  const message = {
    id: crypto.randomUUID(),
    listing_id: listing.id,
    listing_title: listing.title,
    seller_name: listing.seller?.full_name || "Student vendor",
    seller_institution: listing.seller?.institution || listing.location || "Campus seller",
    last_message: String(body).trim(),
    unread: false,
    created_at: new Date().toISOString()
  };
  state.messages = [message, ...state.messages.filter((item) => item.listing_id !== listing.id)];
  writeLocal("kk_messages", state.messages);
  showToast("Message saved in your conversation desk.", "success");
  location.hash = "#messages";
  render();
}

function startMessage(listingId) {
  const listing = getListingById(listingId);
  if (!listing) return;
  if (!hasMarketplaceAccess()) {
    location.hash = "#auth";
    showToast("Create an account before messaging sellers.", "error");
    return;
  }
  location.hash = `#listing/${listing.id}`;
  window.setTimeout(() => {
    document.querySelector(".message-panel textarea")?.focus();
  }, 0);
}

function toggleSavedListing(listingId) {
  if (!listingId) return;
  if (!hasMarketplaceAccess()) {
    location.hash = "#auth";
    showToast("Create an account before saving listings.", "error");
    return;
  }
  if (state.savedListingIds.has(listingId)) {
    state.savedListingIds.delete(listingId);
    showToast("Removed from saved items.", "success");
  } else {
    state.savedListingIds.add(listingId);
    showToast("Saved to your dashboard.", "success");
  }
  writeLocal("kk_saved_listing_ids", [...state.savedListingIds]);
  render();
}

async function toggleUpvote(listingId) {
  if (needsEmailVerification()) {
    location.hash = "#account";
    showToast("Confirm your email before upvoting.", "error");
    return;
  }
  if (needsProfileCompletion()) {
    location.hash = "#account";
    showToast("Complete your student profile before upvoting.", "error");
    return;
  }

  if (!supabase || state.previewAuth) {
    const active = state.userUpvotes.has(listingId);
    if (active) {
      state.userUpvotes.delete(listingId);
      state.upvoteCounts[listingId] = Math.max(0, (state.upvoteCounts[listingId] || 0) - 1);
    } else {
      state.userUpvotes.add(listingId);
      state.upvoteCounts[listingId] = (state.upvoteCounts[listingId] || 0) + 1;
    }
    writeLocal("kk_upvote_counts", state.upvoteCounts);
    render();
    return;
  }
  if (!state.user) {
    location.hash = "#auth";
    showToast("Sign in to upvote.", "error");
    return;
  }
  if (state.userUpvotes.has(listingId)) {
    await supabase.from("listing_upvotes").delete().eq("listing_id", listingId).eq("user_id", state.user.id);
  } else {
    await supabase.from("listing_upvotes").insert({ listing_id: listingId, user_id: state.user.id });
  }
  await loadListings();
  render();
}

async function addToCart(listingId) {
  const listing = state.listings.find((item) => item.id === listingId);
  if (!listing || listing.listing_type === "SWAP") return;
  if (isOwnListing(listing)) {
    showToast("You cannot add your own listing to cart.", "error");
    return;
  }
  if (needsEmailVerification()) {
    location.hash = "#account";
    showToast("Confirm your email before adding items to cart.", "error");
    return;
  }
  if (needsProfileCompletion()) {
    location.hash = "#account";
    showToast("Complete your student profile before adding items to cart.", "error");
    return;
  }

  if (!supabase || state.previewAuth) {
    const existing = state.cart.find((item) => item.listing.id === listingId);
    if (existing) existing.quantity += 1;
    else state.cart.push({ id: crypto.randomUUID(), quantity: 1, listing });
    writeLocal("kk_cart", state.cart);
    showToast("Added to cart", "success");
    render();
    return;
  }

  if (!state.user) {
    location.hash = "#auth";
    showToast("Sign in to add to cart.", "error");
    return;
  }
  const existing = state.cart.find((item) => item.listing.id === listingId);
  const request = existing
    ? supabase.from("cart_items").update({ quantity: existing.quantity + 1 }).eq("id", existing.id)
    : supabase.from("cart_items").insert({ buyer_id: state.user.id, listing_id: listingId, quantity: 1 });
  const { error } = await request;
  if (error) showToast(error.message, "error");
  else {
    await loadCart();
    showToast("Added to cart", "success");
    render();
  }
}

async function removeFromCart(cartItemId) {
  if (!supabase || state.previewAuth) {
    state.cart = state.cart.filter((item) => item.id !== cartItemId);
    writeLocal("kk_cart", state.cart);
    render();
    return;
  }
  const { error } = await supabase.from("cart_items").delete().eq("id", cartItemId).eq("buyer_id", state.user?.id);
  if (error) showToast(error.message, "error");
  else {
    await loadCart();
    render();
  }
}

async function placeOrder(data) {
  if (!state.cart.length) return;
  if (needsEmailVerification()) {
    location.hash = "#account";
    showToast("Confirm your email before checkout.", "error");
    return;
  }
  if (needsProfileCompletion()) {
    location.hash = "#account";
    showToast("Complete your student profile before checkout.", "error");
    return;
  }
  if (!supabase || state.previewAuth) {
    const order = createDemoOrder(data);
    state.orders = [order, ...state.orders];
    writeLocal("kk_orders", state.orders);
    state.cart = [];
    writeLocal("kk_cart", state.cart);
    showToast(`Demo order placed. Reference: ${order.payment_reference}.`, "success");
    location.hash = `#order/${order.id}`;
    render();
    return;
  }
  if (!state.user) {
    location.hash = "#auth";
    showToast("Sign in to checkout.", "error");
    return;
  }
  const { data: checkoutRows, error } = await supabase.rpc("checkout_cart", {
    p_delivery_method: data.delivery_method,
    p_delivery_notes: data.delivery_notes || "",
    p_buyer_phone: data.buyer_phone || state.profile?.phone || "",
    p_payment_method: data.payment_method
  });

  if (error) {
    showToast(error.message, "error");
    return;
  }

  const checkout = Array.isArray(checkoutRows) ? checkoutRows[0] : checkoutRows;
  await supabase.functions.invoke("send-order-email", { body: { order_id: checkout?.order_id } }).catch(() => null);
  await Promise.all([loadCart(), loadOrders()]);
  const reference = checkout?.payment_reference ? ` Reference: ${checkout.payment_reference}.` : "";
  showToast(`Order placed.${reference} Confirmation email queued.`, "success");
  location.hash = checkout?.order_id ? `#order/${checkout.order_id}` : "#orders";
}

async function saveAccount(data) {
  if (supabase && state.user) {
    const domainError = validateStudentEmail(data.student_email, data.institution);
    if (domainError) {
      showToast(domainError, "error");
      return;
    }
  }

  if (!supabase || state.previewAuth || !state.user) {
    state.profile = data;
    writeLocal("kk_profile", state.profile);
    showToast("Demo profile saved", "success");
    render();
    return;
  }
  const { data: profile, error } = await supabase
    .from("profiles")
    .upsert({ ...data, id: state.user.id, student_email: data.student_email })
    .select()
    .single();
  if (error) showToast(error.message, "error");
  else {
    state.profile = profile;
    await supabase.auth.updateUser({
      data: {
        full_name: data.full_name,
        phone: data.phone,
        institution: data.institution
      }
    }).catch(() => null);
    showToast("Profile saved", "success");
    render();
  }
}

function filteredListings() {
  const query = state.filters.search.trim().toLowerCase();
  let listings = state.listings.filter((listing) => listing.status === "active");
  if (query) {
    listings = listings.filter((listing) =>
      [listing.title, listing.description, listing.category, listing.location, listing.seller?.institution]
        .filter(Boolean)
        .some((value) => String(value).toLowerCase().includes(query))
    );
  }
  if (state.filters.category !== "All") listings = listings.filter((listing) => listing.category === state.filters.category);
  if (state.filters.institution !== "All") listings = listings.filter((listing) => listing.seller?.institution === state.filters.institution);
  if (state.filters.type !== "All") listings = listings.filter((listing) => listing.listing_type === state.filters.type);
  if (state.filters.condition !== "All") listings = listings.filter((listing) => listing.condition === state.filters.condition);
  const minPrice = Number(state.filters.minPrice || 0);
  const maxPrice = Number(state.filters.maxPrice || 0);
  if (minPrice > 0) listings = listings.filter((listing) => listing.listing_type === "SWAP" || Number(listing.price || 0) >= minPrice);
  if (maxPrice > 0) listings = listings.filter((listing) => listing.listing_type === "SWAP" || Number(listing.price || 0) <= maxPrice);

  return listings.sort((a, b) => {
    if (state.filters.sort === "price-low") return Number(a.price || 0) - Number(b.price || 0);
    if (state.filters.sort === "price-high") return Number(b.price || 0) - Number(a.price || 0);
    if (state.filters.sort === "popular") return (state.upvoteCounts[b.id] || 0) - (state.upvoteCounts[a.id] || 0);
    return new Date(b.created_at || 0) - new Date(a.created_at || 0);
  });
}

function popularVendors() {
  const vendors = new Map();
  for (const listing of state.listings) {
    const key = listing.seller_id || listing.seller?.full_name || "vendor";
    const vendor = vendors.get(key) || {
      name: listing.seller?.full_name || "Student vendor",
      institution: listing.seller?.institution || "Verified seller",
      listings: 0,
      votes: 0
    };
    vendor.listings += 1;
    vendor.votes += state.upvoteCounts[listing.id] || 0;
    vendors.set(key, vendor);
  }
  return [...vendors.values()].sort((a, b) => b.votes - a.votes).slice(0, 5);
}

function renderActiveFilterChips() {
  const entries = [
    ["Search", state.filters.search],
    ["Category", state.filters.category !== "All" ? state.filters.category : ""],
    ["Institution", state.filters.institution !== "All" ? state.filters.institution : ""],
    ["Type", state.filters.type !== "All" ? state.filters.type : ""],
    ["Condition", state.filters.condition !== "All" ? state.filters.condition : ""],
    ["Min", state.filters.minPrice ? `R${state.filters.minPrice}+` : ""],
    ["Max", state.filters.maxPrice ? `Under R${state.filters.maxPrice}` : ""]
  ].filter(([, value]) => String(value || "").trim());

  if (!entries.length) {
    return `<div class="active-filter-row"><span>Showing all active campus listings</span></div>`;
  }

  return `
    <div class="active-filter-row">
      ${entries.map(([label, value]) => `<span>${escapeHtml(label)}: ${escapeHtml(value)}</span>`).join("")}
      <button class="button-reset clear-chip" data-action="clear-filters">Clear all</button>
    </div>
  `;
}

function marketplaceResultSummary(listings) {
  if (!listings.length) return "No matches yet. Clear filters or post the item students need.";
  const cheapest = listings
    .filter((listing) => listing.listing_type !== "SWAP")
    .map((listing) => Number(listing.price || 0))
    .filter((price) => price > 0)
    .sort((a, b) => a - b)[0];
  const suffix = cheapest ? ` from ${formatPrice(cheapest)}` : "";
  return `${listings.length} campus result${listings.length === 1 ? "" : "s"}${suffix}, sorted by ${state.filters.sort.replace("-", " ")}.`;
}

function resetFilters() {
  state.filters = {
    search: "",
    category: "All",
    institution: "All",
    type: "All",
    condition: "All",
    minPrice: "",
    maxPrice: "",
    sort: "newest"
  };
}

function renderListingCard(listing) {
  const saved = state.savedListingIds.has(listing.id);
  const trust = sellerTrustScore(listing);
  const delivery = (listing.delivery_methods || ["Campus meetup"])[0] || "Campus meetup";
  return `
    <article class="listing-card">
      <a href="#listing/${listing.id}" class="card-media">
        ${renderListingImage(listing, "card-img")}
        <span class="media-badge">${escapeHtml(listing.listing_type || "SALE")}</span>
      </a>
      <div class="card-content">
        <div class="card-topline">
          <span>${escapeHtml(listing.category || "Other")}</span>
          <div class="card-chip-row">
            <button data-action="save-listing" data-id="${listing.id}" class="vote-chip ${saved ? "is-active" : ""}" aria-label="${saved ? "Unsave" : "Save"} ${escapeAttr(listing.title)}">${saved ? "Saved" : "Save"}</button>
            <button data-action="toggle-upvote" data-id="${listing.id}" class="vote-chip ${state.userUpvotes.has(listing.id) ? "is-active" : ""}" aria-label="Upvote ${escapeAttr(listing.title)}">${state.upvoteCounts[listing.id] || 0}</button>
          </div>
        </div>
        <a href="#listing/${listing.id}" class="card-title">${escapeHtml(listing.title)}</a>
        <div class="card-price">${listing.listing_type === "SWAP" ? "Swap" : formatPrice(listing.price)}</div>
        <p>${escapeHtml(listing.location || "South Africa")} - ${escapeHtml(delivery)}</p>
        <div class="seller-line">
          <span class="mini-avatar">${initials(listing.seller?.full_name || "Vendor")}</span>
          <span>${escapeHtml(listing.seller?.institution || "Student vendor")}</span>
          <span class="trust-dot">${trust}</span>
        </div>
        <div class="quick-actions">
          <a class="small-link" href="#listing/${listing.id}">Details</a>
          <button class="small-link button-reset" data-action="start-message" data-id="${listing.id}">Message</button>
        </div>
      </div>
    </article>
  `;
}

function renderExistingImageControls(listing) {
  const images = listing?.image_urls || [];
  if (!images.length) return "";

  return `
    <fieldset class="existing-images">
      <legend>Existing images</legend>
      ${images.map((url, index) => `
        <label class="existing-image">
          <input type="checkbox" name="keep_image_indexes" value="${index}" checked>
          <img src="${escapeAttr(url)}" alt="Listing image ${index + 1}">
          <span>Keep image ${index + 1}</span>
        </label>
      `).join("")}
    </fieldset>
  `;
}

function renderSellerListingRow(listing) {
  return `
    <article class="seller-listing-row">
      ${renderListingImage(listing, "seller-thumb")}
      <div class="seller-listing-main">
        <div class="card-topline">
          <span>${escapeHtml(listing.category || "Other")}</span>
          <span class="status-pill status-${escapeAttr(listing.status || "active")}">${escapeHtml(listing.status || "active")}</span>
        </div>
        <strong>${escapeHtml(listing.title)}</strong>
        <p>${listing.listing_type === "SWAP" ? "Swap" : formatPrice(listing.price)} - ${escapeHtml(listing.location || "South Africa")}</p>
      </div>
      <div class="seller-actions">
        <a class="button ghost" href="#listing/${listing.id}">View</a>
        <a class="button ghost" href="#edit/${listing.id}">Edit</a>
        ${listing.status === "active" ? `<button class="button ghost" data-action="listing-status" data-status="sold" data-id="${listing.id}">Mark sold</button>` : ""}
        ${listing.status !== "active" ? `<button class="button ghost" data-action="listing-status" data-status="active" data-id="${listing.id}">Restore</button>` : ""}
        ${listing.status !== "deleted" ? `<button class="button danger" data-action="listing-status" data-status="deleted" data-id="${listing.id}">Delete</button>` : ""}
      </div>
    </article>
  `;
}

function renderOwnerListingActions(listing) {
  return `
    <a class="button ghost" href="#edit/${listing.id}">Edit</a>
    ${listing.status === "active" ? `<button class="button ghost" data-action="listing-status" data-status="sold" data-id="${listing.id}">Mark sold</button>` : ""}
    ${listing.status !== "active" ? `<button class="button ghost" data-action="listing-status" data-status="active" data-id="${listing.id}">Restore</button>` : ""}
    ${listing.status !== "deleted" ? `<button class="button danger" data-action="delete-listing" data-id="${listing.id}">Delete</button>` : ""}
  `;
}

function renderListingImage(listing, className) {
  const image = listing.image_urls?.[0];
  if (image) return `<img class="${className}" src="${escapeAttr(image)}" alt="${escapeAttr(listing.title)}">`;
  return `<div class="${className} generated-image"><span>${escapeHtml(listing.category || "Campus")}</span></div>`;
}

function renderVendor(vendor) {
  return `
    <div class="vendor-item">
      <span class="avatar-chip">${initials(vendor.name)}</span>
      <div>
        <strong>${escapeHtml(vendor.name)}</strong>
        <p>${escapeHtml(vendor.institution)} - ${vendor.listings} listing${vendor.listings === 1 ? "" : "s"}</p>
      </div>
      <span class="vendor-score">${Math.max(72, Math.min(99, 78 + vendor.votes))}</span>
    </div>
  `;
}

function trustBadge(title, detail) {
  return `
    <div class="trust-badge">
      <strong>${escapeHtml(title)}</strong>
      <span>${escapeHtml(detail)}</span>
    </div>
  `;
}

function sellerTrustScore(listing) {
  const votes = state.upvoteCounts[listing.id] || 0;
  const count = sellerListingCount(listing.seller_id);
  return Math.min(99, 78 + votes + count * 2);
}

function sellerListingCount(sellerId) {
  return state.listings.filter((listing) => listing.seller_id === sellerId && listing.status === "active").length;
}

function sellerAnalytics() {
  const active = state.myListings.filter((listing) => listing.status === "active");
  const sold = state.myListings.filter((listing) => listing.status === "sold");
  const ownIds = new Set(state.myListings.map((listing) => listing.id));
  const votes = state.myListings.reduce((sum, listing) => sum + (state.upvoteCounts[listing.id] || 0), 0);
  const comments = Object.entries(state.comments)
    .filter(([listingId]) => ownIds.has(listingId))
    .reduce((sum, [, rows]) => sum + rows.length, 0);
  const messages = state.messages.filter((message) => ownIds.has(message.listing_id)).length || state.messages.length;
  const views = Math.max(24, active.length * 37 + sold.length * 18 + votes * 6);
  const clicks = Math.max(8, votes + comments * 2 + state.savedListingIds.size * 3 + messages * 4);
  const conversionRate = Math.min(86, Math.round(((sold.length + state.orders.length + state.cart.length) / Math.max(1, active.length + sold.length + state.savedListingIds.size)) * 100));
  return { views, clicks, messages, conversionRate };
}

function demoMessages() {
  return [
    {
      id: "msg-demo-1",
      listing_id: "demo-1",
      listing_title: "Engineering Graphics Kit",
      seller_name: "Ari Maseko",
      seller_institution: "University of Johannesburg",
      last_message: "Can you meet near the library after class?",
      unread: true,
      created_at: new Date(Date.now() - 1000 * 60 * 24).toISOString()
    },
    {
      id: "msg-demo-2",
      listing_id: "demo-2",
      listing_title: "iPad 9th Gen with Pencil",
      seller_name: "Lebo Daniels",
      seller_institution: "University of Pretoria",
      last_message: "Still available. I can send more photos.",
      unread: false,
      created_at: new Date(Date.now() - 1000 * 60 * 80).toISOString()
    }
  ];
}

function renderMessageThread(message, active) {
  return `
    <a class="message-thread ${active ? "active" : ""}" href="#messages/${message.id}">
      <span class="mini-avatar">${initials(message.seller_name)}</span>
      <div>
        <strong>${escapeHtml(message.listing_title)}</strong>
        <p>${escapeHtml(message.last_message)}</p>
      </div>
      ${message.unread ? `<span class="unread-dot"></span>` : ""}
    </a>
  `;
}

function renderMessageConversation(message) {
  return `
    <div class="conversation-head">
      <div>
        <span class="eyebrow">Conversation</span>
        <h1>${escapeHtml(message.listing_title)}</h1>
        <p>${escapeHtml(message.seller_name)} - ${escapeHtml(message.seller_institution)}</p>
      </div>
      <a class="button ghost" href="#listing/${message.listing_id}">View listing</a>
    </div>
    <div class="chat-stream">
      <div class="chat-bubble seller"><strong>${escapeHtml(message.seller_name)}</strong><p>${escapeHtml(message.last_message)}</p></div>
      <div class="chat-bubble buyer"><strong>You</strong><p>Thanks. I can confirm pickup and payment once the details are set.</p></div>
    </div>
    <form data-form="message" data-id="${message.listing_id}" class="chat-composer">
      <input name="body" placeholder="Write a reply..." required>
      <button class="button dark" type="submit">Send</button>
    </form>
  `;
}

function renderComment(comment) {
  const name = comment.author?.full_name || comment.user_name || "Student";
  return `
    <div class="comment">
      <span class="mini-avatar">${initials(name)}</span>
      <div>
        <strong>${escapeHtml(name)}</strong>
        <p>${escapeHtml(comment.body)}</p>
      </div>
    </div>
  `;
}

function renderCartItem(item) {
  const listing = item.listing;
  return `
    <div class="cart-item">
      ${renderListingImage(listing, "cart-thumb")}
      <div>
        <strong>${escapeHtml(listing.title)}</strong>
        <p>${escapeHtml(listing.seller?.institution || listing.location || "Student vendor")}</p>
        <span>${item.quantity} x ${formatPrice(listing.price)}</span>
      </div>
      <button class="button ghost" data-action="remove-cart" data-id="${item.id}">Remove</button>
    </div>
  `;
}

function renderOrderCard(order) {
  const items = order.order_items || [];
  return `
    <a class="order-card" href="#order/${order.id}">
      <div>
        <span class="eyebrow">${escapeHtml(formatPaymentMethod(order.payment_method))}</span>
        <strong>${escapeHtml(order.payment_reference || shortId(order.id))}</strong>
        <p>${items.length} item${items.length === 1 ? "" : "s"} - ${escapeHtml(order.delivery_method || "Campus meetup")}</p>
      </div>
      <div class="order-card-side">
        <span class="status-pill">${escapeHtml(order.status || "placed")}</span>
        <strong>${formatPrice(order.total_amount)}</strong>
      </div>
    </a>
  `;
}

function renderOrderLine(item) {
  const sellerLabel = item.seller?.institution || item.seller?.full_name || "Student vendor";
  return `
    <div class="order-line">
      <div>
        <strong>${escapeHtml(item.title)}</strong>
        <p>${escapeHtml(sellerLabel)} - ${item.quantity} x ${formatPrice(item.unit_price)}</p>
      </div>
      <span>${formatPrice(item.line_total)}</span>
    </div>
  `;
}

function renderPaymentInstructions(order) {
  const eft = config.eft || {};
  const reference = order.payment_reference || shortId(order.id);

  if (order.payment_method === "MANUAL_EFT") {
    return `
      <div class="instruction-grid">
        <div><span>Bank</span><strong>${escapeHtml(eft.bankName || "Configure EFT_BANK_NAME")}</strong></div>
        <div><span>Account holder</span><strong>${escapeHtml(eft.accountHolder || "KasiKonnect")}</strong></div>
        <div><span>Account number</span><strong>${escapeHtml(eft.accountNumber || "Configure EFT_ACCOUNT_NUMBER")}</strong></div>
        <div><span>Reference</span><strong>${escapeHtml(reference)}</strong></div>
      </div>
      <p class="muted">Use the reference exactly so the seller can match the payment to this order.</p>
    `;
  }

  if (order.payment_method === "SNAPSCAN") {
    return `
      <div class="instruction-grid">
        <div><span>Merchant</span><strong>${escapeHtml(config.snapscanMerchantId || "Configure merchant")}</strong></div>
        <div><span>Reference</span><strong>${escapeHtml(reference)}</strong></div>
      </div>
      ${config.snapscanPaymentUrl ? `<a class="button dark" href="${escapeAttr(config.snapscanPaymentUrl)}" target="_blank" rel="noreferrer">Open SnapScan</a>` : `<p class="muted">Add SNAPSCAN_PAYMENT_URL to show a direct SnapScan payment button.</p>`}
    `;
  }

  return `
    <div class="instruction-grid">
      <div><span>Payment</span><strong>Cash on delivery</strong></div>
      <div><span>Reference</span><strong>${escapeHtml(reference)}</strong></div>
      <div><span>Phone</span><strong>${escapeHtml(order.buyer_phone || "Confirm with seller")}</strong></div>
    </div>
    <p class="muted">Arrange a safe campus handover and pay only when the item or service is delivered.</p>
  `;
}

function createDemoOrder(data) {
  const id = crypto.randomUUID();
  const paymentReference = `KK-${id.replaceAll("-", "").slice(0, 10).toUpperCase()}`;
  const orderItems = state.cart.map((item) => {
    const unitPrice = Number(item.listing.price || 0);
    return {
      id: crypto.randomUUID(),
      order_id: id,
      listing_id: item.listing.id,
      seller_id: item.listing.seller_id,
      title: item.listing.title,
      unit_price: unitPrice,
      quantity: item.quantity,
      line_total: unitPrice * item.quantity,
      seller: item.listing.seller || null,
      created_at: new Date().toISOString()
    };
  });

  return {
    id,
    buyer_id: "demo-buyer",
    total_amount: orderItems.reduce((sum, item) => sum + item.line_total, 0),
    status: "placed",
    delivery_method: data.delivery_method || "Campus meetup",
    delivery_notes: data.delivery_notes || "",
    buyer_phone: data.buyer_phone || state.profile?.phone || "",
    payment_method: data.payment_method || "COD",
    payment_reference: paymentReference,
    payment_status: data.payment_method === "COD" ? "pay_on_delivery" : "pending",
    created_at: new Date().toISOString(),
    order_items: orderItems
  };
}

function metricCard(label, value, detail) {
  return `
    <article class="metric-card">
      <span>${escapeHtml(label)}</span>
      <strong>${value}</strong>
      <p>${escapeHtml(detail)}</p>
    </article>
  `;
}

function emptyState(title, detail) {
  return `<div class="empty-state"><strong>${escapeHtml(title)}</strong><p>${escapeHtml(detail)}</p></div>`;
}

function renderFooter() {
  return `
    <footer class="site-footer">
      <div>
        <strong>KasiKonnect</strong>
        <p>Supabase-authenticated student C2C marketplace for South African campuses.</p>
      </div>
      <div>
        <strong>Flows</strong>
        <a href="#auth">Register</a>
        <a href="#marketplace">Marketplace</a>
        <a href="#checkout">Checkout</a>
        <a href="#orders">Orders</a>
      </div>
    </footer>
  `;
}

function selectHtml(name, options, selected) {
  return `
    <select name="${escapeAttr(name)}">
      ${options.map((option) => `<option value="${escapeAttr(option)}" ${option === selected ? "selected" : ""}>${escapeHtml(option)}</option>`).join("")}
    </select>
  `;
}

function validateStudentEmail(email, institutionName) {
  const institution = universities.find((item) => item.name === institutionName);
  if (!institution) return "Choose a valid South African university.";
  const lower = String(email || "").toLowerCase();
  const matches = institution.domains.some((domain) => lower.endsWith(`@${domain}`) || lower.endsWith(`.${domain}`));
  if (!matches) {
    return `Use a student email for ${institution.short}: ${institution.domains.join(" or ")}.`;
  }
  return "";
}

function configuredOAuthProviders() {
  return (config.oauthProviders || ["google"])
    .map((provider) => String(provider || "").trim().toLowerCase())
    .filter(Boolean);
}

function isBackendSetupError(error) {
  const message = [
    error?.message,
    error?.details,
    error?.hint,
    error?.code,
    error?.status
  ].filter(Boolean).join(" ");
  return /PGRST20[25]|Could not find the table|Could not find the function|schema cache|relation .* does not exist/i.test(message);
}

function enableRemoteDataFallback() {
  state.remoteDataFallback = true;
  state.remoteDataFallbackMessage = "Public browsing is using demo listings until the Supabase database schema is deployed.";
}

function requireSupabase() {
  if (supabase) return true;
  showToast("Add NEXT_PUBLIC_SUPABASE_URL and NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY to enable this flow.", "error");
  return false;
}

function hasMarketplaceAccess() {
  return Boolean(state.user || state.previewAuth || !hasSupabaseConfig);
}

function isProtectedRoute(name) {
  return [
    "overview",
    "marketplace",
    "listing",
    "mylistings",
    "messages",
    "sell",
    "edit",
    "cart",
    "checkout",
    "orders",
    "order",
    "account"
  ].includes(name);
}

function needsEmailVerification() {
  return Boolean(supabase && state.user && !isEmailVerified());
}

function isEmailVerified() {
  if (!supabase || !state.user) return true;
  if (state.previewAuth) return state.previewEmailVerified;
  return Boolean(state.user.email_confirmed_at || state.user.confirmed_at);
}

function needsProfileCompletion() {
  return Boolean(supabase && state.user && !isProfileComplete());
}

function isProfileComplete() {
  if (!supabase || !state.user) return true;
  if (!state.profile) return false;

  const required = [
    state.profile.full_name,
    state.profile.student_email || state.user.email,
    state.profile.phone,
    state.profile.institution
  ];

  if (required.some((value) => !String(value || "").trim())) return false;
  return !validateStudentEmail(state.profile.student_email || state.user.email, state.profile.institution);
}

function redirectUrl(route) {
  const base = (config.appBaseUrl || window.location.origin).replace(/#.*$/, "").replace(/\/$/, "");
  return `${base}/?next=${encodeURIComponent(`#${route || "overview"}`)}`;
}

function applyNextRouteFromUrl() {
  const params = new URLSearchParams(window.location.search);
  const next = params.get("next");
  if (!next) return;

  const nextHash = next.startsWith("#") ? next : `#${next.replace(/^\/?/, "")}`;
  window.history.replaceState({}, "", `${window.location.pathname}${nextHash}`);
  state.route = getRoute();
}

function isOwnListing(listing) {
  if (!listing) return false;
  if (!supabase) return listing.seller_id === "demo-user";
  return listing.seller_id === state.user?.id;
}

function getListingById(id) {
  return state.listings.find((listing) => listing.id === id)
    || state.myListings.find((listing) => listing.id === id)
    || null;
}

function listingStatusMessage(status) {
  return {
    active: "Listing restored to the marketplace.",
    sold: "Listing marked as sold.",
    deleted: "Listing hidden from buyers."
  }[status] || "Listing updated.";
}

function cartTotal() {
  return state.cart.reduce((sum, item) => sum + Number(item.listing.price || 0) * item.quantity, 0);
}

function cartCount() {
  return state.cart.reduce((sum, item) => sum + item.quantity, 0);
}

function showToast(message, type = "success") {
  state.toast = { message, type };
  render();
  window.setTimeout(() => {
    state.toast = null;
    render();
  }, 3200);
}

function loadLocalDemoState() {
  state.listings = readLocal("kk_listings", demoListings);
  state.cart = readLocal("kk_cart", []);
  state.comments = readLocal("kk_comments", {});
  state.profile = readLocal("kk_profile", null);
}

function readLocal(key, fallback) {
  try {
    const value = localStorage.getItem(key);
    return value ? JSON.parse(value) : structuredClone(fallback);
  } catch {
    return structuredClone(fallback);
  }
}

function writeLocal(key, value) {
  localStorage.setItem(key, JSON.stringify(value));
}

function isRoute(name) {
  return state.route.name === name ? "active" : "";
}

function titleCase(value) {
  return String(value).replace(/^\w/, (char) => char.toUpperCase());
}

function initials(value) {
  return String(value || "KK")
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase())
    .join("") || "KK";
}

function formatPrice(value) {
  return new Intl.NumberFormat("en-ZA", {
    style: "currency",
    currency: "ZAR",
    maximumFractionDigits: 0
  }).format(Number(value || 0));
}

function formatPaymentMethod(value) {
  return {
    COD: "Cash on delivery",
    MANUAL_EFT: "Manual EFT",
    SNAPSCAN: "SnapScan"
  }[value] || value || "Payment";
}

function shortId(value) {
  return String(value || "")
    .replaceAll("-", "")
    .slice(0, 10)
    .toUpperCase();
}

function escapeHtml(value) {
  return String(value ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#039;");
}

function escapeAttr(value) {
  return escapeHtml(value).replaceAll("`", "&#096;");
}
