<script lang="ts">
	import { Select as SelectPrimitive } from 'bits-ui';
	import ChevronDownIcon from '@lucide/svelte/icons/chevron-down';
	import { cn } from '@/lib/utils';
	import type { ComponentProps } from 'svelte';

	type TriggerProps = ComponentProps<typeof SelectPrimitive.Trigger> & {
		size?: 'sm' | 'default';
	};

	let {
		ref = $bindable(null),
		class: className,
		children,
		size = 'default',
		...restProps
	}: TriggerProps = $props();
</script>

<SelectPrimitive.Trigger
	bind:ref
	data-slot="select-trigger"
	data-size={size}
	class={cn(
		"border-input data-[placeholder]:text-muted-foreground [&_svg:not([class*='text-'])]:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/25 aria-invalid:ring-destructive/20 aria-invalid:border-destructive flex w-fit items-center justify-between gap-2 rounded-lg border bg-[var(--tr-input-bg)] px-3 py-2 text-sm text-foreground whitespace-nowrap shadow-xs transition-[color,border-color,box-shadow] outline-none select-none hover:border-ring/60 focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50 data-[size=default]:h-9 data-[size=sm]:h-8 *:data-[slot=select-value]:line-clamp-1 *:data-[slot=select-value]:flex *:data-[slot=select-value]:items-center *:data-[slot=select-value]:gap-2 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4 cursor-pointer",
		className
	)}
	{...restProps}
>
	{@render children?.()}
	<ChevronDownIcon class="size-4 text-muted-foreground" />
</SelectPrimitive.Trigger>
