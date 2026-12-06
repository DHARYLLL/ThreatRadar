<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import type { Snippet } from 'svelte';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';
    import { home } from '@/routes';

    let {
        title = '',
        description = '',
        children,
    }: {
        title?: string;
        description?: string;
        children?: Snippet;
    } = $props();
</script>

<div class="relative flex min-h-svh flex-col items-center justify-center bg-background px-4 py-10 text-foreground sm:px-6">
    <div
        aria-hidden="true"
        class="pointer-events-none fixed inset-x-0 top-0 h-80 bg-[radial-gradient(ellipse_60%_55%_at_50%_0%,rgba(2,132,199,0.08),transparent_70%)] dark:bg-[radial-gradient(ellipse_60%_55%_at_50%_0%,rgba(0,102,245,0.16),transparent_70%)]"
    ></div>

    <div class="relative z-10 w-full max-w-[440px] space-y-6">
        <div class="flex flex-col items-center gap-3 text-center">
            <Link
                href={home()}
                class="inline-flex items-center gap-2.5 rounded-xl px-2 py-1 transition-opacity hover:opacity-90 focus-visible:outline-none"
            >
                <div class="flex size-11 items-center justify-center rounded-xl border border-border bg-muted">
                    <AppLogoIcon class="size-7" />
                </div>
                <div class="text-left">
                    <div class="text-lg font-bold tracking-tight text-foreground">
                        Threat<span class="text-primary">Radar</span>
                    </div>
                    <div class="text-[11px] font-medium text-muted-foreground">
                        Website Threat Detection System
                    </div>
                </div>
            </Link>
        </div>

        <div class="tr-panel p-6 sm:p-7">
            <div class="mb-6 space-y-1.5 text-center">
                <h1 class="text-xl font-semibold tracking-tight text-foreground">
                    {title}
                </h1>
                {#if description}
                    <p class="text-sm leading-relaxed text-muted-foreground">
                        {description}
                    </p>
                {/if}
            </div>

            {@render children?.()}
        </div>

        <div class="flex flex-col items-center gap-2 text-center">
            <p class="text-xs text-muted-foreground">
                Authorized operator access. Sessions and actions are audited.
            </p>
            <Link
                href={home()}
                class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground transition-colors hover:text-primary"
            >
                <ArrowLeft class="size-3.5" />
                <span>Back to Scanner Portal</span>
            </Link>
        </div>
    </div>
</div>
