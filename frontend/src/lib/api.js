// Lapisan data Aurora — semua fungsi mempertahankan NAMA dan SHAPE yang sama
// dengan versi Supabase (PostgREST / RPC), hanya transportnya yang diganti HTTP.
//
// Shape list  -> array, shape detail -> objek/null (sama seperti `.single()` /
// `.maybeSingle()` PostgREST). Error selalu berupa Error berisi `.message`
// persis string legacy (not_available:…, booking_locked:, dst).

import { apiFetch, uploadFile } from "./apiClient";

/* ------------------------------ Categories ------------------------------ */
export const listCategories = () => apiFetch("/categories");

export const createCategory = (payload) =>
  apiFetch("/categories", { method: "POST", body: payload });

export const updateCategory = (id, payload) =>
  apiFetch(`/categories/${id}`, { method: "PUT", body: payload });

export const deleteCategory = (id) =>
  apiFetch(`/categories/${id}`, { method: "DELETE" });

/* ------------------------------ Products -------------------------------- */
export const listProducts = () => apiFetch("/products");

export const getProduct = (id) => apiFetch(`/products/${id}`);

export const createProduct = (payload) =>
  apiFetch("/products", { method: "POST", body: payload });

export const updateProduct = (id, payload) =>
  apiFetch(`/products/${id}`, { method: "PUT", body: payload });

export const deleteProduct = (id) =>
  apiFetch(`/products/${id}`, { method: "DELETE" });

/** Unggah foto produk -> public/uploads/products/<uuid>.<ext> */
export const uploadProductPhoto = (file) => uploadFile("/products/photo", file);

/* ------------------------------ Inventory ------------------------------- */
export const listInventory = () => apiFetch("/inventory");

export const listInventoryByProduct = (productId) =>
  apiFetch(`/inventory/by-product/${productId}`);

export const createInventory = (payload) =>
  apiFetch("/inventory", { method: "POST", body: payload });

export const updateInventory = (id, payload) =>
  apiFetch(`/inventory/${id}`, { method: "PUT", body: payload });

export const deleteInventory = (id) =>
  apiFetch(`/inventory/${id}`, { method: "DELETE" });

/* ------------------------------ Customers ------------------------------- */
export const listCustomers = () => apiFetch("/customers");

export const getCustomer = (id) => apiFetch(`/customers/${id}`);

export const createCustomer = (payload) =>
  apiFetch("/customers", { method: "POST", body: payload });

export const updateCustomer = (id, payload) =>
  apiFetch(`/customers/${id}`, { method: "PUT", body: payload });

export const deleteCustomer = (id) =>
  apiFetch(`/customers/${id}`, { method: "DELETE" });

export const customerHistory = (id) => apiFetch(`/customers/${id}/history`);

/* -------------------------------- Bookings -------------------------------- */
export const listBookings = () => apiFetch("/bookings");

export const getBooking = (id) => apiFetch(`/bookings/${id}`);

export const createBooking = (payload) =>
  apiFetch("/bookings", { method: "POST", body: payload });

/* Edit Booking + cek availability di server */
export const updateBooking = (bookingId, payload) =>
  apiFetch(`/bookings/${bookingId}`, { method: "PUT", body: payload });

/*
 * Menyimpan informasi Ambil di Toko / Paket Kiriman.
 * Tidak mengubah item booking, stok, atau availability.
 */
export const updateBookingShipping = (bookingId, payload) =>
  apiFetch(`/bookings/${bookingId}/shipping`, { method: "PATCH", body: payload });

export const updateBookingStatus = (id, status) =>
  apiFetch(`/bookings/${id}/status`, { method: "PATCH", body: { status } });

/* Cancel Booking melalui endpoint terpusat.
 * Tidak menghapus payment/DP; invoice dibatalkan di server.
 */
export const cancelBooking = (bookingId) =>
  apiFetch(`/bookings/${bookingId}/cancel`, { method: "POST" });

export const checkAvailability = (productId, startDate, endDate) =>
  apiFetch("/availability/check", {
    method: "POST",
    body: { product_id: productId, start_date: startDate, end_date: endDate },
  });

/* ---------------------------- Availability ------------------------------ */

// Cache ringan di memori browser untuk menghindari request identik berulang.
// Cache hanya berlaku selama tab aplikasi masih hidup dan otomatis kedaluwarsa.
const availabilityCache = new Map();
const availabilityInFlight = new Map();

const readCachedRpc = async ({ cache, inFlight, key, ttlMs, load, force = false }) => {
  const now = Date.now();

  // Buang entri kedaluwarsa agar cache tidak terus membesar.
  for (const [cacheKey, entry] of cache.entries()) {
    if (entry.expiresAt <= now) cache.delete(cacheKey);
  }

  const cached = cache.get(key);

  if (!force && cached && cached.expiresAt > now) {
    return cached.value;
  }

  // Gabungkan request identik yang sedang berjalan (mis. React StrictMode).
  if (!force && inFlight.has(key)) {
    return inFlight.get(key);
  }

  const request = Promise.resolve()
    .then(load)
    .then((value) => {
      // Jangan biarkan request lama menimpa hasil refresh yang lebih baru.
      if (inFlight.get(key) === request) {
        cache.set(key, { value, expiresAt: Date.now() + ttlMs });
      }
      return value;
    })
    .finally(() => {
      if (inFlight.get(key) === request) inFlight.delete(key);
    });

  inFlight.set(key, request);
  return request;
};

