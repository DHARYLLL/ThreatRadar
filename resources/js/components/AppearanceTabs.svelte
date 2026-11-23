<script lang="ts">
    import Monitor from '@lucide/svelte/icons/monitor';
    import Moon from '@lucide/svelte/icons/moon';
    import Sun from '@lucide/svelte/icons/sun';
    import type { Component, SvelteComponent } from 'svelte';
    import { themeState } from '@/lib/theme.svelte';
    import type { Appearance } from '@/types';

    const { appearance, resolvedAppearance, updateAppearance } = themeState();

    type IconComponent =
        | Component<{ class?: string }>
        | (new (...args: any[]) => SvelteComponent<{ class?: string }>);

    const tabs: { value: Appearance; Icon: IconComponent; label: string }[] = [
        { value: 'light', Icon: Sun, label: 'Light' },
        { value: 'dark', Icon: Moon, label: 'Dark' },
        { value: 'system', Icon: Monitor, label: 'System' },
    ];

    function handleAppearanceChange(value: Appearance) {
        updateAppearance(value);
    }
</script>

<div class="space-y-3">
    <div
        role="group"
        aria-label="Theme preference"
        class="inline-flex gap-1 rounded-lg border border-border bg-muted p-1"
    >
        {#each tabs as { value, Icon, label } (value)}
            <button
                type="button"
                aria-pressed={appearance.value === value}
                onclick={() => handleAppearanceChange(value)}
                class="flex items-center rounded-md px-3.5 py-1.5 text-sm font-medium transition-colors cursor-pointer {appearance.value ===
                value
                    ? 'bg-card text-foreground shadow-xs border border-border'
                    : 'text-muted-foreground hover:text-foreground border border-transparent'}"
            >
                <Icon class="-ml-1 h-4 w-4" />
                <span class="ml-1.5">{label}</span>
            </button>
        {/each}
    </div>

    <p class="text-xs text-muted-foreground">
        Active theme:
        <span class="font-mono font-medium text-foreground capitalize">
            {appearance.value === 'system'
                ? `System (${resolvedAppearance()})`
                : appearance.value}
        </span>
    </p>
</div>
