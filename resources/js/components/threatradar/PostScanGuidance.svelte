<script lang="ts">
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import BentoTile from '@/components/threatradar/BentoTile.svelte';

    let {
        verdict = 'unknown',
        sslValid = true,
        sslChecked = true,
        virusTotalMalicious = 0,
        virusTotalSuspicious = 0,
    }: {
        verdict?: string;
        sslValid?: boolean;
        sslChecked?: boolean;
        virusTotalMalicious?: number;
        virusTotalSuspicious?: number;
    } = $props();

    const normalizedVerdict = $derived(String(verdict || 'unknown').toLowerCase());

    const guidance = $derived.by(() => {
        if (normalizedVerdict === 'critical' || normalizedVerdict === 'high') {
            return {
                headline: 'Avoid this website',
                badgeLabel: 'Do Not Trust',
                toneColor:
                    normalizedVerdict === 'critical'
                        ? 'var(--tr-signal-critical)'
                        : 'var(--tr-signal-high)',
                icon: 'danger' as const,
                steps: [
                    'Do not open this link, log in, or enter any passwords, personal details, or payment information.',
                    'If you already entered a password or card details, change your password immediately and contact your bank or account provider.',
                    'Delete the message or email where you got this link, and do not forward it to others.',
                ],
            };
        }

        if (normalizedVerdict === 'medium') {
            return {
                headline: 'Be careful with this website',
                badgeLabel: 'Use Caution',
                toneColor: 'var(--tr-signal-medium)',
                icon: 'warning' as const,
                steps: [
                    'Double-check the website address — scam sites often copy real brands with slightly different spellings.',
                    'Avoid entering passwords, banking details, or sensitive personal info unless you are sure you trust the site.',
                    "If this link came from an unexpected text or email, go to the company's official website directly instead.",
                ],
            };
        }

        if (normalizedVerdict === 'low') {
            return {
                headline: 'No major threats found',
                badgeLabel: 'Stay Alert',
                toneColor: '#38BDF8',
                icon: 'safe' as const,
                steps: [
                    'No serious danger was detected, though the site has a few minor safety warnings.',
                    'Only enter personal or payment information if you recognize and trust the website.',
                    'Always check the web address before logging in.',
                ],
            };
        }

        return {
            headline: 'Looks safe to visit',
            badgeLabel: 'Looks Safe',
            toneColor: 'var(--tr-signal-safe)',
            icon: 'safe' as const,
            steps: [
                'No signs of scams or harmful activity were found during this check.',
                'Still stay alert — no automated scan can catch every brand-new or hidden scam.',
                'Make sure you recognize the website before entering passwords or payment details.',
            ],
        };
    });

    const warnings = $derived.by(() => {
        const items: string[] = [];

        if (sslChecked !== false && !sslValid) {
            items.push(
                'This site does not have a secure connection — anything you type may not be protected.',
            );
        }

        if ((virusTotalMalicious ?? 0) > 0 || (virusTotalSuspicious ?? 0) > 0) {
            items.push(
                'Multiple security tools flagged this link as potentially dangerous.',
            );
        }

        return items;
    });
</script>

<BentoTile
    title="What to Do Next"
    subtitle={guidance.headline}
    bodyClass="p-5 space-y-4"
>
    {#snippet headerAction()}
        <span
            class="inline-flex items-center gap-1.5 rounded-full border border-border bg-[var(--tr-surface-subtle)] px-2.5 py-1 text-xs font-semibold"
            style="color: {guidance.toneColor};"
        >
            {#if guidance.icon === 'danger'}
                <ShieldAlert class="size-3.5 shrink-0" />
            {:else if guidance.icon === 'warning'}
                <AlertTriangle class="size-3.5 shrink-0" />
            {:else}
                <ShieldCheck class="size-3.5 shrink-0" />
            {/if}
            <span>{guidance.badgeLabel}</span>
        </span>
    {/snippet}

    <ol class="space-y-2.5">
        {#each guidance.steps as step, index (index)}
            <li class="flex items-start gap-3 text-sm leading-relaxed text-foreground">
                <span
                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border border-border bg-[var(--tr-surface-subtle)] font-mono text-[11px] font-semibold"
                    style="color: {guidance.toneColor};"
                >
                    {index + 1}
                </span>
                <span>{step}</span>
            </li>
        {/each}
    </ol>

    {#if warnings.length > 0}
        <div class="space-y-2 border-t border-border pt-3.5">
            {#each warnings as warning, index (index)}
                <div class="flex items-start gap-2 rounded-lg border border-border bg-[var(--tr-surface-subtle)] px-3.5 py-2.5 text-xs leading-relaxed text-muted-foreground">
                    <AlertTriangle class="mt-0.5 size-3.5 shrink-0 text-[var(--tr-signal-medium)]" />
                    <span>{warning}</span>
                </div>
            {/each}
        </div>
    {/if}
</BentoTile>
