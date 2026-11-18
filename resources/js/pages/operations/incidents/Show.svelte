<script module lang="ts">
    import { index, show } from '@/routes/operations/incidents';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Operations',
                href: index(),
            },
            {
                title: 'Incidents',
                href: index(),
            },
            {
                title: 'Incident Details',
                href: show(0),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
    import { edit } from '@/routes/operations/incidents';
    import { show as showFinding } from '@/routes/threats/findings';

    interface IncidentDetail {
        id: number;
        incident_number: string;
        title: string;
        description: string;
        severity: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        detected_at: string | null;
        resolved_at: string | null;
        closed_at: string | null;
        created_at: string;
        updated_at: string;
        creator_name: string | null;
    }

    interface LinkedFinding {
        id: number;
        finding_number: string;
        title: string;
        severity: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        category_name: string | null;
        linked_at: string | null;
    }

    interface AssignmentItem {
        id: number;
        responder_name: string;
        responder_email: string;
        assigned_by_name: string | null;
        assigned_at: string;
        unassigned_at: string | null;
    }

    interface ActionItem {
        id: number;
        action_type: string;
        description: string;
        created_at: string;
        actor_name: string | null;
    }

    let {
        incident,
        findings = [],
        assignments = [],
        actions = [],
    }: {
        incident: IncidentDetail;
        findings: LinkedFinding[];
        assignments: AssignmentItem[];
        actions: ActionItem[];
    } = $props();

    function formatStatus(val: string): string {
        return val.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function formatDate(iso: string | null): string {
        if (!iso) return '—';
        const d = new Date(iso);
        return Number.isNaN(d.getTime())
            ? iso
            : d.toLocaleString(undefined, {
                  month: 'short',
                  day: 'numeric',
                  year: 'numeric',
                  hour: '2-digit',
                  minute: '2-digit',
              });
    }
</script>

<AppHead title={`${incident.incident_number} · ${incident.title}`} />

<div class="details-shell">
    <div class="details-header">
        <div>
            <div class="top-row">
                <span class="inc-num">{incident.incident_number}</span>
                <ThreatBadge variant={incident.severity} size="sm">{incident.severity}</ThreatBadge>
                <ThreatBadge variant="system" size="sm">{formatStatus(incident.status)}</ThreatBadge>
            </div>
            <h1 class="details-title">{incident.title}</h1>
            <p class="details-subtitle">
                Detected {formatDate(incident.detected_at)} · Created by {incident.creator_name ?? 'System'}
            </p>
        </div>
        <div class="header-actions">
            <Link href={index()}>
                <Button variant="outline" class="btn-back">Back to Incidents</Button>
            </Link>
            <Link href={edit(incident.id)}>
                <Button class="btn-edit">Edit Incident</Button>
            </Link>
        </div>
    </div>

    <div class="details-grid">
        <div class="main-col">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Incident Summary</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="description-text">{incident.description}</p>
                </CardContent>
            </Card>

            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Linked Threat Findings ({findings.length})</CardTitle>
                </CardHeader>
                <CardContent>
                    {#if findings.length > 0}
                        <div class="list-stack">
                            {#each findings as f (f.id)}
                                <div class="list-item">
                                    <div class="item-left">
                                        <span class="finding-num">{f.finding_number}</span>
                                        <div>
                                            <div class="item-title">{f.title}</div>
                                            <div class="item-meta">
                                                {f.category_name ? formatStatus(f.category_name) : 'Uncategorized'} · {formatStatus(f.status)}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="item-right">
                                        <ThreatBadge variant={f.severity} size="sm">{f.severity}</ThreatBadge>
                                        <Link href={showFinding(f.id)}>
                                            <Button variant="ghost" size="sm" class="btn-view">Open</Button>
                                        </Link>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {:else}
                        <p class="empty-note">No findings linked to this incident yet.</p>
                    {/if}
                </CardContent>
            </Card>

            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Response Action Timeline ({actions.length})</CardTitle>
                </CardHeader>
                <CardContent>
                    {#if actions.length > 0}
                        <div class="timeline">
                            {#each actions as act (act.id)}
                                <div class="timeline-item">
                                    <div class="tl-head">
                                        <ThreatBadge variant="active" size="sm">
                                            {formatStatus(act.action_type)}
                                        </ThreatBadge>
                                        <span class="tl-date">{formatDate(act.created_at)}</span>
                                    </div>
                                    <p class="tl-desc">{act.description}</p>
                                    <div class="tl-actor">Actor: {act.actor_name ?? 'System'}</div>
                                </div>
                            {/each}
                        </div>
                    {:else}
                        <p class="empty-note">No response actions logged yet.</p>
                    {/if}
                </CardContent>
            </Card>
        </div>

        <div class="side-col">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Lifecycle &amp; Timestamps</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-label">Status</span>
                            <span class="info-value">{formatStatus(incident.status)}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Detected At</span>
                            <span class="info-value">{formatDate(incident.detected_at)}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Resolved At</span>
                            <span class="info-value">{formatDate(incident.resolved_at)}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Closed At</span>
                            <span class="info-value">{formatDate(incident.closed_at)}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Created</span>
                            <span class="info-value">{formatDate(incident.created_at)}</span>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Responder Assignments ({assignments.length})</CardTitle>
                </CardHeader>
                <CardContent>
                    {#if assignments.length > 0}
                        <div class="list-stack">
                            {#each assignments as a (a.id)}
                                <div class="assign-item">
                                    <div class="assign-top">
                                        <span class="item-title">{a.responder_name}</span>
                                        <ThreatBadge variant={a.unassigned_at ? 'default' : 'active'} size="sm">
                                            {a.unassigned_at ? 'Ended' : 'Active'}
                                        </ThreatBadge>
                                    </div>
                                    <div class="item-meta">
                                        Assigned {formatDate(a.assigned_at)}
                                        {#if a.unassigned_at}
                                            · Ended {formatDate(a.unassigned_at)}
                                        {/if}
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {:else}
                        <p class="empty-note">No responders assigned yet.</p>
                    {/if}
                </CardContent>
            </Card>
        </div>
    </div>
</div>

<style>
    .details-shell {
        max-width: 1280px;
        margin: 0 auto;
        padding: 24px;
    }

    .details-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 28px;
        flex-wrap: wrap;
    }

    .top-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
    }

    .inc-num {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 14px;
        font-weight: 700;
        color: #5df0a8;
    }

    .details-title {
        font-size: 28px;
        font-weight: 800;
        color: #f3f6ff;
        margin-bottom: 6px;
    }

    .details-subtitle {
        font-size: 13.5px;
        color: #9aa6c4;
    }

    .header-actions {
        display: flex;
        gap: 12px;
    }

    :global(.btn-back) {
        border-color: rgba(150, 175, 230, 0.22);
        color: #f3f6ff;
        background: rgba(255, 255, 255, 0.04);
    }

    :global(.btn-edit) {
        background: linear-gradient(180deg, #5df0a8, #2fd38a);
        color: #032018;
        font-weight: 600;
        border-radius: 999px;
        padding: 10px 20px;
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
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        backdrop-filter: blur(14px);
    }

    .description-text {
        font-size: 14.5px;
        line-height: 1.65;
        color: #f3f6ff;
    }

    .list-stack,
    .timeline {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .list-item,
    .assign-item,
    .timeline-item {
        padding: 12px 14px;
        border-radius: 12px;
        background: rgba(6, 10, 24, 0.5);
        border: 1px solid rgba(150, 175, 230, 0.1);
    }

    .list-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .item-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .finding-num {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        font-weight: 700;
        color: #5df0a8;
    }

    .item-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #f3f6ff;
    }

    .item-meta,
    .tl-actor,
    .tl-date {
        font-size: 12px;
        color: #6b7796;
        margin-top: 2px;
    }

    .item-right {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    :global(.btn-view) {
        color: #5df0a8;
    }

    .tl-head,
    .assign-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 6px;
    }

    .tl-desc {
        font-size: 13.5px;
        color: #f3f6ff;
        line-height: 1.5;
    }

    .empty-note {
        text-align: center;
        padding: 18px 0;
        font-size: 13px;
        color: #9aa6c4;
    }

    .info-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .info-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 10px;
        border-bottom: 1px solid rgba(150, 175, 230, 0.08);
        font-size: 13.5px;
    }

    .info-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .info-label {
        color: #9aa6c4;
    }

    .info-value {
        color: #f3f6ff;
        font-weight: 500;
    }

    @media (max-width: 960px) {
        .details-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
