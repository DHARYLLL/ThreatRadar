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
    import ThreatBadge from "@/components/threatradar/ThreatBadge.svelte";
    import { Button } from "@/components/ui/button";
    import {
        Card,
        CardContent,
        CardHeader,
        CardTitle,
    } from "@/components/ui/card";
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

<div class="details-shell">
    <div class="details-header">
        <div class="header-content">
            <div class="header-top">
                <span class="finding-number">{finding.finding_number}</span>
                <div class="header-badges">
                    <ThreatBadge variant={finding.severity}
                        >{finding.severity}</ThreatBadge
                    >
                    <span class="status-badge"
                        >{formatStatus(finding.status)}</span
                    >
                    {#if finding.url_scan}
                        <Link
                            href={showScan({ scan: finding.url_scan.id })}
                            class="status-badge scan-link-badge"
                        >
                            Source Scan: {finding.url_scan.scan_number}
                        </Link>
                    {/if}
                </div>
            </div>
            <h1 class="finding-title">{finding.title}</h1>
            <div class="finding-meta">
                <span>
                    <svg
                        class="meta-icon"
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
                <span>
                    <svg
                        class="meta-icon"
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
            <div class="header-actions">
                <Link href={edit(finding.id)}>
                    <Button variant="outline">Edit Finding</Button>
                </Link>
                <Button variant="destructive" onclick={handleDelete}
                    >Delete</Button
                >
            </div>
        {/if}
    </div>

    <div class="details-grid">
        <div class="main-content">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Description</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="description-text">{finding.description}</p>
                </CardContent>
            </Card>

            {#if finding.security_event}
                <Card class="detail-card">
                    <CardHeader>
                        <CardTitle>Related Security Event</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="event-info">
                            <div class="info-row">
                                <span class="info-label">Event Type</span>
                                <span class="info-value"
                                    >{finding.security_event.event_type}</span
                                >
                            </div>
                            <div class="info-row">
                                <span class="info-label">Source</span>
                                <span class="info-value">
                                    {finding.security_event.event_source
                                        ?.name || "Unknown"}
                                </span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Occurred</span>
                                <span class="info-value">
                                    {formatDate(
                                        finding.security_event.occurred_at,
                                    )}
                                </span>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            {/if}

            {#if finding.assets.length > 0}
                <Card class="detail-card">
                    <CardHeader>
                        <CardTitle
                            >Affected Assets ({finding.assets
                                .length})</CardTitle
                        >
                    </CardHeader>
                    <CardContent>
                        <div class="asset-list">
                            {#each finding.assets as asset}
                                <div class="asset-item">
                                    <div class="asset-info">
                                        <span class="asset-name"
                                            >{asset.name}</span
                                        >
                                        {#if asset.asset_tag}
                                            <span class="asset-tag"
                                                >{asset.asset_tag}</span
                                            >
                                        {/if}
                                    </div>
                                </div>
                            {/each}
                        </div>
                    </CardContent>
                </Card>
            {/if}

            {#if finding.correlation_groups.length > 0}
                <Card class="detail-card">
                    <CardHeader>
                        <CardTitle
                            >Correlation Groups ({finding.correlation_groups
                                .length})</CardTitle
                        >
                    </CardHeader>
                    <CardContent>
                        <div class="group-list">
                            {#each finding.correlation_groups as group}
                                <div class="group-item">
                                    <div class="group-info">
                                        <span class="group-number"
                                            >{group.group_number}</span
                                        >
                                        <span class="group-name"
                                            >{group.name}</span
                                        >
                                    </div>
                                    <span class="group-status"
                                        >{formatStatus(group.status)}</span
                                    >
                                </div>
                            {/each}
                        </div>
                    </CardContent>
                </Card>
            {/if}

            {#if finding.incidents.length > 0}
                <Card class="detail-card">
                    <CardHeader>
                        <CardTitle
                            >Linked Incidents ({finding.incidents
                                .length})</CardTitle
                        >
                    </CardHeader>
                    <CardContent>
                        <div class="incident-list">
                            {#each finding.incidents as incident}
                                <div class="incident-item">
                                    <div class="incident-info">
                                        <span class="incident-number"
                                            >{incident.incident_number}</span
                                        >
                                        <span class="incident-title"
                                            >{incident.title}</span
                                        >
                                    </div>
                                    <div class="incident-meta">
                                        <ThreatBadge
                                            variant={incident.severity}
                                            size="sm"
                                        >
                                            {incident.severity}
                                        </ThreatBadge>
                                        <span class="incident-status">
                                            {formatStatus(incident.status)}
                                        </span>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    </CardContent>
                </Card>
            {/if}
        </div>

        <div class="sidebar-content">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Classification</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Category</span>
                            <span class="info-value"
                                >{finding.category?.name || "—"}</span
                            >
                        </div>
                        <div class="info-item">
                            <span class="info-label">Severity</span>
                            <ThreatBadge variant={finding.severity}
                                >{finding.severity}</ThreatBadge
                            >
                        </div>
                        <div class="info-item">
                            <span class="info-label">Status</span>
                            <span class="info-value"
                                >{formatStatus(finding.status)}</span
                            >
                        </div>
                    </div>
                </CardContent>
            </Card>

            {#if latestRiskAssessment}
                <Card class="detail-card risk-card">
                    <CardHeader>
                        <CardTitle>Risk Assessment</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="risk-score">
                            <span class="risk-value"
                                >{latestRiskAssessment.risk_score.toFixed(
                                    2,
                                )}</span
                            >
                            <span class="risk-level"
                                >{latestRiskAssessment.risk_level}</span
                            >
                        </div>
                        <div class="risk-factors">
                            <div class="factor">
                                <span class="factor-label">Likelihood</span>
                                <span class="factor-value"
                                    >{latestRiskAssessment.likelihood}/5</span
                                >
                            </div>
                            <div class="factor">
                                <span class="factor-label">Impact</span>
                                <span class="factor-value"
                                    >{latestRiskAssessment.impact}/5</span
                                >
                            </div>
                        </div>
                        <div class="assessment-meta">
                            <span
                                >Assessed by {latestRiskAssessment.assessor
                                    ?.name || "System"}</span
                            >
                            <span
                                >{formatDate(
                                    latestRiskAssessment.assessed_at,
                                )}</span
                            >
                        </div>
                    </CardContent>
                </Card>
            {/if}

            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Timeline</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="timeline">
                        <div class="timeline-item">
                            <span class="timeline-label">Created</span>
                            <span class="timeline-value"
                                >{formatDate(finding.created_at)}</span
                            >
                        </div>
                        <div class="timeline-item">
                            <span class="timeline-label">Last Updated</span>
                            <span class="timeline-value"
                                >{formatDate(finding.updated_at)}</span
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

    .header-content {
        flex: 1;
    }

    .header-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
    }

    .finding-number {
        font-family: "JetBrains Mono", monospace;
        font-size: 14px;
        font-weight: 600;
        color: #38bdf8;
        background: rgba(56, 189, 248, 0.1);
        border: 1px solid rgba(56, 189, 248, 0.24);
        padding: 4px 12px;
        border-radius: 999px;
    }

    .header-badges {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .status-badge {
        font-size: 13px;
        font-weight: 600;
        color: #98a2b3;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.08);
        padding: 4px 12px;
        border-radius: 999px;
    }

    .finding-title {
        font-size: 24px;
        font-weight: 800;
        color: #f4f6fb;
        margin-bottom: 12px;
        line-height: 1.3;
    }

    .finding-meta {
        display: flex;
        align-items: center;
        gap: 20px;
        font-size: 13px;
        color: #98a2b3;
    }

    .finding-meta span {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .meta-icon {
        width: 16px;
        height: 16px;
    }

    .header-actions {
        display: flex;
        gap: 8px;
    }

    .details-grid {
        display: grid;
        grid-template-columns: 1fr 380px;
        gap: 24px;
        align-items: start;
    }

    .main-content {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .sidebar-content {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    :global(.detail-card) {
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .description-text {
        font-size: 14px;
        line-height: 1.7;
        color: #e0e4f0;
        white-space: pre-wrap;
    }

    .event-info,
    .info-grid {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .info-row,
    .info-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 8px;
    }

    .info-label {
        font-size: 13px;
        color: #98a2b3;
    }

    .info-value {
        font-size: 14px;
        font-weight: 600;
        color: #f4f6fb;
    }

    .asset-list,
    .group-list,
    .incident-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .asset-item,
    .group-item,
    .incident-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 10px;
    }

    .asset-info,
    .group-info,
    .incident-info {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .asset-name,
    .group-name,
    .incident-title {
        font-size: 14px;
        font-weight: 600;
        color: #f4f6fb;
    }

    .asset-tag {
        font-family: "JetBrains Mono", monospace;
        font-size: 12px;
        color: #98a2b3;
    }

    .group-number,
    .incident-number {
        font-family: "JetBrains Mono", monospace;
        font-size: 12px;
        font-weight: 600;
        color: #38bdf8;
    }

    .group-status,
    .incident-status {
        font-size: 12px;
        color: #98a2b3;
    }

    .incident-meta {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .risk-card :global(.card-content) {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .risk-score {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 20px;
        background: rgba(56, 189, 248, 0.1);
        border: 1px solid rgba(56, 189, 248, 0.24);
        border-radius: 12px;
    }

    .risk-value {
        font-size: 36px;
        font-weight: 800;
        background: linear-gradient(180deg, #fff, #38bdf8);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .risk-level {
        font-size: 14px;
        font-weight: 600;
        color: #38bdf8;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .risk-factors {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .factor {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 12px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 8px;
        gap: 4px;
    }

    .factor-label {
        font-size: 12px;
        color: #98a2b3;
    }

    .factor-value {
        font-size: 18px;
        font-weight: 700;
        color: #f4f6fb;
    }

    .assessment-meta {
        display: flex;
        flex-direction: column;
        gap: 2px;
        font-size: 12px;
        color: #98a2b3;
        text-align: center;
    }

    .timeline {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .timeline-item {
        display: flex;
        justify-content: space-between;
        padding: 10px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 8px;
        font-size: 13px;
    }

    .timeline-label {
        color: #98a2b3;
    }

    .timeline-value {
        color: #f4f6fb;
        font-weight: 600;
    }

    :global(.scan-link-badge) {
        color: #38bdf8;
        border-color: rgba(56, 189, 248, 0.35);
        text-decoration: none;
    }

    :global(.scan-link-badge:hover) {
        background: rgba(56, 189, 248, 0.12);
    }

    @media (max-width: 1024px) {
        .details-grid {
            grid-template-columns: 1fr;
        }

        .details-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .header-actions {
            width: 100%;
        }

        .header-actions :global(button) {
            flex: 1;
        }
    }
</style>
