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
    import { Link, page, router } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import Pencil from '@lucide/svelte/icons/pencil';
    import AppHead from '@/components/AppHead.svelte';
    import BentoTile from '@/components/threatradar/BentoTile.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';
    import { can } from '@/lib/permissions';
    import { edit } from '@/routes/operations/incidents';
    import { store as storeAction } from '@/routes/operations/incidents/actions';
    import { store as storeAssignment, unassign } from '@/routes/operations/incidents/assignments';
    import { show as showFinding } from '@/routes/threats/findings';

    const userPermissions = $derived(page.props.auth?.permissions ?? []);
    const canManageIncidents = $derived(can(userPermissions, 'incidents.manage'));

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

<div class="tr-page">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-border pb-5">
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-semibold text-primary">{incident.incident_number}</span>
                <ThreatBadge variant={incident.severity} size="sm">{incident.severity}</ThreatBadge>
                <ThreatBadge variant="system" size="sm">{formatStatus(incident.status)}</ThreatBadge>
            </div>
            <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-foreground">
                {incident.title}
            </h1>
            <p class="text-xs text-muted-foreground tr-tabular">
                Detected {formatDate(incident.detected_at)} · Created by {incident.creator_name ?? 'System'}
            </p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <Link href={index()}>
                <Button variant="secondary" size="sm">
                    <ArrowLeft class="size-3.5" />
                    <span>Back to Incidents</span>
                </Button>
            </Link>
            {#if canManageIncidents}
                <Link href={edit(incident.id)}>
                    <Button size="sm">
                        <Pencil class="size-3.5" />
                        <span>Edit Incident</span>
                    </Button>
                </Link>
            {/if}
        </div>
    </div>

    <div class="tr-bento items-start">
        <div class="col-span-12 lg:col-span-8 space-y-4">
            <BentoTile title="Incident Summary" bodyClass="p-5">
                <p class="text-sm leading-relaxed text-foreground">{incident.description}</p>
            </BentoTile>

            <BentoTile title={`Linked Threat Findings (${findings.length})`} bodyClass="p-0">
                {#if findings.length > 0}
                    <div class="divide-y divide-border">
                        {#each findings as f (f.id)}
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-[var(--tr-row-hover)]">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="font-mono text-xs font-semibold text-primary shrink-0">{f.finding_number}</span>
                                    <div class="min-w-0">
                                        <div class="truncate text-sm font-medium text-foreground">{f.title}</div>
                                        <div class="text-xs text-muted-foreground">
                                            {f.category_name ? formatStatus(f.category_name) : 'Uncategorized'} · {formatStatus(f.status)}
                                        </div>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <ThreatBadge variant={f.severity} size="sm">{f.severity}</ThreatBadge>
                                    <Link href={showFinding(f.id)}>
                                        <Button variant="ghost" size="sm" class="text-primary hover:text-primary">Open</Button>
                                    </Link>
                                </div>
                            </div>
                        {/each}
                    </div>
                {:else}
                    <p class="p-6 text-center text-sm text-muted-foreground">No findings linked to this incident yet.</p>
                {/if}
            </BentoTile>

            <BentoTile title={`Response Action Timeline (${actions.length})`} bodyClass="p-0">
                {#if canManageIncidents}
                    <form onsubmit={handleLogAction} class="space-y-3 border-b border-border bg-[var(--tr-surface-subtle)] p-5">
                        <div class="space-y-1.5">
                            <Label class="text-xs font-medium text-muted-foreground">Log Response Action</Label>
                            <Select type="single" bind:value={actionType}>
                                <SelectTrigger class="w-full">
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
                        />
                        <div>
                            <Button type="submit" size="sm" disabled={actionProcessing || !actionDescription.trim()}>
                                {actionProcessing ? 'Logging...' : 'Log Action'}
                            </Button>
                        </div>
                    </form>
                {/if}

                {#if actions.length > 0}
                    <div class="divide-y divide-border">
                        {#each actions as act (act.id)}
                            <div class="px-5 py-4 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <ThreatBadge variant="active" size="sm">
                                        {formatStatus(act.action_type)}
                                    </ThreatBadge>
                                    <span class="text-xs text-muted-foreground tr-tabular">{formatDate(act.created_at)}</span>
                                </div>
                                <p class="text-sm leading-relaxed text-foreground">{act.description}</p>
                                <div class="text-xs text-muted-foreground">Actor: {act.actor_name ?? 'System'}</div>
                            </div>
                        {/each}
                    </div>
                {:else}
                    <p class="p-6 text-center text-sm text-muted-foreground">No response actions logged yet.</p>
                {/if}
            </BentoTile>
        </div>

        <div class="col-span-12 lg:col-span-4 space-y-4">
            <BentoTile title="Lifecycle & Timestamps" bodyClass="p-0">
                <dl class="divide-y divide-border text-sm">
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Status</dt>
                        <dd class="font-medium text-foreground text-right">{formatStatus(incident.status)}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Detected At</dt>
                        <dd class="font-medium text-foreground text-right tr-tabular">{formatDate(incident.detected_at)}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Resolved At</dt>
                        <dd class="font-medium text-foreground text-right tr-tabular">{formatDate(incident.resolved_at)}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Closed At</dt>
                        <dd class="font-medium text-foreground text-right tr-tabular">{formatDate(incident.closed_at)}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Created</dt>
                        <dd class="font-medium text-foreground text-right tr-tabular">{formatDate(incident.created_at)}</dd>
                    </div>
                </dl>
            </BentoTile>

            <BentoTile title={`Responder Assignments (${assignments.length})`} bodyClass="p-0">
                {#if canManageIncidents && users.length > 0}
                    <form onsubmit={handleAssignResponder} class="flex items-center gap-2 border-b border-border bg-[var(--tr-surface-subtle)] p-4">
                        <div class="flex-1 min-w-0">
                            <Select type="single" bind:value={assignUserId}>
                                <SelectTrigger class="w-full">
                                    <span class="truncate">{users.find((u) => String(u.id) === assignUserId)?.name || 'Select responder...'}</span>
                                </SelectTrigger>
                                <SelectContent>
                                    {#each users as u (u.id)}
                                        <SelectItem value={String(u.id)}>{u.name}</SelectItem>
                                    {/each}
                                </SelectContent>
                            </Select>
                        </div>
                        <Button type="submit" size="sm" disabled={assignProcessing || !assignUserId}>
                            Assign
                        </Button>
                    </form>
                {/if}

                {#if assignments.length > 0}
                    <div class="divide-y divide-border">
                        {#each assignments as a (a.id)}
                            <div class="px-5 py-3.5 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-medium text-foreground truncate">{a.responder_name}</span>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <ThreatBadge variant={a.unassigned_at ? 'default' : 'active'} size="sm">
                                            {a.unassigned_at ? 'Ended' : 'Active'}
                                        </ThreatBadge>
                                        {#if canManageIncidents && !a.unassigned_at}
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                class="h-6 px-2 text-xs text-[var(--tr-signal-critical)] hover:text-[var(--tr-signal-critical)]"
                                                onclick={() => handleUnassign(a.id)}
                                            >
                                                End
                                            </Button>
                                        {/if}
                                    </div>
                                </div>
                                <div class="text-xs text-muted-foreground tr-tabular">
                                    Assigned {formatDate(a.assigned_at)}
                                    {#if a.unassigned_at}
                                        · Ended {formatDate(a.unassigned_at)}
                                    {/if}
                                </div>
                            </div>
                        {/each}
                    </div>
                {:else}
                    <p class="p-6 text-center text-sm text-muted-foreground">No responders assigned yet.</p>
                {/if}
            </BentoTile>
        </div>
    </div>
</div>
