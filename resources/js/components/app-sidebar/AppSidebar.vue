<script setup lang="ts">
import { computed } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarGroupContent,
    SidebarMenuSub,
    SidebarMenuSubItem,
    SidebarMenuSubButton,
} from '@/components/ui/sidebar';
import { Collapsible, CollapsibleTrigger, CollapsibleContent } from '@/components/ui/collapsible';
import {
    Home,
    MessageCircle,
    Users,
    Landmark,
    Building,
    Medal,
    Network,
    Megaphone,
    Shield,
    Settings,
    CircleHelp,
    SquareTerminal,
    ClipboardList,
    User,
    ChevronRight,
    Activity,
    Monitor,
    UserPlus,
    DoorOpen,
    ShieldCheck,
} from 'lucide-vue-next';

const page = usePage();
const userRoles = computed(() => page.props.auth?.user?.role || []);
const hasRole = (role: string) => {
    if (Array.isArray(userRoles.value)) {
        return userRoles.value.includes(role);
    }
    return userRoles.value === role;
};

const currentUrl = computed(() => page.url);
const isActive = (path: string) => {
    if (path === '/dashboard') {
        return currentUrl.value === '/dashboard' || currentUrl.value === '/';
    }
    return currentUrl.value.startsWith(path);
};

const channels = computed(() => (page.props.channels as any[]) || []);
const activeChannel = computed(() => page.props.activeChannel as any);
</script>

<template>
    <Sidebar variant="sidebar" collapsible="icon">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/dashboard">
                            <div class="flex aspect-square size-8 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                                <SquareTerminal class="size-4" />
                            </div>
                            <div class="grid flex-1 text-left text-sm leading-tight">
                                <span class="truncate font-semibold text-primary">C4</span>
                                <span class="truncate text-xs">Cozy Corner Club</span>
                            </div>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <!-- Utama -->
            <SidebarGroup>
                <SidebarGroupLabel>Utama</SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="Home Feed" as-child :is-active="isActive('/dashboard')">
                                <Link href="/dashboard">
                                    <Home class="size-4" />
                                    <span>Home Feed</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="Direct Messages" as-child :is-active="isActive('/direct-messages')">
                                <Link href="/direct-messages">
                                    <MessageCircle class="size-4" />
                                    <span>Direct Messages</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="Formulir & Survei" as-child :is-active="isActive('/surveys')">
                                <Link href="/surveys">
                                    <ClipboardList class="size-4" />
                                    <span>Formulir & Survei</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <Collapsible as-child class="group/collapsible">
                            <SidebarMenuItem>
                                <CollapsibleTrigger as-child>
                                    <SidebarMenuButton tooltip="Dashboard Monitoring">
                                        <Activity class="size-4" />
                                        <span>Dashboard Monitoring</span>
                                        <ChevronRight class="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                                    </SidebarMenuButton>
                                </CollapsibleTrigger>
                                <CollapsibleContent>
                                    <SidebarMenuSub>
                                        <SidebarMenuSubItem>
                                            <SidebarMenuSubButton as-child :is-active="isActive('/dashboard-monitoring/self-service')">
                                                <Link href="/dashboard-monitoring/self-service">
                                                    <Monitor class="size-4 mr-2" />
                                                    <span>Self Service</span>
                                                </Link>
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                        <SidebarMenuSubItem>
                                            <SidebarMenuSubButton as-child :is-active="isActive('/monitoring/registrasi')">
                                                <Link href="/monitoring/registrasi">
                                                    <UserPlus class="size-4 mr-2" />
                                                    <span>Registrasi</span>
                                                </Link>
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                        <SidebarMenuSubItem>
                                            <SidebarMenuSubButton as-child :is-active="isActive('/monitoring/kunjungan')">
                                                <Link href="/monitoring/kunjungan">
                                                    <Users class="size-4 mr-2" />
                                                    <span>Kunjungan</span>
                                                </Link>
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                        <SidebarMenuSubItem>
                                            <SidebarMenuSubButton as-child :is-active="isActive('/monitoring/portir')">
                                                <Link href="/monitoring/portir">
                                                    <DoorOpen class="size-4 mr-2" />
                                                    <span>Portir</span>
                                                </Link>
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                        <SidebarMenuSubItem>
                                            <SidebarMenuSubButton as-child :is-active="isActive('/monitoring/sppn')">
                                                <Link href="/monitoring/sppn">
                                                    <ShieldCheck class="size-4 mr-2" />
                                                    <span>SPPN</span>
                                                </Link>
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                    </SidebarMenuSub>
                                </CollapsibleContent>
                            </SidebarMenuItem>
                        </Collapsible>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>

            <!-- Channels -->
            <SidebarGroup v-if="channels.length > 0">
                <SidebarGroupLabel>Channels</SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="General Feed" as-child :is-active="!activeChannel">
                                <Link href="/dashboard">
                                    <Network class="size-4" />
                                    <span>General Feed</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem v-for="channel in channels" :key="channel.id">
                            <SidebarMenuButton :tooltip="channel.name" as-child :is-active="activeChannel?.id === channel.id">
                                <Link :href="`/dashboard?channel=${channel.slug}`">
                                    <div class="size-2 rounded-full shrink-0" :style="{ backgroundColor: channel.color || '#3525cd' }"></div>
                                    <span>{{ channel.name }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>

            <!-- Data Master (Admin Only) -->
            <SidebarGroup v-if="hasRole('Super Admin') || hasRole('Admin Kanwil')">
                <SidebarGroupLabel>Data Master</SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="Kanwil" as-child :is-active="isActive('/admin/kanwils')">
                                <Link href="/admin/kanwils">
                                    <Landmark class="size-4" />
                                    <span>Kanwil</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="UPT" as-child :is-active="isActive('/admin/upts')">
                                <Link href="/admin/upts">
                                    <Building class="size-4" />
                                    <span>UPT</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="Pangkat" as-child :is-active="isActive('/admin/jenis-golongans')">
                                <Link href="/admin/jenis-golongans">
                                    <Medal class="size-4" />
                                    <span>Pangkat</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="Channels" as-child :is-active="isActive('/admin/channels')">
                                <Link href="/admin/channels">
                                    <Network class="size-4" />
                                    <span>Channels</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="Roles" as-child :is-active="isActive('/admin/roles')">
                                <Link href="/admin/roles">
                                    <Shield class="size-4" />
                                    <span>Roles</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
            
            <!-- Manajemen (Admin Only) -->
            <SidebarGroup v-if="hasRole('Super Admin') || hasRole('Admin Kanwil')">
                <SidebarGroupLabel>Manajemen</SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="Manajemen User" as-child :is-active="isActive('/admin/data-akun')">
                                <Link href="/admin/data-akun">
                                    <Users class="size-4" />
                                    <span>Manajemen User</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="Highlights" as-child :is-active="isActive('/admin/corporate-highlights')">
                                <Link href="/admin/corporate-highlights">
                                    <Megaphone class="size-4" />
                                    <span>Highlights</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
        </SidebarContent>
    </Sidebar>
</template>
