<script module lang="ts">
    import { index, show } from '@/routes/threats/correlation';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Management',
                href: index(),
            },
            {
                title: 'Event Correlation',
                href: index(),
            },
            {
                title: 'Group Details',
                href: show(0),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BentoTile from '@/components/threatradar/BentoTile.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';
    import { review } from '@/routes/threats/correlation';
    import { attach, detach } from '@/routes/threats/correlation/findings';
    import { show as showFinding } from '@/routes/threats/findings';

    interface GroupDetail {
        id: number;
        group_number: string;
        name: string;
        description: string | null;
        status: string;
        reviewed_at: string | null;
        created_at: string;
        updated_at: string;
        creator_name: string | null;
        reviewer_name: string | null;
    }

    interface CorrelatedFinding {
        id: number;
        finding_number: string;
        title: string;
        severity: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        detected_at: string | null;
        category_name: string | null;
        correlation_reason: string | null;
        added_at: string | null;
    }

    interface AvailableFinding {
        id: number;
        finding_number: string;
        title: string;
        severity: string;
    }

    let {
        group,
        findings = [],
        availableFindings = [],
    }: {
        group: GroupDetail;
        findings: CorrelatedFinding[];
        availableFindings?: AvailableFinding[];
    } = $props();

    let reviewStatus = $state(group.status);
    let reviewDescription = $state(group.description ?? '');
    let reviewProcessing = $state(false);

    let attachFindingId = $state('');
    let attachReason = $state('');
    let attachProcessing = $state(false);

    const statusOptions = [
        { value: 'proposed', label: 'Proposed' },
        { value: 'under_review', label: 'Under Review' },
        { value: 'confirmed', label: 'Confirmed' },
        { value: 'rejected', label: 'Rejected' },
        { value: 'closed', label: 'Closed' },
    ];

    function handleReviewSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (reviewProcessing) return;
        reviewProcessing = true;
        router.patch(
            review.url(group.id),
            {
                status: reviewStatus,
                description: reviewDescription || null,
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    reviewProcessing = false;
                },
            }
        );
    }

    function handleAttachFinding(e: SubmitEvent) {
        e.preventDefault();
        if (!attachFindingId || attachProcessing) return;
        attachProcessing = true;
        router.post(
            attach.url(group.id),
            {
                finding_id: Number(attachFindingId),
                correlation_reason: attachReason || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    attachFindingId = '';
                    attachReason = '';
                },
                onFinish: () => {
                    attachProcessing = false;
                },
            }
        );
    }

    function handleDetachFinding(findingId: number) {
        router.delete(detach.url({ group: group.id, finding: findingId }), {
            preserveScroll: true,
        });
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

<AppHead title={`${group.group_number} · ${group.name}`} />

<div class="tr-page">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-border pb-5">
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-semibold text-primary">{group.group_number}</span>
                <ThreatBadge variant="system" size="sm">{formatStatus(group.status)}</ThreatBadge>
            </div>
            <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-foreground">{group.name}</h1>
            {#if group.description}
                <p class="max-w-[68ch] text-sm leading-relaxed text-muted-foreground">{group.description}</p>
            {/if}
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <Link href={index()}>
                <Button variant="outline" size="sm">Back to Groups</Button>
            </Link>
        </div>
    </div>

    <div class="tr-bento items-start">
        <div class="col-span-12 lg:col-span-8 space-y-4">
            <BentoTile title={`Correlated Findings (${findings.length})`} bodyClass="p-0">
                {#if findings.length > 0}
                    <div class="divide-y divide-border">
                        {#each findings as f (f.id)}
                            <div class="p-5 space-y-2 transition-colors hover:bg-[var(--tr-row-hover)]">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <span class="shrink-0 font-mono text-xs font-semibold text-primary">{f.finding_number}</span>
                                        <span class="truncate text-sm font-medium text-foreground">{f.title}</span>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <ThreatBadge variant={f.severity} size="sm">{f.severity}</ThreatBadge>
                                        <Link href={showFinding(f.id)}>
                                            <Button variant="ghost" size="sm" class="text-primary hover:text-primary">Open</Button>
                                        </Link>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="text-[var(--tr-signal-critical)] hover:bg-destructive/10 hover:text-[var(--tr-signal-critical)]"
                                            onclick={() => handleDetachFinding(f.id)}
                                        >
                                            Remove
                                        </Button>
                                    </div>
                                </div>
                                {#if f.correlation_reason}
                                    <p class="text-xs leading-relaxed text-muted-foreground">Reason: {f.correlation_reason}</p>
                                {/if}
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground tr-tabular">
                                    <span>{f.category_name ? formatStatus(f.category_name) : 'Uncategorized'} · {formatStatus(f.status)}</span>
                                    <span>Added {formatDate(f.added_at)}</span>
                                </div>
                            </div>
                        {/each}
                    </div>
                {:else}
                    <p class="p-6 text-center text-sm text-muted-foreground">No findings linked to this correlation group yet.</p>
                {/if}
            </BentoTile>

            {#if availableFindings.length > 0}
                <BentoTile title="Link Additional Threat Finding">
                    <form onsubmit={handleAttachFinding} class="space-y-4">
                        <div class="space-y-1.5">
                            <Label class="text-xs font-medium text-muted-foreground">Threat Finding</Label>
                            <Select type="single" bind:value={attachFindingId}>
                                <SelectTrigger class="w-full">
                                    <span class="truncate">
                                        {#if attachFindingId}
                                            {availableFindings.find((af) => String(af.id) === attachFindingId)?.finding_number} · {availableFindings.find((af) => String(af.id) === attachFindingId)?.title}
                                        {:else}
                                            Select finding to correlate...
                                        {/if}
                                    </span>
                                </SelectTrigger>
                                <SelectContent>
                                    {#each availableFindings as af (af.id)}
                                        <SelectItem value={String(af.id)}>{af.finding_number} — {af.title}</SelectItem>
                                    {/each}
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-1.5">
                            <Label class="text-xs font-medium text-muted-foreground">Correlation Reason</Label>
                            <Textarea
                                rows={2}
                                placeholder="Shared domain, IP, redirect target, or indicator..."
                                value={attachReason}
                                oninput={(e: Event) => (attachReason = (e.currentTarget as HTMLTextAreaElement).value)}
                            />
                        </div>
                        <div>
                            <Button type="submit" disabled={attachProcessing || !attachFindingId}>
                                {attachProcessing ? 'Linking...' : 'Link Finding to Group'}
                            </Button>
                        </div>
                    </form>
                </BentoTile>
            {/if}
        </div>

        <div class="col-span-12 lg:col-span-4 space-y-4">
            <BentoTile title="Analyst Review Decision">
                <form onsubmit={handleReviewSubmit} class="space-y-4">
                    <div class="space-y-1.5">
                        <Label class="text-xs font-medium text-muted-foreground">Decision / Status</Label>
                        <Select type="single" bind:value={reviewStatus}>
                            <SelectTrigger class="w-full">
                                <span>{statusOptions.find((o) => o.value === reviewStatus)?.label ?? reviewStatus}</span>
                            </SelectTrigger>
                            <SelectContent>
                                {#each statusOptions as opt (opt.value)}
                                    <SelectItem value={opt.value}>{opt.label}</SelectItem>
                                {/each}
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-1.5">
                        <Label class="text-xs font-medium text-muted-foreground">Analysis / Summary Notes</Label>
                        <Textarea
                            rows={3}
                            value={reviewDescription}
                            oninput={(e: Event) => (reviewDescription = (e.currentTarget as HTMLTextAreaElement).value)}
                        />
                    </div>
                    <Button type="submit" disabled={reviewProcessing} class="w-full">
                        {reviewProcessing ? 'Recording Review...' : 'Save Review Decision'}
                    </Button>
                </form>
            </BentoTile>

            <BentoTile title="Review & Provenance" bodyClass="p-0">
                <dl class="divide-y divide-border text-sm">
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Status</dt>
                        <dd class="font-medium text-foreground text-right">{formatStatus(group.status)}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Created By</dt>
                        <dd class="font-medium text-foreground text-right">{group.creator_name ?? 'System'}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Reviewed By</dt>
                        <dd class="font-medium text-foreground text-right">{group.reviewer_name ?? 'Pending Review'}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Reviewed At</dt>
                        <dd class="font-mono text-xs text-foreground text-right tr-tabular">{formatDate(group.reviewed_at)}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Created At</dt>
                        <dd class="font-mono text-xs text-foreground text-right tr-tabular">{formatDate(group.created_at)}</dd>
                    </div>
                </dl>
            </BentoTile>

            <div class="tr-panel p-4 text-xs leading-relaxed text-muted-foreground">
                A correlation group is an analytical lead for investigation, not proof that linked findings share a single root cause.
            </div>
        </div>
    </div>
</div>
