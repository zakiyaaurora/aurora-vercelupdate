
import { createClient } from "@supabase/supabase-js";

// Koneksi VPS untuk Preview
const vpsUrl = process.env.REACT_APP_SUPABASE_VPS_URL;
const vpsAnonKey = process.env.REACT_APP_SUPABASE_VPS_ANON_KEY;

// Koneksi Cloud lama untuk Production
const cloudUrl = process.env.REACT_APP_SUPABASE_URL;
const cloudAnonKey = process.env.REACT_APP_SUPABASE_ANON_KEY;

// Jika variabel VPS tersedia, gunakan VPS.
// Jika tidak, gunakan Cloud lama.
const useVPS = Boolean(vpsUrl && vpsAnonKey);

const url = useVPS ? vpsUrl : cloudUrl;
const anonKey = useVPS ? vpsAnonKey : cloudAnonKey;

export const isSupabaseConfigured = Boolean(url && anonKey);

export const SUPABASE_URL = url;
export const SUPABASE_ANON_KEY = anonKey;

export const supabase = isSupabaseConfigured
  ? createClient(url, anonKey, {
      auth: {
        persistSession: true,
        autoRefreshToken: true,
        detectSessionInUrl: true,
        storageKey: "aurora_auth",
      },
    })
  : null;
