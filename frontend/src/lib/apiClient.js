// Klien HTTP untuk Laravel API (pengganti supabase-js).
// - Base URL: REACT_APP_API_URL (default "/api", sama-origin lewat proxy nginx)
// - Token Sanctum disimpan di localStorage, dikirim sebagai Authorization: Bearer
// - Error selalu berupa Error dengan .message persis seperti yang di-match halaman

const API_BASE = (process.env.REACT_APP_API_URL || "/api").replace(/\/+$/, "");

const TOKEN_KEY = "aurora_token";

export const getToken = () => {
  try {
    return window.localStorage.getItem(TOKEN_KEY);
  } catch {
    return null;
  }
};

export const setToken = (token) => {
  try {
    if (token) window.localStorage.setItem(TOKEN_KEY, token);
    else window.localStorage.removeItem(TOKEN_KEY);
  } catch {
    /* storage tidak tersedia — abaikan */
  }
};

const buildUrl = (path, query) => {
  const url = new URL(API_BASE + path, window.location.origin);
  if (query) {
    Object.entries(query).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== "") {
        url.searchParams.set(key, value);
      }
    });
  }
  return url.toString();
};

export async function apiFetch(path, { method = "GET", body, query, headers } = {}) {
  const token = getToken();

  const requestHeaders = { Accept: "application/json" };
  if (body && !(body instanceof FormData)) {
    requestHeaders["Content-Type"] = "application/json";
  }
  if (token) requestHeaders.Authorization = `Bearer ${token}`;
  if (headers) Object.assign(requestHeaders, headers);

  const response = await fetch(buildUrl(path, query), {
    method,
    headers: requestHeaders,
    body: body instanceof FormData ? body : body ? JSON.stringify(body) : undefined,
  });

  const text = await response.text();
  let data = null;
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      data = null;
    }
  }

  if (!response.ok) {
    const error = new Error((data && data.message) || `HTTP ${response.status}`);
    error.status = response.status;
    error.data = data;
    throw error;
  }

  return data;
}

/** Upload multipart — dipakai foto produk. */
export async function uploadFile(path, file, fieldName = "photo") {
  const form = new FormData();
  form.append(fieldName, file);

  return apiFetch(path, { method: "POST", body: form });
}
