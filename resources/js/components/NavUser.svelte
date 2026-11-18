<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import ChevronsUpDown from '@lucide/svelte/icons/chevrons-up-down';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuTrigger,
    } from '@/components/ui/dropdown-menu';
    import {
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
        useSidebar,
    } from '@/components/ui/sidebar';
    import UserInfo from '@/components/UserInfo.svelte';
    import UserMenuContent from '@/components/UserMenuContent.svelte';

    const user = $derived(page.props.auth?.user);
    const { isMobile, state: sidebarState } = useSidebar();
</script>

{#if user}
    <SidebarMenu>
        <SidebarMenuItem>
            <DropdownMenu class="w-full">
                <DropdownMenuTrigger asChild>
                    {#snippet children(props)}
                        <SidebarMenuButton
                            size="lg"
                            class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                            data-test="sidebar-menu-button"
                            onclick={props.onclick}
                            aria-expanded={props['aria-expanded']}
                            data-state={props['data-state']}
                        >
                            <UserInfo {user} />
                            <ChevronsUpDown class="ml-auto size-4" />
                        </SidebarMenuButton>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="w-full min-w-0 rounded-lg"
                    side={$sidebarState === 'collapsed' && !$isMobile
                        ? 'left'
                        : 'top'}
                    align="end"
                    sideOffset={4}
                >
                    <UserMenuContent {user} />
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarMenuItem>
    </SidebarMenu>
{:else}
    <div class="px-2.5 py-1.5 rounded-lg bg-[rgba(16,24,48,0.5)] border border-[rgba(150,175,230,0.12)] flex items-center justify-between text-xs font-mono text-[#9AA6C4]">
        <span class="flex items-center gap-1.5">
            <span class="size-1.5 rounded-full bg-[#5DF0A8]"></span>
            <span class="text-[11px]">Guest / Preview</span>
        </span>
        <a href="/login" class="text-[11px] text-[#5DF0A8] hover:underline font-medium">
            Sign In
        </a>
    </div>
{/if}
