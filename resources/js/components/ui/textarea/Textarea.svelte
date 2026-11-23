<script lang="ts">
    import type { HTMLTextareaAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    let {
        class: className,
        value = $bindable(),
        ...restProps
    }: HTMLTextareaAttributes = $props();
</script>

<textarea
    bind:value
    class={cn(
        'flex min-h-[84px] w-full rounded-lg border border-input bg-[var(--tr-input-bg)] px-3 py-2 text-sm text-foreground transition-[border-color,box-shadow] duration-150 placeholder:text-muted-foreground hover:border-ring/60 focus-visible:outline-none focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/25 disabled:cursor-not-allowed disabled:opacity-50',
        className,
    )}
    {...restProps}
></textarea>
