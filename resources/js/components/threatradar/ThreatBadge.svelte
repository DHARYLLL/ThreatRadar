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
            container: 'text-[#BE123C] dark:text-[#FDA4AF]',
            dot: 'bg-[#F43F5E]',
        },
        high: {
            container: 'text-[#C2410C] dark:text-[#FDBA74]',
            dot: 'bg-[#FB923C]',
        },
        medium: {
            container: 'text-[#A16207] dark:text-[#FDE68A]',
            dot: 'bg-[#FBBF24]',
        },
        low: {
            container: 'text-[#0369A1] dark:text-[#7DD3FC]',
            dot: 'bg-[#38BDF8]',
        },
        active: {
            container: 'text-[#047857] dark:text-[#6EE7B7]',
            dot: 'bg-[#34D399]',
        },
        planned: {
            container: 'text-muted-foreground',
            dot: 'bg-[#6B7280]',
        },
        system: {
            container: 'text-[#0369A1] dark:text-[#BAE6FD]',
            dot: 'bg-[#38BDF8]',
        },
        default: {
            container: 'text-secondary-foreground',
            dot: 'bg-[#98A2B3]',
        },
    };

    const sizeStyles = {
        sm: 'text-[11px] gap-1.5',
        md: 'text-xs gap-1.5',
        lg: 'text-xs gap-2',
    };
</script>

<span
    class={cn(
        'inline-flex items-center font-mono font-semibold uppercase tracking-wider whitespace-nowrap select-none',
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
