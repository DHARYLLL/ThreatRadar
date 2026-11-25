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

<div class="dark relative flex min-h-svh flex-col items-center justify-center bg-[#07090F] px-4 py-10 text-[#F4F6FB] sm:px-6">
    <div
        aria-hidden="true"
        class="pointer-events-none fixed inset-x-0 top-0 h-80 bg-[radial-gradient(ellipse_60%_55%_at_50%_0%,rgba(0,102,245,0.16),transparent_70%)]"
    ></div>

    <div class="relative z-10 w-full max-w-[440px] space-y-6">
        <div class="flex flex-col items-center gap-3 text-center">
            <Link
                href={home()}
                class="inline-flex items-center gap-2.5 rounded-xl px-2 py-1 transition-opacity hover:opacity-90 focus-visible:outline-none"
            >
                <div class="flex size-11 items-center justify-center rounded-xl border border-white/12 bg-[#0E1629] shadow-[inset_0_1px_0_rgba(255,255,255,0.06)]">
                    <AppLogoIcon class="size-8" />
                </div>
                <div class="text-left">
                    <div class="text-lg font-bold tracking-tight text-[#F4F6FB]">
                        Threat<span class="text-[#38BDF8]">Radar</span>
                    </div>
                    <div class="text-[11px] font-medium text-[#98A2B3]">
                        Website Threat Detection System
                    </div>
                </div>
            </Link>
        </div>

        <div class="rounded-xl border border-white/[0.09] bg-[#0E131F] p-6 sm:p-7 shadow-[inset_0_1px_0_rgba(255,255,255,0.04),0_20px_50px_-16px_rgba(0,0,0,0.75)]">
            <div class="mb-6 space-y-1.5 text-center">
                <h1 class="text-xl font-bold tracking-tight text-[#F4F6FB]">
                    {title}
                </h1>
                {#if description}
                    <p class="text-sm leading-relaxed text-[#98A2B3]">
                        {description}
                    </p>
                {/if}
            </div>

            {@render children?.()}
        </div>

        <div class="flex flex-col items-center gap-2 text-center">
            <p class="text-xs text-[#6B7280]">
                Authorized operator access. Sessions and actions are audited.
            </p>
            <Link
                href={home()}
                class="inline-flex items-center gap-1.5 text-xs font-medium text-[#98A2B3] transition-colors hover:text-[#38BDF8]"
            >
                <ArrowLeft class="size-3.5" />
                <span>Back to Scanner Portal</span>
            </Link>
        </div>
    </div>
</div>
