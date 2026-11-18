<script lang="ts">
    import type { Snippet } from "svelte";
    import { cn } from "@/lib/utils";

    type Severity = "critical" | "high" | "medium" | "low";
    type BadgeType = Severity | "planned" | "active" | "system" | "default";

    let {
        variant = "default",
        size = "md",
        pulse = false,
        class: className = "",
        children,
    }: {
        variant?: BadgeType;
        size?: "sm" | "md" | "lg";
        pulse?: boolean;
        class?: string;
        children?: Snippet;
    } = $props();

    const variantStyles: Record<BadgeType, { container: string; dot: string }> =
        {
            critical: {
                container:
                    "bg-[#EF4444]/10 text-[#EF4444] border-[#EF4444]/25 shadow-sm shadow-[#EF4444]/5",
                dot: "bg-[#EF4444]",
            },
            high: {
                container:
                    "bg-[#F97316]/10 text-[#F97316] border-[#F97316]/25 shadow-sm shadow-[#F97316]/5",
                dot: "bg-[#F97316]",
            },
            medium: {
                container:
                    "bg-[#F59E0B]/10 text-[#F59E0B] border-[#F59E0B]/25 shadow-sm shadow-[#F59E0B]/5",
                dot: "bg-[#F59E0B]",
            },
            low: {
                container:
                    "bg-[#38BDF8]/10 text-[#38BDF8] border-[#38BDF8]/25 shadow-sm shadow-[#38BDF8]/5",
                dot: "bg-[#38BDF8]",
            },
            active: {
                container:
                    "bg-[#5DF0A8]/10 text-[#5DF0A8] border-[#5DF0A8]/30 shadow-sm shadow-[#5DF0A8]/10",
                dot: "bg-[#5DF0A8]",
            },
            planned: {
                container:
                    "bg-[rgba(16,24,48,0.65)] text-[#9AA6C4] border-[rgba(150,175,230,0.15)]",
                dot: "bg-[#6B7796]",
            },
            system: {
                container:
                    "bg-[rgba(12,18,38,0.65)] text-[#F3F6FF] border-[rgba(150,175,230,0.18)]",
                dot: "bg-[#5DF0A8]",
            },
            default: {
                container:
                    "bg-[rgba(12,18,38,0.55)] text-[#9AA6C4] border-[rgba(150,175,230,0.12)]",
                dot: "bg-[#9AA6C4]",
            },
        };

    const sizeStyles = {
        sm: "text-[10px] px-2 py-0.5 gap-1.5 font-mono",
        md: "text-xs px-2.5 py-0.5 gap-1.5 font-mono",
        lg: "text-sm px-3 py-1 gap-2 font-mono",
    };
</script>

<span
    class={cn(
        "inline-flex items-center rounded-full font-medium tracking-wide border transition-colors backdrop-blur-sm",
        variantStyles[variant]?.container ?? variantStyles.default.container,
        sizeStyles[size] ?? sizeStyles.md,
        className,
    )}
>
    {#if pulse}
        <span class="relative flex size-1.5">
            <span
                class={cn(
                    "absolute inline-flex h-full w-full animate-ping rounded-full opacity-75",
                    variantStyles[variant]?.dot ?? variantStyles.default.dot,
                )}
            ></span>
            <span
                class={cn(
                    "relative inline-flex size-1.5 rounded-full",
                    variantStyles[variant]?.dot ?? variantStyles.default.dot,
                )}
            ></span>
        </span>
    {/if}
    {@render children?.()}
</span>
