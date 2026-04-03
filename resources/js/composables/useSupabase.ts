import { createClient, type SupabaseClient } from '@supabase/supabase-js';

let supabaseInstance: SupabaseClient | null = null;

/**
 * Get or create a Supabase client singleton.
 * Used primarily for realtime subscriptions.
 * All data mutations should go through Laravel/Inertia.
 */
export function useSupabase(): SupabaseClient {
    if (supabaseInstance) {
        return supabaseInstance;
    }

    const supabaseUrl = import.meta.env.VITE_SUPABASE_URL;
    const supabaseAnonKey = import.meta.env.VITE_SUPABASE_ANON_KEY;

    if (!supabaseUrl || !supabaseAnonKey) {
        throw new Error(
            'Supabase credentials not configured. Set VITE_SUPABASE_URL and VITE_SUPABASE_ANON_KEY in .env',
        );
    }

    supabaseInstance = createClient(supabaseUrl, supabaseAnonKey, {
        db: {
            schema: 'eventlink',
        },
        realtime: {
            params: {
                eventsPerSecond: 10,
            },
        },
    });

    return supabaseInstance;
}

/**
 * Check if Supabase is configured.
 * Useful for conditionally rendering realtime features.
 */
export function isSupabaseConfigured(): boolean {
    return Boolean(import.meta.env.VITE_SUPABASE_URL && import.meta.env.VITE_SUPABASE_ANON_KEY);
}
