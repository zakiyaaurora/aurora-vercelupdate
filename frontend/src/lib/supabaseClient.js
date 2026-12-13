
import { createClient } from "@supabase/supabase-js";

// Koneksi VPS untuk Preview
const vpsUrl = process.env.REACT_APP_SUPABASE_VPS_URL;
const vpsAnonKey = process.env.REACT_APP_SUPABASE_VPS_ANON_KEY;

// Koneksi Supabase Cloud untuk Production
const cloudUrl = process.env.REACT_APP_SUPABASE_URL;
const cloudAnonKey = process.env.REACT_APP_SUPABASE_ANON_KEY;

// Pilih koneksi berdasarkan environment
const useVPS =
  process.env.REACT_APP_SUPABASE_VPS_URL &&
  process.env.REACT_APP_SUPABASE_VPS_ANON_KEY;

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
