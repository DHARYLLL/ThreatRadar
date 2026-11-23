<script lang="ts">
    import { cn } from '@/lib/utils';

    let {
        class: className,
        ...restProps
    }: {
        class?: string;
        [key: string]: unknown;
    } = $props();
</script>

<textarea
    class={cn(
        'flex min-h-[84px] w-full rounded-lg border border-white/14 bg-[#090D16] px-3 py-2 text-sm text-[#F4F6FB] transition-[border-color,box-shadow] duration-150 placeholder:text-[#6B7280] hover:border-white/24 focus-visible:outline-none focus-visible:border-[#38BDF8] focus-visible:ring-2 focus-visible:ring-[#38BDF8]/25 disabled:cursor-not-allowed disabled:opacity-50',
        className,
    )}
    {...restProps}
></textarea>
