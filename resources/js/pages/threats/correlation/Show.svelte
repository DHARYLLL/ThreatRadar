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
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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

<div class="details-shell">
    <div class="details-header">
        <div>
            <div class="num-row">
                <span class="group-num">{group.group_number}</span>
                <ThreatBadge variant="system" size="sm">{formatStatus(group.status)}</ThreatBadge>
            </div>
            <h1 class="details-title">{group.name}</h1>
            {#if group.description}
                <p class="details-subtitle">{group.description}</p>
            {/if}
        </div>
        <Link href={index()}>
            <Button variant="outline" class="btn-back">Back to Groups</Button>
        </Link>
    </div>

    <div class="details-grid">
        <div class="main-col">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Correlated Findings ({findings.length})</CardTitle>
                </CardHeader>
                <CardContent>
                    {#if findings.length > 0}
                        <div class="findings-list">
                            {#each findings as f (f.id)}
                                <div class="finding-item">
                                    <div class="finding-top">
                                        <div class="finding-id-wrap">
                                            <span class="finding-num">{f.finding_number}</span>
                                            <span class="finding-title">{f.title}</span>
                                        </div>
                                        <div class="finding-badges">
                                            <ThreatBadge variant={f.severity} size="sm">{f.severity}</ThreatBadge>
                                            <Link href={showFinding(f.id)}>
                                                <Button variant="ghost" size="sm" class="btn-view">Open</Button>
                                            </Link>
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                class="btn-view btn-danger-ghost"
                                                onclick={() => handleDetachFinding(f.id)}
                                            >
                                                Remove
                                            </Button>
                                        </div>
                                    </div>
                                    {#if f.correlation_reason}
                                        <p class="corr-reason">Reason: {f.correlation_reason}</p>
                                    {/if}
                                    <div class="finding-meta">
                                        <span>{f.category_name ? formatStatus(f.category_name) : 'Uncategorized'} · {formatStatus(f.status)}</span>
                                        <span>Added {formatDate(f.added_at)}</span>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {:else}
                        <p class="empty-note">No findings linked to this correlation group yet.</p>
                    {/if}
                </CardContent>
            </Card>
            {#if availableFindings.length > 0}
                <div class="mt-5">
                <Card class="detail-card">
                    <CardHeader>
                        <CardTitle>Link Additional Threat Finding</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onsubmit={handleAttachFinding} class="inline-panel-form">
                            <div class="field-group">
                                <Label>Threat Finding</Label>
                                <Select type="single" bind:value={attachFindingId}>
                                    <SelectTrigger class="tr-input">
                                        <span>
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
                            <div class="field-group">
                                <Label>Correlation Reason</Label>
                                <Textarea
                                    rows={2}
                                    placeholder="Shared domain, IP, redirect target, or indicator..."
                                    value={attachReason}
                                    oninput={(e: Event) => (attachReason = (e.currentTarget as HTMLTextAreaElement).value)}
                                    class="tr-input"
                                />
                            </div>
                            <div>
                                <Button type="submit" disabled={attachProcessing || !attachFindingId} class="btn-accent">
                                    {attachProcessing ? 'Linking...' : 'Link Finding to Group'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
                </div>
            {/if}
        </div>

        <div class="side-col">
            <div class="mb-4">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Analyst Review Decision</CardTitle>
                </CardHeader>
                <CardContent>
                    <form onsubmit={handleReviewSubmit} class="inline-panel-form">
                        <div class="field-group">
                            <Label>Decision / Status</Label>
                            <Select type="single" bind:value={reviewStatus}>
                                <SelectTrigger class="tr-input">
                                    <span>{statusOptions.find((o) => o.value === reviewStatus)?.label ?? reviewStatus}</span>
                                </SelectTrigger>
                                <SelectContent>
                                    {#each statusOptions as opt (opt.value)}
                                        <SelectItem value={opt.value}>{opt.label}</SelectItem>
                                    {/each}
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="field-group">
                            <Label>Analysis / Summary Notes</Label>
                            <Textarea
                                rows={3}
                                value={reviewDescription}
                                oninput={(e: Event) => (reviewDescription = (e.currentTarget as HTMLTextAreaElement).value)}
                                class="tr-input"
                            />
                        </div>
                        <Button type="submit" disabled={reviewProcessing} class="btn-accent">
                            {reviewProcessing ? 'Recording Review...' : 'Save Review Decision'}
                        </Button>
                    </form>
                </CardContent>
            </Card>
            </div>

            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Review &amp; Provenance</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-label">Status</span>
                            <span class="info-value">{formatStatus(group.status)}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Created By</span>
                            <span class="info-value">{group.creator_name ?? 'System'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Reviewed By</span>
                            <span class="info-value">{group.reviewer_name ?? 'Pending Review'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Reviewed At</span>
                            <span class="info-value">{formatDate(group.reviewed_at)}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Created At</span>
                            <span class="info-value">{formatDate(group.created_at)}</span>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="lead-note">
                A correlation group is an analytical lead for investigation, not proof that linked findings share a single root cause.
            </div>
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

    .num-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
    }

    .group-num {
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
        font-size: 14px;
        color: #98a2b3;
        max-width: 680px;
    }

    :global(.btn-back) {
        border-color: rgba(255, 255, 255, 0.14);
        color: #f4f6fb;
        background: rgba(255, 255, 255, 0.04);
    }

    .details-grid {
        display: grid;
        grid-template-columns: 1.6fr 1fr;
        gap: 20px;
        align-items: start;
    }

    .side-col {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    :global(.detail-card) {
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
    }

    .findings-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .finding-item {
        padding: 14px;
        border-radius: 12px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.08);
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .finding-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .finding-id-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .finding-num {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        font-weight: 700;
        color: #38bdf8;
    }

    .finding-title {
        font-size: 14px;
        font-weight: 600;
        color: #f4f6fb;
    }

    .finding-badges {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    :global(.btn-view) {
        color: #38bdf8;
    }

    .corr-reason {
        font-size: 13px;
        color: #98a2b3;
    }

    .finding-meta {
        display: flex;
        justify-content: space-between;
        font-size: 12px;
        color: #6b7280;
    }

    .empty-note {
        text-align: center;
        padding: 24px 0;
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

    .lead-note {
        padding: 14px 16px;
        border-radius: 12px;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        font-size: 12.5px;
        line-height: 1.55;
        color: #98a2b3;
    }

    .inline-panel-form {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .field-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    :global(.btn-accent) {
        background: #38bdf8;
        color: #04060f;
        font-weight: 600;
    }

    :global(.btn-danger-ghost) {
        color: #fca5a5;
    }

    @media (max-width: 960px) {
        .details-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
