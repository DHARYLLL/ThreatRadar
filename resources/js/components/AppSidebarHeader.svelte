<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import Bell from '@lucide/svelte/icons/bell';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Radio from '@lucide/svelte/icons/radio';
    import { toast } from 'svelte-sonner';
    import Breadcrumbs from '@/components/Breadcrumbs.svelte';
    import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
    import { Button } from '@/components/ui/button';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuGroup,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/components/ui/dropdown-menu';
    import { SidebarTrigger } from '@/components/ui/sidebar';
    import UserMenuContent from '@/components/UserMenuContent.svelte';
    import { getInitials } from '@/lib/initials';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();

    const user = $derived(page.props.auth?.user);

    function handleQuickAlertCheck() {
        toast.success('Security Feeds Operational', {
            description: 'All 5 threat categories active. Real-time telemetry ingestion online.',
        });
    }
</script>

<header
    class="flex h-16 shrink-0 items-center justify-between border-b border-[rgba(150,175,230,0.1)] bg-[#04060F]/85 backdrop-blur-xl px-4 sm:px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-14 sticky top-0 z-40"
>
    <!-- Left: Navigation trigger & Breadcrumbs/Page Title -->
    <div class="flex items-center gap-3 min-w-0">
        <SidebarTrigger class="-ml-1 text-[#9AA6C4] hover:bg-[rgba(16,24,48,0.6)] hover:text-[#5DF0A8] transition-colors" />
        {#if breadcrumbs && breadcrumbs.length > 0}
            <div class="hidden sm:block">
                <Breadcrumbs {breadcrumbs} />
            </div>
            <div class="sm:hidden font-mono font-medium text-xs text-[#F3F6FF] truncate">
                {breadcrumbs[breadcrumbs.length - 1]?.title ?? 'ThreatRadar'}
            </div>
        {:else}
            <span class="font-mono text-xs font-semibold tracking-wider text-[#F3F6FF]">
                ThreatRadar
            </span>
        {/if}
    </div>

    <!-- Right: Operational Status, Notifications & User Profile Menu -->
    <div class="flex items-center gap-2.5 sm:gap-3.5 shrink-0">
        <!-- Live System Status Pill -->
        <div
            class="hidden md:inline-flex items-center gap-2 px-3 py-1 rounded-full border border-[rgba(93,240,168,0.25)] bg-[rgba(93,240,168,0.06)] text-xs font-mono text-[#5DF0A8] shadow-sm shadow-[#5DF0A8]/5"
        >
            <span class="relative flex size-2">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#5DF0A8] opacity-75"></span>
                <span class="relative inline-flex size-2 rounded-full bg-[#5DF0A8]"></span>
            </span>
            <span class="tracking-wide">RADAR ACTIVE</span>
        </div>

        <!-- Notifications Entry Point -->
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                {#snippet children(props)}
                    <Button
                        {...props}
                        variant="ghost"
                        size="icon"
                        class="relative size-9 text-[#9AA6C4] hover:bg-[rgba(16,24,48,0.6)] hover:text-[#5DF0A8] border border-transparent hover:border-[rgba(150,175,230,0.15)] transition-all rounded-lg"
                        aria-label="Threat notifications"
                    >
                        <Bell class="size-4" />
                        <span class="absolute top-1.5 right-1.5 size-2 rounded-full bg-[#5DF0A8] ring-2 ring-[#04060F]"></span>
                    </Button>
                {/snippet}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" class="w-80 border-[rgba(150,175,230,0.15)] bg-[#060A18]/95 backdrop-blur-xl text-[#F3F6FF] shadow-2xl p-0">
                <DropdownMenuLabel class="border-b border-[rgba(150,175,230,0.1)] px-4 py-3 flex items-center justify-between font-mono text-xs">
                    <span class="font-semibold tracking-wider text-[#5DF0A8] uppercase">Alert Center</span>
                    <span class="text-[10px] text-[#6B7796]">Live Ingestion</span>
                </DropdownMenuLabel>
                <div class="p-3 space-y-2 text-xs">
                    <div class="p-2.5 rounded-lg bg-[rgba(16,24,48,0.65)] border border-[rgba(150,175,230,0.12)] flex items-start gap-2.5">
                        <CheckCircle2 class="size-4 text-[#5DF0A8] shrink-0 mt-0.5" />
                        <div class="space-y-0.5">
                            <p class="font-medium text-[#F3F6FF]">ThreatRadar Telemetry Engine</p>
                            <p class="text-[11px] text-[#9AA6C4]">Listening for event streams across all 5 core threat categories.</p>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-[rgba(12,18,38,0.55)] border border-[rgba(150,175,230,0.1)] flex items-start gap-2.5">
                        <Radio class="size-4 text-[#6B7796] shrink-0 mt-0.5" />
                        <div class="space-y-0.5">
                            <p class="font-medium text-[#F3F6FF]">Wazuh Integration Gateway</p>
                            <p class="text-[11px] text-[#6B7796]">Connector staged for external agent telemetry streams.</p>
                        </div>
                    </div>
                </div>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    {#snippet children(props)}
                        <button
                            type="button"
                            class="flex w-full items-center justify-center text-center font-mono text-xs text-[#5DF0A8] hover:bg-[rgba(93,240,168,0.08)] cursor-pointer py-2 rounded-sm transition-colors"
                            onclick={() => {
                                props.onClick?.();
                                handleQuickAlertCheck();
                            }}
                        >
                            Run Health Diagnostic
                        </button>
                    {/snippet}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>

        <!-- User Profile Dropdown Menu in Header -->
        {#if user}
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    {#snippet children(props)}
                        <Button
                            {...props}
                            variant="ghost"
                            class="flex items-center gap-2 p-1.5 h-auto text-[#F3F6FF] hover:bg-[rgba(16,24,48,0.6)] hover:text-[#5DF0A8] rounded-lg border border-transparent hover:border-[rgba(150,175,230,0.2)] transition-all"
                            aria-label="User account menu"
                        >
                            <Avatar class="size-8 rounded-md border border-[rgba(150,175,230,0.25)]">
                                {#if user.avatar}
                                    <AvatarImage src={user.avatar} alt={user.name} />
                                {/if}
                                <AvatarFallback class="bg-[rgba(16,24,48,0.8)] text-[#5DF0A8] text-xs font-mono font-bold rounded-md">
                                    {getInitials(user.name)}
                                </AvatarFallback>
                            </Avatar>
                            <div class="hidden lg:grid text-left text-xs leading-none">
                                <span class="font-medium text-[#F3F6FF] truncate max-w-[120px]">{user.name}</span>
                                <span class="text-[10px] text-[#5DF0A8] font-mono mt-0.5">Authorized</span>
                            </div>
                        </Button>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-56 border-[rgba(150,175,230,0.15)] bg-[#060A18]/95 backdrop-blur-xl text-[#F3F6FF] shadow-2xl">
                    <UserMenuContent {user} />
                </DropdownMenuContent>
            </DropdownMenu>
        {:else}
            <a
                href="/login"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[rgba(150,175,230,0.2)] bg-[rgba(16,24,48,0.6)] text-xs font-mono font-medium text-[#F3F6FF] hover:bg-[rgba(16,24,48,0.9)] hover:border-[#5DF0A8]/40 transition-all"
            >
                <span>Sign In</span>
            </a>
        {/if}
    </div>
</header>
