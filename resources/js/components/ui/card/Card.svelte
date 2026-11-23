<script lang="ts">
    import type { Snippet } from 'svelte';
    import { cn } from '@/lib/utils';

    let {
        class: className = '',
        children,
    }: {
        class?: string;
        children?: Snippet;
    } = $props();
</script>

<div data-slot="card" class={cn('bg-[#0E131F] text-[#F4F6FB] flex flex-col gap-6 rounded-xl border border-white/[0.08] py-6 shadow-[inset_0_1px_0_rgba(255,255,255,0.04)]', className)}>
    {@render children?.()}
</div>