// Ketersediaan katalog: cache singkat 30 detik untuk menghindari request berulang.
// Gunakan { force: true } untuk meminta data terbaru, misalnya tombol refresh.
export const catalogAvailability = (startDate, endDate, { force = false } = {}) => {
  const key = `${startDate}:${endDate}`;
  return readCachedRpc({
    cache: availabilityCache,
    inFlight: availabilityInFlight,
    key,
    ttlMs: 30 * 1000,
    force,
    load: () =>
      apiFetch("/availability/catalog", {
        method: "POST",
        body: { start_date: startDate, end_date: endDate },
      }),
  });
};

// Jadwal per unit: cache 2 menit per produk dan tanggal.
// Data jadwal bersifat informatif; submit pengajuan tetap melakukan cek terbaru.
export const productSchedule = (productId, startDate, endDate, { force = false } = {}) => {
  const key = `${productId}:${startDate}:${endDate}`;
  return readCachedRpc({
    cache: availabilityCache,
    inFlight: availabilityInFlight,
    key: `schedule:${key}`,
    ttlMs: 2 * 60 * 1000,
    force,
    load: () =>
      apiFetch("/availability/schedule", {
        method: "POST",
        body: { product_id: productId, start_date: startDate, end_date: endDate },
      }),
  });
};

// Katalog publik
export const publicCatalog = () => apiFetch("/public/catalog");

/* -------------------------------- Rentals -------------------------------- */
export const listRentals = () => apiFetch("/rentals");

export const getRental = (id) => apiFetch(`/rentals/${id}`);

export const checkoutRental = (bookingId, pickupDate) =>
  apiFetch(`/bookings/${bookingId}/checkout`, {
    method: "POST",
    body: pickupDate ? { pickup_date: pickupDate } : {},
  });

export const returnRental = (payload) => {
  const { rental_id: rentalId, ...body } = payload || {};
  return apiFetch(`/rentals/${rentalId}/return`, { method: "POST", body });
};

/* ------------------------------- Invoices ------------------------------- */
export const listInvoices = () => apiFetch("/invoices");

export const getInvoice = (id) => apiFetch(`/invoices/${id}`);

/*
 * Mengambil invoice berdasarkan booking.
 * Digunakan POS ketika melanjutkan booking.
 */
export const getInvoiceByBooking = (bookingId) =>
  apiFetch(`/invoices/booking/${bookingId}`);

/* ------------------------------- Payments ------------------------------ */
export const listPayments = () => apiFetch("/payments");

export const addPayment = (payload) =>
  apiFetch("/payments", { method: "POST", body: payload });

/* ---------------------------- Stock movements --------------------------- */
export const listStockMovements = () => apiFetch("/stock-movements");

export const createStockMovement = (payload) =>
  apiFetch("/stock-movements", { method: "POST", body: payload });

/* ------------------------------- Dashboard ------------------------------ */
export const dashboardStats = () => apiFetch("/dashboard/stats");

/* ------------------------------ Audit logs ------------------------------ */
export const listAuditLogs = () => apiFetch("/audit-logs");

/* --------------------------------- Users -------------------------------- */
export const listUsers = () => apiFetch("/users");

export const updateUser = (id, payload) =>
  apiFetch(`/users/${id}`, { method: "PUT", body: payload });

export const deleteUser = (id) =>
  apiFetch(`/users/${id}`, { method: "DELETE" });

// Membuat user baru tanpa mengganggu sesi admin yang sedang login.
export const createUser = ({ email, password, name, role, phone }) =>
  apiFetch("/users", {
    method: "POST",
    body: { email, password, name, role, phone },
  });

/* -------------------------------- Settings ------------------------------ */
export const getSetting = (key) => apiFetch(`/settings/${encodeURIComponent(key)}`);

export const saveSetting = (key, value) =>
  apiFetch(`/settings/${encodeURIComponent(key)}`, {
    method: "PUT",
    body: { key, value },
  });

/* -------------------------------- Reports ------------------------------- */
export const reportPayments = (start, end) =>
  apiFetch("/reports/payments", { query: { start, end } });

export const reportBookings = (start, end) =>
  apiFetch("/reports/bookings", { query: { start, end } });

export const reportRentals = (start, end) =>
  apiFetch("/reports/rentals", { query: { start, end } });

/* -------------------------- Customer Requests -------------------------- */

// Mengirim pengajuan sewa dari formulir pelanggan (tanpa login).
// Tidak membuat booking, invoice, pembayaran, atau mengubah stok.
export const submitCustomerRequest = (payload) =>
  apiFetch("/customer-requests", { method: "POST", body: payload });

// Mengambil daftar pengajuan untuk admin.
export const getCustomerRequests = (status = null) =>
  apiFetch("/customer-requests", { query: { status: status || undefined } });

// Menyetujui atau menolak pengajuan pelanggan.
export const processCustomerRequest = (requestId, action, rejectionReason = null) =>
  apiFetch(`/customer-requests/${requestId}/process`, {
    method: "POST",
    body: { action, rejection_reason: rejectionReason },
  });
