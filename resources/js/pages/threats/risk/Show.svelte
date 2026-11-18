<script module lang="ts">
    import { index, show } from '@/routes/threats/risk';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Management',
                href: index(),
            },
            {
                title: 'Risk Assessments',
                href: index(),
            },
            {
                title: 'Assessment Details',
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
    import { show as showFinding } from '@/routes/threats/findings';

    interface AssessmentDetail {
        id: number;
        finding_id: number;
        finding_number: string;
        finding_title: string;
        asset_name: string | null;
        asset_tag: string | null;
        assessor_name: string | null;
        likelihood: number;
        impact: number;
        asset_criticality: number;
        risk_score: number;
        risk_level: 'critical' | 'high' | 'medium' | 'low';
        justification: string | null;
        assessed_at: string;
    }

    interface HistoryItem {
        id: number;
        likelihood: number;
        impact: number;
        asset_criticality: number;
        risk_score: number;
        risk_level: 'critical' | 'high' | 'medium' | 'low';
        asset_name: string | null;
        assessor_name: string | null;
        assessed_at: string;
    }

    let {
        assessment,
        history = [],
    }: {
        assessment: AssessmentDetail;
        history: HistoryItem[];
    } = $props();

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

<AppHead title={`Risk Assessment · ${assessment.finding_number}`} />

<div class="details-shell">
    <div class="details-header">
        <div>
            <div class="top-row">
                <span class="finding-num">{assessment.finding_number}</span>
                <ThreatBadge variant={assessment.risk_level} size="sm">
                    {assessment.risk_level} ({Number(assessment.risk_score).toFixed(2)})
                </ThreatBadge>
            </div>
            <h1 class="details-title">{assessment.finding_title}</h1>
            <p class="details-subtitle">
                Assessed {formatDate(assessment.assessed_at)} · {assessment.asset_name ?? 'Finding-Level Scope'}
            </p>
        </div>
        <div class="header-actions">
            <Link href={index()}>
                <Button variant="outline" class="btn-back">Back to Assessments</Button>
            </Link>
            <Link href={showFinding(assessment.finding_id)}>
                <Button class="btn-open">Open Finding</Button>
            </Link>
        </div>
    </div>

    <div class="details-grid">
        <div class="main-col">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Score Breakdown &amp; Justification</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="formula-box">
                        <code>
                            R = ({assessment.likelihood} × 0.40 + {assessment.impact} × 0.40 + {assessment.asset_criticality} × 0.20) × 20 = {Number(assessment.risk_score).toFixed(2)}
                        </code>
                    </div>
                    <div class="factors-row">
                        <div class="factor">
                            <span class="f-label">Likelihood</span>
                            <span class="f-val">{assessment.likelihood} / 5</span>
                        </div>
                        <div class="factor">
                            <span class="f-label">Impact</span>
                            <span class="f-val">{assessment.impact} / 5</span>
                        </div>
                        <div class="factor">
                            <span class="f-label">Asset Criticality</span>
                            <span class="f-val">{assessment.asset_criticality} / 5</span>
                        </div>
                    </div>
                    {#if assessment.justification}
                        <p class="justification">{assessment.justification}</p>
                    {/if}
                </CardContent>
            </Card>

            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Historical Assessments for {assessment.finding_number} ({history.length})</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="history-list">
                        {#each history as h (h.id)}
                            <div class="history-item" class:current={h.id === assessment.id}>
                                <div>
                                    <div class="h-top">
                                        <span class="h-score">{Number(h.risk_score).toFixed(2)}</span>
                                        <ThreatBadge variant={h.risk_level} size="sm">{h.risk_level}</ThreatBadge>
                                        <span class="h-factors">L:{h.likelihood} I:{h.impact} A:{h.asset_criticality}</span>
                                    </div>
                                    <div class="h-meta">
                                        {h.asset_name ?? 'Finding-level'} · {h.assessor_name ?? 'Automated'}
                                    </div>
                                </div>
                                <span class="h-date">{formatDate(h.assessed_at)}</span>
                            </div>
                        {/each}
                    </div>
                </CardContent>
            </Card>
        </div>

        <div class="side-col">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Assessment Provenance</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-label">Finding</span>
                            <span class="info-value mono">{assessment.finding_number}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Asset Scope</span>
                            <span class="info-value">{assessment.asset_name ?? 'Finding-Level'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Assessor</span>
                            <span class="info-value">{assessment.assessor_name ?? 'Automated'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Assessed At</span>
                            <span class="info-value">{formatDate(assessment.assessed_at)}</span>
                        </div>
                    </div>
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

    .finding-num {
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

    :global(.btn-open) {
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

    .main-col {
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

    .formula-box {
        padding: 12px 14px;
        border-radius: 10px;
        background: rgba(6, 10, 24, 0.7);
        border: 1px solid rgba(150, 175, 230, 0.14);
        font-size: 13px;
        color: #5df0a8;
        margin-bottom: 16px;
    }

    .factors-row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }

    .factor {
        padding: 12px;
        border-radius: 10px;
        background: rgba(6, 10, 24, 0.5);
        border: 1px solid rgba(150, 175, 230, 0.08);
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .f-label {
        font-size: 12px;
        color: #9aa6c4;
    }

    .f-val {
        font-size: 18px;
        font-weight: 700;
        color: #f3f6ff;
    }

    .justification {
        font-size: 14px;
        line-height: 1.6;
        color: #9aa6c4;
    }

    .history-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .history-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px;
        border-radius: 12px;
        background: rgba(6, 10, 24, 0.5);
        border: 1px solid rgba(150, 175, 230, 0.08);
    }

    .history-item.current {
        border-color: rgba(93, 240, 168, 0.4);
    }

    .h-top {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .h-score {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 15px;
        font-weight: 700;
        color: #f3f6ff;
    }

    .h-factors {
        font-size: 12px;
        color: #9aa6c4;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }

    .h-meta,
    .h-date {
        font-size: 12px;
        color: #6b7796;
        margin-top: 3px;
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

    .info-value.mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        color: #5df0a8;
    }

    @media (max-width: 960px) {
        .details-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
