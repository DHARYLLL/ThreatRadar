<script lang="ts">
    import type { Snippet } from 'svelte';
    import { cn } from '@/lib/utils';

    type Variant =
        | 'default'
        | 'secondary'
        | 'ghost'
        | 'destructive'
        | 'outline'
        | 'link';
    type Size = 'default' | 'sm' | 'lg' | 'icon';
    type AsChildProps = {
        class?: string;
        onClick?: (event: MouseEvent) => void;
        [key: string]: any;
    };

    const base =
        'inline-flex items-center justify-center gap-2 rounded-lg text-sm font-medium whitespace-nowrap transition-[background-color,border-color,color,transform] duration-150 active:translate-y-px focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#38BDF8]/50 focus-visible:ring-offset-0 disabled:pointer-events-none disabled:opacity-50 cursor-pointer';

    const variants: Record<Variant, string> = {
        default: 'bg-[#38BDF8] text-[#031525] font-semibold shadow-xs hover:bg-[#5CC9FA]',
        secondary:
            'bg-[#141B2B] text-[#F4F6FB] border border-white/12 hover:bg-[#1B2438] hover:border-white/20',
        ghost: 'text-[#98A2B3] hover:bg-white/[0.06] hover:text-[#F4F6FB]',
        destructive:
            'bg-[#F43F5E] text-white font-semibold hover:bg-[#FB7185]',
        outline: 'border border-white/14 bg-transparent text-[#F4F6FB] hover:bg-white/[0.06] hover:border-white/24',
        link: 'text-[#38BDF8] underline-offset-4 hover:underline',
    };

    const sizes: Record<Size, string> = {
        default: 'h-9 px-4 py-2',
        sm: 'h-8 rounded-lg px-3 text-xs',
        lg: 'h-10 rounded-lg px-6',
        icon: 'h-9 w-9',
    };

    let {
        children,
        asChild = false,
        variant = 'default',
        size = 'default',
        class: className = '',
        type = 'button',
        ...rest
    }: {
        children?: Snippet<[AsChildProps]>;
        asChild?: boolean;
        variant?: Variant;
        size?: Size;
        class?: string;
        type?: 'button' | 'submit' | 'reset';
        [key: string]: unknown;
    } = $props();

    const classes = () => cn(base, variants[variant], sizes[size], className);
</script>

{#if asChild}
    {@render children?.({ class: classes(), ...rest })}
{:else}
    <button class={classes()} type={type} {...rest}>
        {@render children?.({})}
    </button>
{/if}
