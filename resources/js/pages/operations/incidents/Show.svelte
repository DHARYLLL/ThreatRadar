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
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';
    import { edit } from '@/routes/operations/incidents';
    import { store as storeAction } from '@/routes/operations/incidents/actions';
    import { store as storeAssignment, unassign } from '@/routes/operations/incidents/assignments';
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

    interface UserOption {
        id: number;
        name: string;
        email: string;
    }

    let {
        incident,
        findings = [],
        assignments = [],
        actions = [],
        users = [],
    }: {
        incident: IncidentDetail;
        findings: LinkedFinding[];
        assignments: AssignmentItem[];
        actions: ActionItem[];
        users?: UserOption[];
    } = $props();

    let actionType = $state('investigation');
    let actionDescription = $state('');
    let actionProcessing = $state(false);

    let assignUserId = $state('');
    let assignProcessing = $state(false);

    const actionTypeOptions = [
        { value: 'investigation', label: 'Investigation' },
        { value: 'containment', label: 'Containment' },
        { value: 'eradication', label: 'Eradication' },
        { value: 'recovery', label: 'Recovery' },
        { value: 'communication', label: 'Communication' },
        { value: 'note', label: 'Analyst Note' },
    ];

    function handleLogAction(e: SubmitEvent) {
        e.preventDefault();
        if (!actionDescription.trim() || actionProcessing) return;
        actionProcessing = true;
        router.post(
            storeAction.url(incident.id),
            {
                action_type: actionType,
                description: actionDescription,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    actionDescription = '';
                },
                onFinish: () => {
                    actionProcessing = false;
                },
            }
        );
    }

    function handleAssignResponder(e: SubmitEvent) {
        e.preventDefault();
        if (!assignUserId || assignProcessing) return;
        assignProcessing = true;
        router.post(
            storeAssignment.url(incident.id),
            { user_id: Number(assignUserId) },
            {
                preserveScroll: true,
                onSuccess: () => {
                    assignUserId = '';
                },
                onFinish: () => {
                    assignProcessing = false;
                },
            }
        );
    }

    function handleUnassign(assignmentId: number) {
        router.post(
            unassign.url({ incident: incident.id, assignment: assignmentId }),
            {},
            { preserveScroll: true }
        );
    }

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
                    <form onsubmit={handleLogAction} class="action-composer">
                        <div class="field-group">
                            <Label>Log Response Action</Label>
                            <Select type="single" bind:value={actionType}>
                                <SelectTrigger class="tr-input">
                                    <span>{actionTypeOptions.find((o) => o.value === actionType)?.label ?? actionType}</span>
                                </SelectTrigger>
                                <SelectContent>
                                    {#each actionTypeOptions as opt (opt.value)}
                                        <SelectItem value={opt.value}>{opt.label}</SelectItem>
                                    {/each}
                                </SelectContent>
                            </Select>
                        </div>
                        <Textarea
                            rows={2}
                            placeholder="Document containment, eradication, or investigation step..."
                            value={actionDescription}
                            oninput={(e: Event) => (actionDescription = (e.currentTarget as HTMLTextAreaElement).value)}
                            class="tr-input"
                        />
                        <div>
                            <Button type="submit" size="sm" disabled={actionProcessing || !actionDescription.trim()} class="btn-accent">
                                {actionProcessing ? 'Logging...' : 'Log Action'}
                            </Button>
                        </div>
                    </form>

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
                    {#if users.length > 0}
                        <form onsubmit={handleAssignResponder} class="assign-row">
                            <div class="flex-1">
                                <Select type="single" bind:value={assignUserId}>
                                    <SelectTrigger class="tr-input">
                                        <span>{users.find((u) => String(u.id) === assignUserId)?.name || 'Select responder...'}</span>
                                    </SelectTrigger>
                                    <SelectContent>
                                        {#each users as u (u.id)}
                                            <SelectItem value={String(u.id)}>{u.name}</SelectItem>
                                        {/each}
                                    </SelectContent>
                                </Select>
                            </div>
                            <Button type="submit" size="sm" disabled={assignProcessing || !assignUserId} class="btn-accent">
                                Assign
                            </Button>
                        </form>
                    {/if}

                    {#if assignments.length > 0}
                        <div class="list-stack">
                            {#each assignments as a (a.id)}
                                <div class="assign-item">
                                    <div class="assign-top">
                                        <span class="item-title">{a.responder_name}</span>
                                        <div class="assign-actions">
                                            <ThreatBadge variant={a.unassigned_at ? 'default' : 'active'} size="sm">
                                                {a.unassigned_at ? 'Ended' : 'Active'}
                                            </ThreatBadge>
                                            {#if !a.unassigned_at}
                                                <Button variant="ghost" size="sm" class="btn-end-assign" onclick={() => handleUnassign(a.id)}>
                                                    End
                                                </Button>
                                            {/if}
                                        </div>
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
        gap: 12px;
    }

    :global(.btn-back) {
        border-color: rgba(255, 255, 255, 0.14);
        color: #f4f6fb;
        background: rgba(255, 255, 255, 0.04);
    }

    :global(.btn-edit) {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: #38bdf8;
        color: #031525;
        font-weight: 600;
        padding: 0.5rem 1rem;
        border-radius: 8px;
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

    .description-text {
        font-size: 14.5px;
        line-height: 1.65;
        color: #f4f6fb;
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
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.08);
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
        color: #38bdf8;
    }

    .item-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #f4f6fb;
    }

    .item-meta,
    .tl-actor,
    .tl-date {
        font-size: 12px;
        color: #6b7280;
        margin-top: 2px;
    }

    .item-right {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    :global(.btn-view) {
        color: #38bdf8;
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
        color: #f4f6fb;
        line-height: 1.5;
    }

    .empty-note {
        text-align: center;
        padding: 18px 0;
        font-size: 13px;
        color: #98a2b3;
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
    }

    .action-composer {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-bottom: 18px;
        padding: 14px;
        border-radius: 10px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .field-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .assign-row {
        display: flex;
        gap: 8px;
        margin-bottom: 14px;
    }

    .assign-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    :global(.btn-accent) {
        background: #38bdf8;
        color: #04060f;
        font-weight: 600;
    }

    :global(.btn-end-assign) {
        color: #fca5a5;
        height: 24px;
        padding: 0 8px;
    }

    @media (max-width: 960px) {
        .details-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
