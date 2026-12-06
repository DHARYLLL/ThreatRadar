<script module lang="ts">
    import { index, show } from "@/routes/threats/events";

    export const layout = {
        breadcrumbs: [
            {
                title: "Threat Management",
                href: index(),
            },
            {
                title: "Security Events",
                href: index(),
            },
            {
                title: "Event Details",
                href: show(0),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from "@inertiajs/svelte";
    import { toast } from "svelte-sonner";
    import AppHead from "@/components/AppHead.svelte";
    import BentoTile from "@/components/threatradar/BentoTile.svelte";
    import ThreatBadge from "@/components/threatradar/ThreatBadge.svelte";
    import { Button } from "@/components/ui/button";
    import { show as showFinding } from "@/routes/threats/findings";
    import { show as showScan } from "@/routes/scans";

    interface EventSource {
        id: number;
        name: string;
        source_type: string;
        description: string | null;
    }

    interface LinkedFinding {
        id: number;
        finding_number: string;
        title: string;
        severity: "critical" | "high" | "medium" | "low";
        status: string;
        category: { name: string } | null;
    }

    interface SecurityEventDetail {
        id: number;
        url_scan_id?: number | null;
        url_scan?: {
            id: number;
            scan_number: string;
            normalized_url: string;
            verdict: string;
        } | null;
        event_source_id: number | null;
        external_event_id: string | null;
        event_type: string;
        raw_payload: unknown;
        occurred_at: string | null;
        received_at: string | null;
        created_at: string;
        updated_at: string;
        event_source: EventSource | null;
        creator: { name: string; email?: string } | null;
        findings: LinkedFinding[];
    }

    let { event }: { event: SecurityEventDetail } = $props();

    let viewMode = $state<"structured" | "json">("structured");

    const parsedPayload = $derived.by(() => {
        const raw = event.raw_payload;
        if (raw === null || raw === undefined) return null;
        if (typeof raw === "string") {
            try {
                return JSON.parse(raw);
            } catch {
                return { raw };
            }
        }
        return raw;
    });

    const payloadEntries = $derived.by(() => {
        if (
            !parsedPayload ||
            typeof parsedPayload !== "object" ||
            Array.isArray(parsedPayload)
        ) {
            return [];
        }
        return Object.entries(parsedPayload as Record<string, unknown>);
    });

    const prettyJson = $derived(
        parsedPayload !== null ? JSON.stringify(parsedPayload, null, 2) : "{}",
    );

    function formatDate(iso: string | null): string {
        if (!iso) return "—";
        const d = new Date(iso);
        return Number.isNaN(d.getTime())
            ? iso
            : d.toLocaleString(undefined, {
                  month: "short",
                  day: "numeric",
                  year: "numeric",
                  hour: "2-digit",
                  minute: "2-digit",
                  second: "2-digit",
              });
    }

    function formatLabel(val: string): string {
        return val.replace(/_/g, " ").replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function formatPayloadValue(val: unknown): string {
        if (val === null) return "null";
        if (val === undefined) return "—";
        if (typeof val === "object") return JSON.stringify(val);
        return String(val);
    }

    async function copyPayload() {
        try {
            await navigator.clipboard.writeText(prettyJson);
            toast.success("Payload Copied", {
                description: "Raw JSON payload copied to clipboard.",
            });
        } catch {
            toast.error("Copy Failed", {
                description:
                    "Unable to access clipboard in this browser context.",
            });
        }
    }
</script>

<AppHead
    title={event.external_event_id
        ? `Event ${event.external_event_id}`
        : `Event #${event.id}`}
/>

<div class="tr-page">
    <!-- Top Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-border pb-5">
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-semibold text-primary">
                    {event.external_event_id || `EVT-${event.id}`}
                </span>
                <ThreatBadge variant="system" size="sm">
                    {formatLabel(event.event_type)}
                </ThreatBadge>
                {#if event.findings && event.findings.length > 0}
                    <ThreatBadge variant="active" size="sm">
                        {event.findings.length} Finding(s) Linked
                    </ThreatBadge>
                {:else}
                    <ThreatBadge variant="default" size="sm">
                        Unreviewed Raw Event
                    </ThreatBadge>
                {/if}
                {#if event.url_scan}
                    <Link
                        href={showScan({ scan: event.url_scan.id })}
                        class="no-underline"
                    >
                        <ThreatBadge variant="active" size="sm">
                            Scan: {event.url_scan.scan_number}
                        </ThreatBadge>
                    </Link>
                {/if}
            </div>
            <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-foreground">{formatLabel(event.event_type)}</h1>
            <p class="text-xs text-muted-foreground tr-tabular">
                Occurred {formatDate(event.occurred_at)} · Received {formatDate(
                    event.received_at,
                )}
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <Link href={index()}>
                <Button variant="outline" size="sm">Back to Events</Button>
            </Link>
        </div>
    </div>

    <div class="tr-bento items-start">
        <!-- Left Main Column: Read-Only Structured Raw Payload & Linked Findings -->
        <div class="col-span-12 lg:col-span-8 space-y-4">
            <BentoTile
                title="Raw Event Payload (Read-Only)"
                subtitle="Immutable JSONB telemetry preserved separately from normalized findings"
                bodyClass="p-0"
            >
                {#snippet headerAction()}
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex rounded-lg border border-border bg-[var(--tr-surface-subtle)] p-0.5">
                            <button
                                type="button"
                                class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors cursor-pointer {viewMode === 'structured' ? 'bg-primary/15 text-primary' : 'text-muted-foreground hover:text-foreground'}"
                                onclick={() => (viewMode = "structured")}
                            >
                                Structured
                            </button>
                            <button
                                type="button"
                                class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors cursor-pointer {viewMode === 'json' ? 'bg-primary/15 text-primary' : 'text-muted-foreground hover:text-foreground'}"
                                onclick={() => (viewMode = "json")}
                            >
                                Raw JSON
                            </button>
                        </div>
                        <Button
                            variant="outline"
                            size="sm"
                            onclick={copyPayload}
                        >
                            Copy JSON
                        </Button>
                    </div>
                {/snippet}

                {#if viewMode === "structured" && payloadEntries.length > 0}
                    <dl class="divide-y divide-border text-xs">
                        {#each payloadEntries as [key, val] (key)}
                            <div class="grid grid-cols-1 sm:grid-cols-[180px_1fr] gap-1 sm:gap-4 px-5 py-3">
                                <dt class="font-mono font-semibold text-primary break-words">{key}</dt>
                                <dd class="font-mono text-foreground break-words">{formatPayloadValue(val)}</dd>
                            </div>
                        {/each}
                    </dl>
                {:else}
                    <div class="p-5">
                        <pre class="overflow-x-auto rounded-lg border border-border bg-[var(--tr-input-bg)] p-4 font-mono text-xs leading-relaxed text-foreground"><code>{prettyJson}</code></pre>
                    </div>
                {/if}
            </BentoTile>

            <BentoTile
                title={`Linked Threat Findings (${event.findings?.length ?? 0})`}
                bodyClass="p-0"
            >
                {#if event.findings && event.findings.length > 0}
                    <div class="divide-y divide-border">
                        {#each event.findings as f (f.id)}
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-[var(--tr-row-hover)]">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="shrink-0 font-mono text-xs font-semibold text-primary">
                                        {f.finding_number}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="truncate text-sm font-medium text-foreground">
                                            {f.title}
                                        </div>
                                        <div class="text-xs text-muted-foreground">
                                            {f.category
                                                ? formatLabel(
                                                      f.category.name,
                                                  )
                                                : "Uncategorized"} · {formatLabel(
                                                f.status,
                                            )}
                                        </div>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <ThreatBadge
                                        variant={f.severity}
                                        size="sm"
                                    >
                                        {f.severity}
                                    </ThreatBadge>
                                    <Link href={showFinding(f.id)}>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="text-primary hover:text-primary"
                                        >
                                            Open
                                        </Button>
                                    </Link>
                                </div>
                            </div>
                        {/each}
                    </div>
                {:else}
                    <div class="p-6 text-center text-sm text-muted-foreground">
                        <p>
                            No threat findings were triggered by this raw
                            telemetry event.
                        </p>
                        {#if event.url_scan}
                            <Link
                                href={showScan({ scan: event.url_scan.id })}
                            >
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="mt-3"
                                >
                                    Inspect Source Scan ({event.url_scan
                                        .scan_number})
                                </Button>
                            </Link>
                        {/if}
                    </div>
                {/if}
            </BentoTile>
        </div>

        <!-- Right Metadata Sidebar -->
        <div class="col-span-12 lg:col-span-4 space-y-4">
            <BentoTile title="Event Source & Provenance" bodyClass="p-0">
                <dl class="divide-y divide-border text-sm">
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Event Source</dt>
                        <dd class="font-medium text-foreground text-right">
                            {event.event_source?.name ??
                                "Manual / Internal"}
                        </dd>
                    </div>
                    {#if event.event_source}
                        <div class="flex items-center justify-between gap-4 px-5 py-3">
                            <dt class="text-muted-foreground">Source Type</dt>
                            <dd class="font-medium text-foreground text-right capitalize">
                                {formatLabel(
                                    event.event_source.source_type,
                                )}
                            </dd>
                        </div>
                    {/if}
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">External Event ID</dt>
                        <dd class="font-mono text-xs font-semibold text-primary text-right">
                            {event.external_event_id || "—"}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Event Type</dt>
                        <dd class="font-medium text-foreground text-right">
                            {formatLabel(event.event_type)}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Creator</dt>
                        <dd class="font-medium text-foreground text-right">
                            {event.creator?.name ?? "Automated Ingestion"}
                        </dd>
                    </div>
                </dl>
            </BentoTile>

            <BentoTile title="Timestamps" bodyClass="p-0">
                <dl class="divide-y divide-border text-sm">
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Occurred At</dt>
                        <dd class="font-mono text-xs text-foreground text-right tr-tabular">
                            {formatDate(event.occurred_at)}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Received At</dt>
                        <dd class="font-mono text-xs text-foreground text-right tr-tabular">
                            {formatDate(event.received_at)}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Stored Created</dt>
                        <dd class="font-mono text-xs text-foreground text-right tr-tabular">
                            {formatDate(event.created_at)}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Stored Updated</dt>
                        <dd class="font-mono text-xs text-foreground text-right tr-tabular">
                            {formatDate(event.updated_at)}
                        </dd>
                    </div>
                </dl>
            </BentoTile>
        </div>
    </div>
</div>
