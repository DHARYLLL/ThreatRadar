<script lang="ts">
    import type { Snippet } from 'svelte';
    import { cn } from '@/lib/utils';

    type Severity = 'critical' | 'high' | 'medium' | 'low';
    type BadgeType = Severity | 'planned' | 'active' | 'system' | 'default';

    let {
        variant = 'default',
        size = 'md',
        pulse = false,
        class: className = '',
        children,
    }: {
        variant?: BadgeType;
        size?: 'sm' | 'md' | 'lg';
        pulse?: boolean;
        class?: string;
        children?: Snippet;
    } = $props();

    const variantStyles: Record<BadgeType, { container: string; dot: string }> = {
        critical: {
            container: 'bg-[#F43F5E]/12 text-[#BE123C] dark:text-[#FDA4AF] border-[#F43F5E]/30',
            dot: 'bg-[#F43F5E]',
        },
        high: {
            container: 'bg-[#FB923C]/12 text-[#C2410C] dark:text-[#FDBA74] border-[#FB923C]/30',
            dot: 'bg-[#FB923C]',
        },
        medium: {
            container: 'bg-[#FBBF24]/15 text-[#A16207] dark:text-[#FDE68A] border-[#FBBF24]/35',
            dot: 'bg-[#FBBF24]',
        },
        low: {
            container: 'bg-[#38BDF8]/12 text-[#0369A1] dark:text-[#7DD3FC] border-[#38BDF8]/30',
            dot: 'bg-[#38BDF8]',
        },
        active: {
            container: 'bg-[#34D399]/14 text-[#047857] dark:text-[#6EE7B7] border-[#34D399]/35',
            dot: 'bg-[#34D399]',
        },
        planned: {
            container: 'bg-muted text-muted-foreground border-border',
            dot: 'bg-[#6B7280]',
        },
        system: {
            container: 'bg-[#38BDF8]/12 text-[#0369A1] dark:text-[#BAE6FD] border-[#38BDF8]/30',
            dot: 'bg-[#38BDF8]',
        },
        default: {
            container: 'bg-muted text-secondary-foreground border-border',
            dot: 'bg-[#98A2B3]',
        },
    };

    const sizeStyles = {
        sm: 'text-[11px] px-2 py-0.5 gap-1.5',
        md: 'text-xs px-2.5 py-0.5 gap-1.5',
        lg: 'text-xs px-3 py-1 gap-2',
    };
</script>

<span
    class={cn(
        'inline-flex items-center rounded-md font-mono font-medium uppercase tracking-wider border whitespace-nowrap',
        variantStyles[variant]?.container ?? variantStyles.default.container,
        sizeStyles[size] ?? sizeStyles.md,
        className,
    )}
>
    {#if pulse}
        <span
            class={cn(
                'size-1.5 rounded-full shrink-0',
                variantStyles[variant]?.dot ?? variantStyles.default.dot,
            )}
            aria-hidden="true"
        ></span>
    {/if}
    {@render children?.()}
</span>
