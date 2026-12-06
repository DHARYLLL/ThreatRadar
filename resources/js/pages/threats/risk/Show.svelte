<script module lang="ts">
    import { index, show } from "@/routes/threats/risk";

    export const layout = {
        breadcrumbs: [
            {
                title: "Threat Management",
                href: index(),
            },
            {
                title: "Risk Assessments",
                href: index(),
            },
            {
                title: "Assessment Details",
                href: show(0),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from "@inertiajs/svelte";
    import AppHead from "@/components/AppHead.svelte";
    import BentoTile from "@/components/threatradar/BentoTile.svelte";
    import ThreatBadge from "@/components/threatradar/ThreatBadge.svelte";
    import { Button } from "@/components/ui/button";
    import { show as showFinding } from "@/routes/threats/findings";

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
        risk_level: "critical" | "high" | "medium" | "low";
        justification: string | null;
        assessed_at: string;
    }

    interface HistoryItem {
        id: number;
        likelihood: number;
        impact: number;
        asset_criticality: number;
        risk_score: number;
        risk_level: "critical" | "high" | "medium" | "low";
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
</script>

<AppHead title={`Risk Assessment · ${assessment.finding_number}`} />

<div class="tr-page">
    <div
        class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-border pb-5"
    >
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-semibold text-primary">
                    {assessment.finding_number}
                </span>
                <ThreatBadge variant={assessment.risk_level} size="sm">
                    {assessment.risk_level} ({Number(
                        assessment.risk_score,
                    ).toFixed(2)})
                </ThreatBadge>
            </div>
            <h1
                class="text-xl sm:text-2xl font-semibold tracking-tight text-foreground"
            >
                {assessment.finding_title}
            </h1>
            <p class="text-xs text-muted-foreground tr-tabular">
                Assessed {formatDate(assessment.assessed_at)} · {assessment.asset_name ??
                    "Finding-Level Scope"}
            </p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <Link href={index()}>
                <Button variant="outline" size="sm">Back to Assessments</Button>
            </Link>
            <Link href={showFinding(assessment.finding_id)}>
                <Button size="sm">Open Finding</Button>
            </Link>
        </div>
    </div>

    <div class="tr-bento items-start">
        <div class="col-span-12 lg:col-span-8 space-y-4">
            <BentoTile title="Score Breakdown & Justification" bodyClass="p-0">
                <div
                    class="border-b border-border bg-[var(--tr-input-bg)] px-5 py-3 font-mono text-xs text-primary"
                >
                    <code>
                        R = ({assessment.likelihood} × 0.40 + {assessment.impact}
                        × 0.40 + {assessment.asset_criticality} × 0.20) × 20 = {Number(
                            assessment.risk_score,
                        ).toFixed(2)}
                    </code>
                </div>
                <div
                    class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-border"
                >
                    <div class="p-4 space-y-0.5">
                        <div class="text-xs font-medium text-muted-foreground">
                            Likelihood
                        </div>
                        <div class="tr-kpi-value text-xl text-foreground">
                            {assessment.likelihood} / 5
                        </div>
                    </div>
                    <div class="p-4 space-y-0.5">
                        <div class="text-xs font-medium text-muted-foreground">
                            Impact
                        </div>
                        <div class="tr-kpi-value text-xl text-foreground">
                            {assessment.impact} / 5
                        </div>
                    </div>
                    <div class="p-4 space-y-0.5">
                        <div class="text-xs font-medium text-muted-foreground">
                            Asset Criticality
                        </div>
                        <div class="tr-kpi-value text-xl text-foreground">
                            {assessment.asset_criticality} / 5
                        </div>
                    </div>
                </div>
                {#if assessment.justification}
                    <div
                        class="border-t border-border px-5 py-4 text-sm leading-relaxed text-muted-foreground"
                    >
                        {assessment.justification}
                    </div>
                {/if}
            </BentoTile>

            <BentoTile
                title={`Historical Assessments for ${assessment.finding_number} (${history.length})`}
                bodyClass="p-0"
            >
                <div class="divide-y divide-border">
                    {#each history as h (h.id)}
                        <div
                            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between px-5 py-3.5 transition-colors hover:bg-[var(--tr-row-hover)] {h.id ===
                            assessment.id
                                ? 'bg-primary/5 border-l-2 border-l-primary'
                                : ''}"
                        >
                            <div class="space-y-1">
                                <div
                                    class="flex flex-wrap items-center gap-2.5"
                                >
                                    <span
                                        class="font-mono text-sm font-semibold text-foreground tr-tabular"
                                    >
                                        {Number(h.risk_score).toFixed(2)}
                                    </span>
                                    <ThreatBadge
                                        variant={h.risk_level}
                                        size="sm"
                                    >
                                        {h.risk_level}
                                    </ThreatBadge>
                                    <span
                                        class="font-mono text-xs text-muted-foreground tr-tabular"
                                    >
                                        L:{h.likelihood} I:{h.impact} A:{h.asset_criticality}
                                    </span>
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {h.asset_name ?? "Finding-level"} · {h.assessor_name ??
                                        "Automated"}
                                </div>
                            </div>
                            <span
                                class="text-xs text-muted-foreground tr-tabular"
                            >
                                {formatDate(h.assessed_at)}
                            </span>
                        </div>
                    {/each}
                </div>
            </BentoTile>
        </div>

        <div class="col-span-12 lg:col-span-4 space-y-4">
            <BentoTile title="Assessment Provenance" bodyClass="p-0">
                <dl class="divide-y divide-border text-sm">
                    <div
                        class="flex items-center justify-between gap-4 px-5 py-3"
                    >
                        <dt class="text-muted-foreground">Finding</dt>
                        <dd
                            class="font-mono text-xs font-semibold text-primary text-right"
                        >
                            {assessment.finding_number}
                        </dd>
                    </div>
                    <div
                        class="flex items-center justify-between gap-4 px-5 py-3"
                    >
                        <dt class="text-muted-foreground">Asset Scope</dt>
                        <dd class="font-medium text-foreground text-right">
                            {assessment.asset_name ?? "Finding-Level"}
                        </dd>
                    </div>
                    <div
                        class="flex items-center justify-between gap-4 px-5 py-3"
                    >
                        <dt class="text-muted-foreground">Assessor</dt>
                        <dd class="font-medium text-foreground text-right">
                            {assessment.assessor_name ?? "Automated"}
                        </dd>
                    </div>
                    <div
                        class="flex items-center justify-between gap-4 px-5 py-3"
                    >
                        <dt class="text-muted-foreground">Assessed At</dt>
                        <dd
                            class="font-mono text-xs text-foreground text-right tr-tabular"
                        >
                            {formatDate(assessment.assessed_at)}
                        </dd>
                    </div>
                </dl>
            </BentoTile>
        </div>
    </div>
</div>
