<script lang="ts">
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';
</script>

<div
    class="flex aspect-square size-8 items-center justify-center rounded-lg bg-[rgba(16,24,48,0.7)] border border-[rgba(150,175,230,0.2)] shadow-sm shadow-[#5DF0A8]/5"
>
    <AppLogoIcon class="size-5" />
</div>
<div class="ml-2.5 grid flex-1 text-left">
    <div class="flex items-center gap-1.5">
        <span class="truncate font-semibold tracking-tight text-[#F3F6FF] text-sm font-mono">ThreatRadar</span>
        <span class="relative flex size-1.5">
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#5DF0A8] opacity-75"></span>
            <span class="relative inline-flex size-1.5 rounded-full bg-[#5DF0A8]"></span>
        </span>
    </div>
    <span class="truncate text-[9.5px] text-[#6B7796] tracking-wider uppercase font-mono">SOC Operations</span>
</div>
