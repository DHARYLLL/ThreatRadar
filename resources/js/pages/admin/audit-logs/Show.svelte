<script module lang="ts">
    import { index } from '@/routes/admin/audit-logs';

    export const layout = {
        breadcrumbs: [
            { title: 'Analytics & Audit', href: index() },
            { title: 'Audit Logs', href: index() },
            { title: 'Entry Details', href: index() },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Copy from '@lucide/svelte/icons/copy';
    import ExternalLink from '@lucide/svelte/icons/external-link';
    import { toast } from 'svelte-sonner';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import ResponsiveTable from '@/components/threatradar/ResponsiveTable.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';

    interface DiffRow {
        key: string;
        before: string | null;
        after: string | null;
        changed: boolean;
    }

    interface AuditDetail {
        id: number;
        action: string;
        entity_type: string | null;
        entity_id: number | null;
        entity_url: string | null;
        old_values: Record<string, unknown> | null;
        new_values: Record<string, unknown> | null;
        ip_address: string | null;
        user_agent: string | null;
        created_at: string | null;
        actor: { id: number; name: string; email: string } | null;
    }

    let {
        log,
        diffRows = [],
    }: {
        log: AuditDetail;
        diffRows: DiffRow[];
    } = $props();

    function formatDate(iso: string | null): string {
        if (!iso) return '—';
        return new Date(iso).toLocaleString();
    }

    function formatJson(val: unknown): string {
        if (!val) return '{}';
        return JSON.stringify(val, null, 2);
    }

    async function copyJson(label: string, payload: unknown) {
        try {
            await navigator.clipboard.writeText(formatJson(payload));
            toast.success(`${label} copied to clipboard.`);
        } catch {
            toast.error('Clipboard copy unavailable.');
        }
    }
</script>

<AppHead title={`Audit Entry #${log.id}`} />

<div class="tr-page">
    <PageHeader
        title={`Audit Entry #${log.id} · ${log.action}`}
        description={`Recorded ${formatDate(log.created_at)} by ${log.actor ? `${log.actor.name} (${log.actor.email})` : 'System / Public Action'}.`}
    >
        {#snippet actions()}
            {#if log.entity_url}
                <Link href={log.entity_url}>
                    <Button>
                        <span>Inspect Target Record</span>
                        <ExternalLink class="size-3.5" />
                    </Button>
                </Link>
            {/if}
            <Link href={index()}>
                <Button variant="outline">Back to Audit Logs</Button>
            </Link>
        {/snippet}
    </PageHeader>

    <!-- Metadata Strip -->
    <div class="tr-panel grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-border overflow-clip">
        <div class="p-4 sm:p-5 space-y-1">
            <div class="text-xs font-medium text-muted-foreground">Action</div>
            <div><ThreatBadge variant="system" size="sm">{log.action}</ThreatBadge></div>
        </div>
        <div class="p-4 sm:p-5 space-y-1">
            <div class="text-xs font-medium text-muted-foreground">Actor</div>
            <div class="text-sm font-medium text-foreground">
                {log.actor ? log.actor.name : 'System / Guest'}
            </div>
            {#if log.actor}
                <div class="font-mono text-xs text-muted-foreground">{log.actor.email}</div>
            {/if}
        </div>
        <div class="p-4 sm:p-5 space-y-1">
            <div class="text-xs font-medium text-muted-foreground">Target Entity</div>
            <div class="font-mono text-sm text-foreground">
                {log.entity_type ?? '—'}{log.entity_id ? ` #${log.entity_id}` : ''}
            </div>
        </div>
        <div class="p-4 sm:p-5 space-y-1 min-w-0">
            <div class="text-xs font-medium text-muted-foreground">Network Context</div>
            <div class="font-mono text-xs text-foreground">{log.ip_address ?? 'No IP recorded'}</div>
            <div class="truncate font-mono text-[11px] text-muted-foreground" title={log.user_agent ?? ''}>
                {log.user_agent ?? 'No User-Agent'}
            </div>
        </div>
    </div>

    <!-- Field-by-Field Diff Table -->
    <section class="tr-panel overflow-clip">
        <div class="border-b border-border px-5 py-3.5">
            <h2 class="text-sm font-semibold text-foreground">Field-Level State Comparison</h2>
        </div>

        {#if diffRows.length === 0}
            <div class="p-6 text-sm text-muted-foreground">No before/after field attributes recorded for this event.</div>
        {:else}
            <ResponsiveTable label="Audit Field Diff">
                <table>
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th>Before (Old Value)</th>
                            <th>After (New Value)</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each diffRows as row (row.key)}
                            <tr class={row.changed ? 'bg-[var(--tr-row-hover)]' : ''}>
                                <td data-label="Field" class="font-mono text-xs font-semibold text-foreground">
                                    {row.key}
                                </td>
                                <td data-label="Before" class="font-mono text-xs text-[var(--tr-signal-critical)] break-all">
                                    {row.before ?? '—'}
                                </td>
                                <td data-label="After" class="font-mono text-xs text-[var(--tr-signal-safe)] break-all">
                                    {row.after ?? '—'}
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>
        {/if}
    </section>

    <!-- Raw JSONB Payloads -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <section class="tr-panel p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-foreground">Raw Old Values (JSONB)</h2>
                <Button variant="ghost" size="sm" onclick={() => copyJson('Old values', log.old_values)}>
                    <Copy class="size-3.5" />
                    <span>Copy</span>
                </Button>
            </div>
            <pre class="max-h-80 overflow-auto rounded-lg border border-border bg-[var(--tr-input-bg)] p-3.5 font-mono text-xs text-foreground">{formatJson(log.old_values)}</pre>
        </section>

        <section class="tr-panel p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-foreground">Raw New Values (JSONB)</h2>
                <Button variant="ghost" size="sm" onclick={() => copyJson('New values', log.new_values)}>
                    <Copy class="size-3.5" />
                    <span>Copy</span>
                </Button>
            </div>
            <pre class="max-h-80 overflow-auto rounded-lg border border-border bg-[var(--tr-input-bg)] p-3.5 font-mono text-xs text-foreground">{formatJson(log.new_values)}</pre>
        </section>
    </div>
</div>
