<script module lang="ts">
    import { index, show } from "@/routes/threats/findings";

    export const layout = {
        breadcrumbs: [
            {
                title: "Threat Management",
                href: index(),
            },
            {
                title: "Threat Findings",
                href: index(),
            },
            {
                title: "Finding Details",
                href: show(0),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import AppHead from "@/components/AppHead.svelte";
    import BentoTile from "@/components/threatradar/BentoTile.svelte";
    import ThreatBadge from "@/components/threatradar/ThreatBadge.svelte";
    import { Button } from "@/components/ui/button";
    import { can } from "@/lib/permissions";
    import { edit } from "@/routes/threats/findings";
    import { show as showScan } from "@/routes/scans";

    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    interface Finding {
        id: number;
        finding_number: string;
        url_scan_id?: number | null;
        url_scan?: {
            id: number;
            scan_number: string;
            normalized_url: string;
            verdict: string;
            risk_score: number | null;
        } | null;
        title: string;
        description: string;
        severity: "critical" | "high" | "medium" | "low";
        status: string;
        detected_at: string | null;
        created_at: string;
        updated_at: string;
        category: {
            id: number;
            name: string;
            description: string | null;
        } | null;
        security_event: {
            id: number;
            event_type: string;
            occurred_at: string | null;
            event_source: {
                name: string;
            } | null;
        } | null;
        creator: {
            id: number;
            name: string;
            email: string;
        } | null;
        assets: Array<{
            id: number;
            name: string;
            asset_tag: string | null;
        }>;
        risk_assessments: Array<{
            id: number;
            risk_score: number;
            risk_level: string;
            likelihood: number;
            impact: number;
            assessed_at: string;
            assessor: {
                name: string;
            } | null;
        }>;
        correlation_groups: Array<{
            id: number;
            group_number: string;
            name: string;
            status: string;
        }>;
        incidents: Array<{
            id: number;
            incident_number: string;
            title: string;
            status: string;
            severity: "critical" | "high" | "medium" | "low";
        }>;
    }

    let { finding }: { finding: Finding } = $props();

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
              });
    }

    function formatStatus(status: string): string {
        return status
            .replace("_", " ")
            .replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function handleDelete() {
        if (
            confirm(
                "Are you sure you want to delete this finding? This action cannot be undone.",
            )
        ) {
            router.delete(`/threats/findings/${finding.id}`, {
                onSuccess: () => router.visit(index()),
            });
        }
    }

    const latestRiskAssessment = $derived(
        finding.risk_assessments.length > 0
            ? finding.risk_assessments[0]
            : null,
    );
</script>

<AppHead title={`${finding.finding_number} - ${finding.title}`} />

<div class="tr-page">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-border pb-5">
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-semibold text-primary">{finding.finding_number}</span>
                <ThreatBadge variant={finding.severity} size="sm">{finding.severity}</ThreatBadge>
                <span class="rounded-md border border-border bg-muted px-2 py-0.5 font-mono text-[11px] uppercase text-muted-foreground">
                    {formatStatus(finding.status)}
                </span>
                {#if finding.url_scan}
                    <Link
                        href={showScan({ scan: finding.url_scan.id })}
                        class="rounded-md border border-primary/30 bg-primary/10 px-2 py-0.5 font-mono text-[11px] text-primary transition-colors hover:bg-primary/15"
                    >
                        Source Scan: {finding.url_scan.scan_number}
                    </Link>
                {/if}
            </div>
            <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-foreground">{finding.title}</h1>
            <div class="flex flex-wrap items-center gap-4 text-xs text-muted-foreground tr-tabular">
                <span class="inline-flex items-center gap-1.5">
                    <svg
                        class="size-3.5 shrink-0"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                    >
                        <path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path
                            d="M22 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"
                        />
                    </svg>
                    {finding.creator?.name || "System"}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <svg
                        class="size-3.5 shrink-0"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                    >
                        <rect
                            x="3"
                            y="4"
                            width="18"
                            height="18"
                            rx="2"
                            ry="2"
                        />
                        <line x1="16" y1="2" x2="16" y2="6" />
                        <line x1="8" y1="2" x2="8" y2="6" />
                        <line x1="3" y1="10" x2="21" y2="10" />
                    </svg>
                    Detected {formatDate(finding.detected_at)}
                </span>
            </div>
        </div>
        {#if can(userPermissions, "threats.manage")}
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <Link href={edit(finding.id)}>
                    <Button variant="outline" size="sm">Edit Finding</Button>
                </Link>
                <Button variant="destructive" size="sm" onclick={handleDelete}>Delete</Button>
            </div>
        {/if}
    </div>

    <div class="tr-bento items-start">
        <div class="col-span-12 lg:col-span-8 space-y-4">
            <BentoTile title="Description">
                <p class="text-sm leading-relaxed text-foreground whitespace-pre-wrap">{finding.description}</p>
            </BentoTile>

            {#if finding.security_event}
                <BentoTile title="Related Security Event" bodyClass="p-0">
                    <dl class="divide-y divide-border text-sm">
                        <div class="flex justify-between gap-4 px-5 py-3">
                            <dt class="text-muted-foreground">Event Type</dt>
                            <dd class="font-medium text-foreground text-right">{finding.security_event.event_type}</dd>
                        </div>
                        <div class="flex justify-between gap-4 px-5 py-3">
                            <dt class="text-muted-foreground">Source</dt>
                            <dd class="font-medium text-foreground text-right">
                                {finding.security_event.event_source?.name || "Unknown"}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4 px-5 py-3">
                            <dt class="text-muted-foreground">Occurred</dt>
                            <dd class="font-mono text-xs text-foreground text-right tr-tabular">
                                {formatDate(finding.security_event.occurred_at)}
                            </dd>
                        </div>
                    </dl>
                </BentoTile>
            {/if}

            {#if finding.assets.length > 0}
                <BentoTile title={`Affected Assets (${finding.assets.length})`} bodyClass="p-0">
                    <div class="divide-y divide-border">
                        {#each finding.assets as asset}
                            <div class="flex items-center justify-between gap-3 px-5 py-3">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="text-sm font-medium text-foreground truncate">{asset.name}</div>
                                    {#if asset.asset_tag}
                                        <div class="font-mono text-xs text-muted-foreground">{asset.asset_tag}</div>
                                    {/if}
                                </div>
                            </div>
                        {/each}
                    </div>
                </BentoTile>
            {/if}

            {#if finding.correlation_groups.length > 0}
                <BentoTile title={`Correlation Groups (${finding.correlation_groups.length})`} bodyClass="p-0">
                    <div class="divide-y divide-border">
                        {#each finding.correlation_groups as group}
                            <div class="flex items-center justify-between gap-3 px-5 py-3">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="font-mono text-xs font-semibold text-primary">{group.group_number}</div>
                                    <div class="text-sm font-medium text-foreground truncate">{group.name}</div>
                                </div>
                                <span class="shrink-0 text-xs font-medium text-muted-foreground">
                                    {formatStatus(group.status)}
                                </span>
                            </div>
                        {/each}
                    </div>
                </BentoTile>
            {/if}

            {#if finding.incidents.length > 0}
                <BentoTile title={`Linked Incidents (${finding.incidents.length})`} bodyClass="p-0">
                    <div class="divide-y divide-border">
                        {#each finding.incidents as incident}
                            <div class="flex items-center justify-between gap-3 px-5 py-3">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="font-mono text-xs font-semibold text-primary">{incident.incident_number}</div>
                                    <div class="text-sm font-medium text-foreground truncate">{incident.title}</div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2.5">
                                    <ThreatBadge variant={incident.severity} size="sm">
                                        {incident.severity}
                                    </ThreatBadge>
                                    <span class="text-xs text-muted-foreground">
                                        {formatStatus(incident.status)}
                                    </span>
                                </div>
                            </div>
                        {/each}
                    </div>
                </BentoTile>
            {/if}
        </div>

        <div class="col-span-12 lg:col-span-4 space-y-4">
            <BentoTile title="Classification" bodyClass="p-0">
                <dl class="divide-y divide-border text-sm">
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Category</dt>
                        <dd class="font-medium text-foreground text-right">{finding.category?.name || "—"}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Severity</dt>
                        <dd><ThreatBadge variant={finding.severity} size="sm">{finding.severity}</ThreatBadge></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Status</dt>
                        <dd class="font-medium text-foreground text-right">{formatStatus(finding.status)}</dd>
                    </div>
                </dl>
            </BentoTile>

            {#if latestRiskAssessment}
                <BentoTile title="Risk Assessment" bodyClass="p-0">
                    <div class="border-b border-border bg-[var(--tr-surface-subtle)] p-5 text-center space-y-1">
                        <div class="tr-kpi-value text-3xl text-primary">
                            {latestRiskAssessment.risk_score.toFixed(2)}
                        </div>
                        <div class="font-mono text-xs font-semibold uppercase tracking-wider text-primary">
                            {latestRiskAssessment.risk_level}
                        </div>
                    </div>
                    <div class="grid grid-cols-2 divide-x divide-border">
                        <div class="p-4 text-center space-y-0.5">
                            <div class="text-xs text-muted-foreground">Likelihood</div>
                            <div class="tr-kpi-value text-lg text-foreground">{latestRiskAssessment.likelihood}/5</div>
                        </div>
                        <div class="p-4 text-center space-y-0.5">
                            <div class="text-xs text-muted-foreground">Impact</div>
                            <div class="tr-kpi-value text-lg text-foreground">{latestRiskAssessment.impact}/5</div>
                        </div>
                    </div>
                    {#snippet footer()}
                        <div class="flex flex-col gap-0.5 text-center text-xs text-muted-foreground tr-tabular">
                            <span>Assessed by {latestRiskAssessment.assessor?.name || "System"}</span>
                            <span>{formatDate(latestRiskAssessment.assessed_at)}</span>
                        </div>
                    {/snippet}
                </BentoTile>
            {/if}

            <BentoTile title="Timeline" bodyClass="p-0">
                <dl class="divide-y divide-border text-sm">
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Created</dt>
                        <dd class="font-mono text-xs text-foreground text-right tr-tabular">
                            {formatDate(finding.created_at)}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Last Updated</dt>
                        <dd class="font-mono text-xs text-foreground text-right tr-tabular">
                            {formatDate(finding.updated_at)}
                        </dd>
                    </div>
                </dl>
            </BentoTile>
        </div>
    </div>
</div>
