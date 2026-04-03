import type { RealtimeChannel, RealtimePostgresChangesPayload } from '@supabase/supabase-js';
import { onMounted, onUnmounted, ref } from 'vue';
import { isSupabaseConfigured, useSupabase } from './useSupabase';

type PostgresChangeEvent = 'INSERT' | 'UPDATE' | 'DELETE' | '*';

interface SubscriptionOptions {
    /** Table name to subscribe to (without schema prefix) */
    table: string;
    /** Event type to listen for. Defaults to '*' (all events) */
    event?: PostgresChangeEvent;
    /** PostgreSQL filter expression (e.g., 'event_id=eq.uuid-here') */
    filter?: string;
}

interface RealtimePayload<T> {
    eventType: 'INSERT' | 'UPDATE' | 'DELETE';
    new: T;
    old: T;
}

/**
 * Subscribe to realtime database changes via Supabase.
 *
 * @example
 * ```vue
 * <script setup lang="ts">
 * import { ref } from 'vue';
 * import { useRealtimeSubscription } from '@/composables/useRealtimeSubscription';
 *
 * interface Task {
 *     id: string;
 *     title: string;
 *     status: string;
 * }
 *
 * const tasks = ref<Task[]>([]);
 *
 * const { isConnected } = useRealtimeSubscription<Task>(
 *     { table: 'event_tasks', filter: `event_id=eq.${eventId}` },
 *     (payload) => {
 *         if (payload.eventType === 'INSERT') {
 *             tasks.value.push(payload.new);
 *         } else if (payload.eventType === 'UPDATE') {
 *             const idx = tasks.value.findIndex(t => t.id === payload.new.id);
 *             if (idx !== -1) tasks.value[idx] = payload.new;
 *         } else if (payload.eventType === 'DELETE') {
 *             tasks.value = tasks.value.filter(t => t.id !== payload.old.id);
 *         }
 *     }
 * );
 * </script>
 * ```
 *
 * NOTE: Realtime must be enabled on the table in Supabase Dashboard:
 * Database > Replication > Enable for specific tables
 */
export function useRealtimeSubscription<T extends Record<string, unknown>>(
    options: SubscriptionOptions,
    callback: (payload: RealtimePayload<T>) => void,
) {
    const channel = ref<RealtimeChannel | null>(null);
    const isConnected = ref(false);
    const error = ref<Error | null>(null);

    onMounted(() => {
        if (!isSupabaseConfigured()) {
            error.value = new Error('Supabase not configured');
            return;
        }

        try {
            const supabase = useSupabase();

            channel.value = supabase
                .channel(`${options.table}-changes-${Math.random().toString(36).slice(2)}`)
                .on(
                    'postgres_changes',
                    {
                        event: options.event ?? '*',
                        schema: 'eventlink',
                        table: options.table,
                        filter: options.filter,
                    },
                    (payload: RealtimePostgresChangesPayload<T>) => {
                        callback({
                            eventType: payload.eventType as 'INSERT' | 'UPDATE' | 'DELETE',
                            new: (payload.new as T) ?? ({} as T),
                            old: (payload.old as T) ?? ({} as T),
                        });
                    },
                )
                .subscribe((status, err) => {
                    isConnected.value = status === 'SUBSCRIBED';
                    if (err) {
                        error.value = err;
                    }
                });
        } catch (e) {
            error.value = e instanceof Error ? e : new Error(String(e));
        }
    });

    onUnmounted(() => {
        if (channel.value) {
            try {
                const supabase = useSupabase();
                supabase.removeChannel(channel.value);
            } catch {
                // Ignore cleanup errors
            }
            channel.value = null;
        }
    });

    return {
        /** Whether the realtime subscription is active */
        isConnected,
        /** Any error that occurred during subscription */
        error,
    };
}
