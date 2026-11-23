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
    import ThreatBadge from "@/components/threatradar/ThreatBadge.svelte";
    import { Button } from "@/components/ui/button";
    import {
        Card,
        CardContent,
        CardHeader,
        CardTitle,
    } from "@/components/ui/card";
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

<div class="details-shell">
    <!-- Top Header -->
    <div class="details-header">
        <div class="header-main">
            <div class="event-number-row">
                <span class="event-id">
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
                        class="scan-badge-link"
                    >
                        <ThreatBadge variant="active" size="sm">
                            Scan: {event.url_scan.scan_number}
                        </ThreatBadge>
                    </Link>
                {/if}
            </div>
            <h1 class="details-title">{formatLabel(event.event_type)}</h1>
            <p class="details-subtitle">
                Occurred {formatDate(event.occurred_at)} · Received {formatDate(
                    event.received_at,
                )}
            </p>
        </div>

        <div class="header-actions">
            <Link href={index()}>
                <Button variant="outline" class="btn-back"
                    >Back to Events</Button
                >
            </Link>
        </div>
    </div>

    <div class="details-grid">
        <!-- Left Main Column: Read-Only Structured Raw Payload & Linked Findings -->
        <div class="main-col">
            <Card class="detail-card">
                <CardHeader>
                    <div class="payload-header">
                        <div>
                            <CardTitle>Raw Event Payload (Read-Only)</CardTitle>
                            <p class="payload-sub">
                                Immutable JSONB telemetry preserved separately
                                from normalized findings
                            </p>
                        </div>
                        <div class="payload-controls">
                            <div class="mode-toggle">
                                <button
                                    type="button"
                                    class="mode-btn"
                                    class:active={viewMode === "structured"}
                                    onclick={() => (viewMode = "structured")}
                                >
                                    Structured
                                </button>
                                <button
                                    type="button"
                                    class="mode-btn"
                                    class:active={viewMode === "json"}
                                    onclick={() => (viewMode = "json")}
                                >
                                    Raw JSON
                                </button>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                onclick={copyPayload}
                                class="btn-copy"
                            >
                                Copy JSON
                            </Button>
                        </div>
                    </div>
                </CardHeader>
                <CardContent>
                    {#if viewMode === "structured" && payloadEntries.length > 0}
                        <div class="structured-grid">
                            {#each payloadEntries as [key, val] (key)}
                                <div class="kv-row">
                                    <span class="kv-key">{key}</span>
                                    <span class="kv-val"
                                        >{formatPayloadValue(val)}</span
                                    >
                                </div>
                            {/each}
                        </div>
                    {:else}
                        <pre class="json-block"><code>{prettyJson}</code></pre>
                    {/if}
                </CardContent>
            </Card>

            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>
                        Linked Threat Findings ({event.findings?.length ?? 0})
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    {#if event.findings && event.findings.length > 0}
                        <div class="findings-list">
                            {#each event.findings as f (f.id)}
                                <div class="finding-item">
                                    <div class="finding-left">
                                        <span class="finding-num"
                                            >{f.finding_number}</span
                                        >
                                        <div>
                                            <div class="finding-title">
                                                {f.title}
                                            </div>
                                            <div class="finding-meta">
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
                                    <div class="finding-right">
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
                                                class="btn-view"
                                            >
                                                Open
                                            </Button>
                                        </Link>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {:else}
                        <div class="empty-inline">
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
                </CardContent>
            </Card>
        </div>

        <!-- Right Metadata Sidebar -->
        <div class="side-col">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Event Source &amp; Provenance</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-label">Event Source</span>
                            <span class="info-value">
                                {event.event_source?.name ??
                                    "Manual / Internal"}
                            </span>
                        </div>
                        {#if event.event_source}
                            <div class="info-row">
                                <span class="info-label">Source Type</span>
                                <span class="info-value capitalize">
                                    {formatLabel(
                                        event.event_source.source_type,
                                    )}
                                </span>
                            </div>
                        {/if}
                        <div class="info-row">
                            <span class="info-label">External Event ID</span>
                            <span class="info-value mono">
                                {event.external_event_id || "—"}
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Event Type</span>
                            <span class="info-value"
                                >{formatLabel(event.event_type)}</span
                            >
                        </div>
                        <div class="info-row">
                            <span class="info-label">Creator</span>
                            <span class="info-value">
                                {event.creator?.name ?? "Automated Ingestion"}
                            </span>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Timestamps</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-label">Occurred At</span>
                            <span class="info-value"
                                >{formatDate(event.occurred_at)}</span
                            >
                        </div>
                        <div class="info-row">
                            <span class="info-label">Received At</span>
                            <span class="info-value"
                                >{formatDate(event.received_at)}</span
                            >
                        </div>
                        <div class="info-row">
                            <span class="info-label">Stored Created</span>
                            <span class="info-value"
                                >{formatDate(event.created_at)}</span
                            >
                        </div>
                        <div class="info-row">
                            <span class="info-label">Stored Updated</span>
                            <span class="info-value"
                                >{formatDate(event.updated_at)}</span
                            >
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</div>

<style>
    .details-shell {
        width: 100%;
        max-width: 1380px;
        margin: 0 auto;
        padding: 1.5rem 1.5rem 3rem;
    }

    .details-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 1.25rem;
    }

    .event-number-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }

    .event-id {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas,
            monospace;
        font-size: 14px;
        font-weight: 700;
        color: #38bdf8;
    }

    .details-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #f4f6fb;
        margin-bottom: 0.25rem;
    }

    .details-subtitle {
        font-size: 13.5px;
        color: #98a2b3;
    }

    .header-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    :global(.btn-back) {
        border-color: rgba(255, 255, 255, 0.14);
        color: #f4f6fb;
        background: rgba(255, 255, 255, 0.04);
    }

    :global(.btn-create-finding) {
        background: #38bdf8;
        color: #031525;
        font-weight: 600;
        border-radius: 999px;
        padding: 10px 20px;
        box-shadow: 0 10px 30px -8px rgba(56, 189, 248, 0.5);
    }

    .details-grid {
        display: grid;
        grid-template-columns: 1.6fr 1fr;
        gap: 20px;
        align-items: start;
    }

    .main-col,
    .side-col {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    :global(.detail-card) {
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
    }

    .payload-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .payload-sub {
        font-size: 12.5px;
        color: #98a2b3;
        margin-top: 4px;
    }

    .payload-controls {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .mode-toggle {
        display: inline-flex;
        padding: 3px;
        border-radius: 10px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .mode-btn {
        padding: 5px 11px;
        font-size: 12px;
        font-weight: 600;
        border-radius: 7px;
        color: #98a2b3;
        background: transparent;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
    }

    .mode-btn.active {
        background: rgba(56, 189, 248, 0.14);
        color: #38bdf8;
    }

    :global(.btn-copy) {
        border-color: rgba(150, 175, 230, 0.2);
        color: #98a2b3;
    }

    .structured-grid {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .kv-row {
        display: grid;
        grid-template-columns: 180px 1fr;
        gap: 12px;
        padding: 10px 12px;
        border-radius: 10px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.06);
        font-size: 13px;
    }

    .kv-key {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas,
            monospace;
        color: #38bdf8;
        font-weight: 600;
        word-break: break-word;
    }

    .kv-val {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas,
            monospace;
        color: #f4f6fb;
        word-break: break-word;
    }

    .json-block {
        padding: 16px;
        border-radius: 12px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.08);
        color: #f4f6fb;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas,
            monospace;
        font-size: 12.5px;
        line-height: 1.6;
        overflow-x: auto;
    }

    .findings-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .finding-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px;
        border-radius: 12px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .finding-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .finding-num {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas,
            monospace;
        font-size: 12px;
        font-weight: 700;
        color: #38bdf8;
        white-space: nowrap;
    }

    .finding-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #f4f6fb;
    }

    .finding-meta {
        font-size: 12px;
        color: #98a2b3;
        margin-top: 2px;
    }

    .finding-right {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    :global(.btn-view) {
        color: #38bdf8;
    }

    .empty-inline {
        text-align: center;
        padding: 20px 12px;
        font-size: 13.5px;
        color: #98a2b3;
    }

    .info-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .info-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 10px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        font-size: 13.5px;
    }

    .info-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .info-label {
        color: #98a2b3;
    }

    .info-value {
        color: #f4f6fb;
        font-weight: 500;
        text-align: right;
    }

    .info-value.mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas,
            monospace;
        color: #38bdf8;
    }

    :global(.scan-badge-link) {
        text-decoration: none;
    }

    @media (max-width: 960px) {
        .details-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .kv-row {
            grid-template-columns: 1fr;
            gap: 4px;
        }
    }
</style>
