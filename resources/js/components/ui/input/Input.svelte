<script lang="ts">
    import type { HTMLInputAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    let {
        class: className = '',
        type = 'text',
        value = $bindable(),
        ...rest
    }: HTMLInputAttributes = $props();
</script>

<input
    {type}
    bind:value
    class={cn(
        'flex h-9 w-full rounded-lg border border-white/14 bg-[#090D16] px-3 py-1.5 text-sm text-[#F4F6FB] shadow-xs transition-[border-color,box-shadow] duration-150 file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-[#6B7280] hover:border-white/24 focus-visible:outline-none focus-visible:border-[#38BDF8] focus-visible:ring-2 focus-visible:ring-[#38BDF8]/25 disabled:cursor-not-allowed disabled:opacity-50',
        className,
    )}
    {...rest}
/>
