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
                                                class="btn-view"
                                                style="color: #fca5a5;"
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
                <div style="margin-top: 20px;">
                <Card class="detail-card">
                    <CardHeader>
                        <CardTitle>Link Additional Threat Finding</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onsubmit={handleAttachFinding} style="display: flex; flex-direction: column; gap: 12px;">
                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                <Label>Threat Finding</Label>
                                <Select type="single" bind:value={attachFindingId}>
                                    <SelectTrigger style="background: rgba(4, 6, 15, 0.72); border-color: rgba(150, 175, 230, 0.22); color: #f3f6ff;">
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
                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                <Label>Correlation Reason</Label>
                                <Textarea
                                    rows={2}
                                    placeholder="Shared domain, IP, redirect target, or indicator..."
                                    value={attachReason}
                                    oninput={(e: Event) => (attachReason = (e.currentTarget as HTMLTextAreaElement).value)}
                                    style="background: rgba(4, 6, 15, 0.72); border-color: rgba(150, 175, 230, 0.22); color: #f3f6ff;"
                                />
                            </div>
                            <div>
                                <Button type="submit" disabled={attachProcessing || !attachFindingId} style="background: #5df0a8; color: #04060f; font-weight: 600;">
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
            <div style="margin-bottom: 18px;">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Analyst Review Decision</CardTitle>
                </CardHeader>
                <CardContent>
                    <form onsubmit={handleReviewSubmit} style="display: flex; flex-direction: column; gap: 12px;">
                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <Label>Decision / Status</Label>
                            <Select type="single" bind:value={reviewStatus}>
                                <SelectTrigger style="background: rgba(4, 6, 15, 0.72); border-color: rgba(150, 175, 230, 0.22); color: #f3f6ff;">
                                    <span>{statusOptions.find((o) => o.value === reviewStatus)?.label ?? reviewStatus}</span>
                                </SelectTrigger>
                                <SelectContent>
                                    {#each statusOptions as opt (opt.value)}
                                        <SelectItem value={opt.value}>{opt.label}</SelectItem>
                                    {/each}
                                </SelectContent>
                            </Select>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <Label>Analysis / Summary Notes</Label>
                            <Textarea
                                rows={3}
                                value={reviewDescription}
                                oninput={(e: Event) => (reviewDescription = (e.currentTarget as HTMLTextAreaElement).value)}
                                style="background: rgba(4, 6, 15, 0.72); border-color: rgba(150, 175, 230, 0.22); color: #f3f6ff;"
                            />
                        </div>
                        <Button type="submit" disabled={reviewProcessing} style="background: #5df0a8; color: #04060f; font-weight: 600;">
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
        color: #5df0a8;
    }

    .details-title {
        font-size: 28px;
        font-weight: 800;
        color: #f3f6ff;
        margin-bottom: 6px;
    }

    .details-subtitle {
        font-size: 14px;
        color: #9aa6c4;
        max-width: 680px;
    }

    :global(.btn-back) {
        border-color: rgba(150, 175, 230, 0.22);
        color: #f3f6ff;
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
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        backdrop-filter: blur(14px);
    }

    .findings-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .finding-item {
        padding: 14px;
        border-radius: 12px;
        background: rgba(6, 10, 24, 0.5);
        border: 1px solid rgba(150, 175, 230, 0.1);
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
        color: #5df0a8;
    }

    .finding-title {
        font-size: 14px;
        font-weight: 600;
        color: #f3f6ff;
    }

    .finding-badges {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    :global(.btn-view) {
        color: #5df0a8;
    }

    .corr-reason {
        font-size: 13px;
        color: #9aa6c4;
    }

    .finding-meta {
        display: flex;
        justify-content: space-between;
        font-size: 12px;
        color: #6b7796;
    }

    .empty-note {
        text-align: center;
        padding: 24px 0;
        font-size: 13.5px;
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

    .lead-note {
        padding: 14px 16px;
        border-radius: 12px;
        background: rgba(12, 18, 38, 0.45);
        border: 1px solid rgba(150, 175, 230, 0.12);
        font-size: 12.5px;
        line-height: 1.55;
        color: #9aa6c4;
    }

    @media (max-width: 960px) {
        .details-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
