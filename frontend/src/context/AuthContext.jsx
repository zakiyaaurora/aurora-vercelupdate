import { createContext, useContext, useEffect, useState, useCallback } from "react";
import { apiFetch, getToken, setToken } from "@/lib/apiClient";

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [session, setSession] = useState(null);
  const [user, setUser] = useState(null);
  const [profile, setProfile] = useState(null);
  const [loading, setLoading] = useState(true);

  const applySession = useCallback((token, nextUser, nextProfile) => {
    setToken(token);
    setUser(nextUser);
    setProfile(nextProfile);
    setSession(token ? { access_token: token, user: nextUser } : null);
  }, []);

  const loadMe = useCallback(async () => {
    const token = getToken();
    if (!token) {
      applySession(null, null, null);
      return null;
    }

    try {
      const data = await apiFetch("/auth/me");
      applySession(token, data.user, data.profile);
      return data.profile;
    } catch (error) {
      if (error.status === 401) applySession(null, null, null);
      return null;
    }
  }, [applySession]);

  useEffect(() => {
    let alive = true;

    const initializeAuth = async () => {
      try {
        await loadMe();
      } finally {
        if (alive) setLoading(false);
      }
    };

    initializeAuth();

    return () => {
      alive = false;
    };
  }, [loadMe]);

  const signIn = async (email, password) => {
    const data = await apiFetch("/auth/login", {
      method: "POST",
      body: { email, password },
    });

    applySession(data.token, data.user, data.profile);

    return data;
  };

  const signOut = async () => {
    try {
      if (getToken()) {
        await apiFetch("/auth/logout", { method: "POST" });
      }
    } catch {
      /* token mungkin sudah kedaluwarsa — tetap bersihkan sesi lokal */
    }

    applySession(null, null, null);
  };

  const refreshProfile = () => loadMe();

  const role = profile?.role || null;

  return (
    <AuthContext.Provider
      value={{
        session,
        user,
        profile,
        role,
        loading,
        signIn,
        signOut,
        refreshProfile,
        configured: true,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export const useAuth = () => useContext(AuthContext);
