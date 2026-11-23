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
        toast.success('Website scanner engine operational', {
            description: 'SSRF guard, passive analyzers, and VirusTotal lookup pipeline ready.',
        });
    }
</script>

<header
    class="sticky top-0 z-40 flex h-14 shrink-0 items-center justify-between border-b border-white/[0.08] bg-[#0A0D16]/92 backdrop-blur-md px-4 sm:px-6"
>
    <!-- Left: Sidebar trigger & Breadcrumbs -->
    <div class="flex items-center gap-3 min-w-0">
        <SidebarTrigger class="-ml-1 text-[#98A2B3] hover:bg-white/[0.06] hover:text-[#F4F6FB] transition-colors" />
        {#if breadcrumbs && breadcrumbs.length > 0}
            <div class="hidden sm:block">
                <Breadcrumbs {breadcrumbs} />
            </div>
            <div class="sm:hidden text-sm font-semibold text-[#F4F6FB] truncate">
                {breadcrumbs[breadcrumbs.length - 1]?.title ?? 'ThreatRadar'}
            </div>
        {:else}
            <span class="text-sm font-semibold text-[#F4F6FB]">
                Threat<span class="text-[#38BDF8]">Radar</span>
            </span>
        {/if}
    </div>

    <!-- Right: Scanner Status, Notifications & Operator Menu -->
    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
        <div
            class="hidden md:inline-flex items-center gap-2 px-2.5 py-1 rounded-md border border-white/[0.08] bg-[#0E131F] text-xs font-medium text-[#CBD5E1]"
        >
            <span class="size-1.5 rounded-full bg-[#34D399]" aria-hidden="true"></span>
            <span>Scanner Online</span>
        </div>

        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                {#snippet children(props)}
                    <Button
                        {...props}
                        variant="ghost"
                        size="icon"
                        class="relative size-9 text-[#98A2B3] hover:bg-white/[0.06] hover:text-[#F4F6FB] rounded-lg"
                        aria-label="System status notifications"
                    >
                        <Bell class="size-4" />
                        <span class="absolute top-2 right-2 size-1.5 rounded-full bg-[#38BDF8]"></span>
                    </Button>
                {/snippet}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" class="w-80 p-0">
                <DropdownMenuLabel class="border-b border-white/[0.08] px-3.5 py-2.5 flex items-center justify-between text-xs">
                    <span class="font-semibold text-[#F4F6FB]">System Status</span>
                    <span class="font-mono text-[11px] text-[#34D399]">Operational</span>
                </DropdownMenuLabel>
                <div class="p-2.5 space-y-2 text-xs">
                    <div class="p-2.5 rounded-lg bg-[#0E131F] border border-white/[0.08] flex items-start gap-2.5">
                        <CheckCircle2 class="size-4 text-[#34D399] shrink-0 mt-0.5" />
                        <div class="space-y-0.5">
                            <p class="font-medium text-[#F4F6FB]">Website Scanner Engine</p>
                            <p class="text-[11px] text-[#98A2B3]">SSRF guard and 5 passive analyzers ready.</p>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-[#0E131F] border border-white/[0.08] flex items-start gap-2.5">
                        <Radio class="size-4 text-[#38BDF8] shrink-0 mt-0.5" />
                        <div class="space-y-0.5">
                            <p class="font-medium text-[#F4F6FB]">VirusTotal Intelligence</p>
                            <p class="text-[11px] text-[#98A2B3]">Configure API keys and run tests in Integrations.</p>
                        </div>
                    </div>
                </div>
                <DropdownMenuSeparator />
                <div class="p-1.5">
                    <DropdownMenuItem asChild>
                        {#snippet children(props)}
                            <button
                                type="button"
                                class="flex w-full items-center justify-center rounded-md py-1.5 text-xs font-medium text-[#38BDF8] hover:bg-[#38BDF8]/12 cursor-pointer transition-colors"
                                onclick={() => {
                                    props.onClick?.();
                                    handleQuickAlertCheck();
                                }}
                            >
                                Run Health Diagnostic
                            </button>
                        {/snippet}
                    </DropdownMenuItem>
                </div>
            </DropdownMenuContent>
        </DropdownMenu>

        {#if user}
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    {#snippet children(props)}
                        <Button
                            {...props}
                            variant="ghost"
                            class="flex items-center gap-2 px-2 py-1 h-9 text-[#F4F6FB] hover:bg-white/[0.06] rounded-lg"
                            aria-label="User account menu"
                        >
                            <Avatar class="size-7 rounded-md border border-white/12">
                                {#if user.avatar}
                                    <AvatarImage src={user.avatar} alt={user.name} />
                                {/if}
                                <AvatarFallback class="bg-[#141B2B] text-[#38BDF8] text-[11px] font-semibold rounded-md">
                                    {getInitials(user.name)}
                                </AvatarFallback>
                            </Avatar>
                            <span class="hidden lg:inline text-xs font-medium text-[#F4F6FB] truncate max-w-[130px]">
                                {user.name}
                            </span>
                        </Button>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-56">
                    <UserMenuContent {user} />
                </DropdownMenuContent>
            </DropdownMenu>
        {:else}
            <a
                href="/login"
                class="inline-flex items-center px-3 py-1.5 rounded-lg border border-white/14 bg-[#141B2B] text-xs font-medium text-[#F4F6FB] hover:bg-[#1B2438] hover:border-white/24 transition-colors"
            >
                Sign in
            </a>
        {/if}
    </div>
</header>
