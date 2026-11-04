<script setup lang="ts">
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import { computed, ref, onMounted, onBeforeUnmount } from 'vue';
import axios from 'axios';
import type { BreadcrumbItem } from '@/types';
import { SidebarProvider, SidebarInset, SidebarTrigger } from '@/components/ui/sidebar';
import {
    Menu,
    Search,
    Bell,
    Settings,
    User,
    LogOut,
    MessageCircle,
    ArrowLeft,
    X,
    Send,
    Contact,
    Moon,
    Sun,
} from 'lucide-vue-next';
import AppSidebar from '@/components/app-sidebar/AppSidebar.vue';
import { useAppearance } from '@/composables/useAppearance';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const user = computed(() => page.props.auth.user);

// User Profile Menu Dropdown state
const showUserMenu = ref(false);

// Helper to get initials for fallback avatars
const getInitials = (name: string) => {
    if (!name) return 'U';
    return name
        .split(' ')
        .map((n) => n[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();
};

const showNotificationsMenu = ref(false);
const notifications = ref<any[]>([]);
const unreadNotificationsCount = computed(() => notifications.value.filter(n => !n.read_at).length);

const fetchNotifications = async () => {
    try {
        const response = await axios.get('/api/notifications');
        notifications.value = response.data;
    } catch (error) {
        console.error('Failed to fetch notifications:', error);
    }
};

const markNotificationsAsRead = async () => {
    try {
        await axios.post('/api/notifications/mark-as-read');
        notifications.value.forEach(n => n.read_at = new Date().toISOString());
    } catch (error) {
        console.error('Failed to mark notifications as read:', error);
    }
};

const toggleNotificationsMenu = () => {
    showNotificationsMenu.value = !showNotificationsMenu.value;
    showUserMenu.value = false;
    if (showNotificationsMenu.value && unreadNotificationsCount.value > 0) {
        markNotificationsAsRead();
    }
};

const { appearance, updateAppearance } = useAppearance();

const toggleDarkMode = () => {
    updateAppearance(appearance.value === 'dark' ? 'light' : 'dark');
};

// Active state detection
const currentUrl = computed(() => page.url);
const isActive = (path: string) => {
    if (path === '/dashboard') {
        return currentUrl.value === '/dashboard' || currentUrl.value === '/';
    }
    return currentUrl.value.startsWith(path);
};

// DM Float Widget State
const showDmWidget = ref(false);
const dmContacts = ref<any[]>([]);
const activeDmChat = ref<any | null>(null);
const dmMessages = ref<any[]>([]);
const newDmMessage = ref('');
const messagesContainer = ref<HTMLDivElement | null>(null);
let historyPollInterval: any = null;

const toggleDmWidget = () => {
    showDmWidget.value = !showDmWidget.value;
    if (showDmWidget.value) {
        fetchDmContacts();
    } else {
        closeActiveChat();
    }
};

const fetchDmContacts = async () => {
    try {
        const res = await axios.get('/api/direct-messages/contacts');
        dmContacts.value = res.data;
    } catch (err) {
        console.error('Failed to fetch DM contacts', err);
    }
};

const openChat = async (contact: any) => {
    activeDmChat.value = contact;
    newDmMessage.value = '';
    await fetchChatHistory(contact.id);
    
    // Poll for new messages every 3 seconds while chat is active
    if (historyPollInterval) clearInterval(historyPollInterval);
    historyPollInterval = setInterval(() => {
        if (activeDmChat.value) {
            fetchChatHistory(activeDmChat.value.id, true);
        }
    }, 3000);

    // Scroll to bottom
    setTimeout(scrollToBottom, 100);
};

const closeActiveChat = () => {
    activeDmChat.value = null;
    dmMessages.value = [];
    if (historyPollInterval) {
        clearInterval(historyPollInterval);
        historyPollInterval = null;
    }
    // Refresh contacts list to clear unread counts
    fetchDmContacts();
};

const fetchChatHistory = async (userId: number, quiet = false) => {
    try {
        const res = await axios.get(`/api/direct-messages/history/${userId}`);
        const oldLength = dmMessages.value.length;
        dmMessages.value = res.data;
        if (dmMessages.value.length > oldLength) {
            setTimeout(scrollToBottom, 50);
        }
    } catch (err) {
        console.error('Failed to fetch chat history', err);
    }
};

const sendDmMessage = async () => {
    if (!newDmMessage.value.trim() || !activeDmChat.value) return;
    
    const text = newDmMessage.value;
    newDmMessage.value = '';
    
    try {
        const res = await axios.post('/api/direct-messages/send', {
            receiver_id: activeDmChat.value.id,
            message: text
        });
        if (res.data.success) {
            dmMessages.value.push(res.data.message);
            setTimeout(scrollToBottom, 50);
        }
    } catch (err) {
        console.error('Failed to send DM message', err);
        newDmMessage.value = text;
    }
};

const scrollToBottom = () => {
    if (messagesContainer.value) {
        messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
    }
};

onBeforeUnmount(() => {
    if (historyPollInterval) clearInterval(historyPollInterval);
});
</script>

<template>
    <Head>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    </Head>

    <SidebarProvider>
        <AppSidebar />
        
        <SidebarInset>
            <!-- TopNavBar -->
            <header class="bg-background border-b border-border shadow-sm flex justify-between items-center w-full px-4 md:px-8 h-16 sticky top-0 z-40">
                <!-- Left: Sidebar Trigger & Search -->
                <div class="flex items-center gap-2 lg:gap-4">
                    <SidebarTrigger class="-ml-1" />
                    
                    <Link href="/dashboard" class="text-xl font-bold text-primary hover:opacity-90 transition-opacity no-underline scale-95 active:scale-90 select-none">
                        C4 Cozy Corner
                    </Link>
                    
                    <div class="relative hidden lg:block w-96 ml-4">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground" />
                        <input class="w-full bg-secondary/50 border border-border focus:border-primary focus:ring-1 focus:ring-primary rounded-full py-2 pl-10 pr-4 text-sm text-foreground placeholder-muted-foreground focus:outline-none transition-all" placeholder="Search Cozy Corner..." type="text"/>
                    </div>
                </div>

                <!-- Center: Navigation Links -->
                <nav class="hidden md:flex items-center gap-6 h-full pt-1">
                    <Link :class="[
                        'text-sm h-full flex items-center hover:text-primary transition-colors duration-150',
                        isActive('/dashboard') ? 'text-primary border-b-2 border-primary pb-1 font-medium' : 'text-muted-foreground'
                    ]" href="/dashboard">Home Feed</Link>
                    <Link :class="[
                        'text-sm h-full flex items-center hover:text-primary transition-colors duration-150',
                        isActive('/direct-messages') ? 'text-primary border-b-2 border-primary pb-1 font-medium' : 'text-muted-foreground'
                    ]" href="/direct-messages">DM</Link>
                </nav>

                <!-- Right: Actions & Profile -->
                <div class="flex items-center gap-4 relative">
                    <div class="relative">
                        <button @click="toggleNotificationsMenu" class="relative p-2 text-muted-foreground hover:bg-secondary rounded-full transition-colors flex items-center justify-center cursor-pointer border-none bg-transparent">
                            <Bell class="size-5" />
                            <span v-if="unreadNotificationsCount > 0" class="absolute top-1 right-1 w-2.5 h-2.5 bg-destructive rounded-full border-2 border-background"></span>
                        </button>
                        
                        <!-- Notifications Dropdown -->
                        <div v-if="showNotificationsMenu" class="absolute right-0 mt-2 w-80 bg-card border border-border rounded-xl shadow-lg py-2 z-50 animate-in fade-in slide-in-from-top-2 duration-150 max-h-96 flex flex-col">
                            <div class="px-4 py-3 border-b border-border flex justify-between items-center bg-muted/30">
                                <h3 class="font-bold text-foreground">Notifications</h3>
                            </div>
                            <div class="overflow-y-auto flex-1">
                                <div v-if="notifications.length === 0" class="p-8 text-center text-muted-foreground flex flex-col items-center justify-center">
                                    <Bell class="size-8 mb-2 opacity-20" />
                                    <p class="text-sm">No new notifications</p>
                                </div>
                                <div v-else class="divide-y divide-border">
                                    <div v-for="notification in notifications" :key="notification.id" class="p-3 hover:bg-muted/50 transition-colors" :class="{ 'bg-primary/5': !notification.read_at }">
                                        <div class="flex gap-3">
                                            <div class="shrink-0 mt-1 text-primary">
                                                <MessageCircle class="size-5" v-if="notification.type === 'App\\Notifications\\NewMessage'" />
                                                <ClipboardList class="size-5" v-else-if="notification.type === 'App\\Notifications\\NewSurvey'" />
                                                <Bell class="size-5" v-else />
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm text-foreground">
                                                    <span class="font-semibold">{{ notification.data.title || 'Notification' }}</span>
                                                    {{ notification.data.message }}
                                                </p>
                                                <p class="text-xs text-muted-foreground mt-1">{{ new Date(notification.created_at).toLocaleString() }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <button @click="toggleDarkMode" class="p-2 text-muted-foreground hover:bg-secondary rounded-full transition-colors flex items-center justify-center cursor-pointer border-none bg-transparent">
                        <Moon v-if="appearance === 'light' || appearance === 'system'" class="size-5" />
                        <Sun v-else class="size-5" />
                    </button>
                    <Link href="/settings" class="p-2 text-muted-foreground hover:bg-secondary rounded-full transition-colors flex items-center justify-center">
                        <Settings class="size-5" />
                    </Link>

                    <!-- Interactive User Dropdown -->
                    <div class="relative">
                        <button @click="showUserMenu = !showUserMenu" class="w-9 h-9 rounded-full overflow-hidden border border-border cursor-pointer transition-transform flex items-center justify-center bg-primary/10 text-primary font-bold text-sm">
                            <img v-if="user.avatar" :src="user.avatar" class="w-full h-full object-cover" :alt="user.name" />
                            <span v-else>{{ getInitials(user.name) }}</span>
                        </button>
                        
                        <div v-if="showUserMenu" class="absolute right-0 mt-2 w-56 bg-card border border-border rounded-xl shadow-lg py-2 z-50 animate-in fade-in slide-in-from-top-2 duration-150">
                            <div class="px-4 py-2 border-b border-border">
                                <p class="font-bold text-foreground truncate">{{ user.name }}</p>
                                <p class="text-xs text-muted-foreground truncate">{{ user.email }}</p>
                            </div>
                            <Link href="/profile" class="flex items-center gap-2 px-4 py-2 text-muted-foreground hover:bg-secondary transition-colors text-sm">
                                <User class="size-4" />
                                My Profile
                            </Link>
                            <Link href="/settings" class="flex items-center gap-2 px-4 py-2 text-muted-foreground hover:bg-secondary transition-colors text-sm">
                                <Settings class="size-4" />
                                Settings
                            </Link>
                            <div class="border-t border-border my-1"></div>
                            <Link href="/logout" method="post" as="button" @click="showUserMenu = false" class="w-full flex items-center gap-2 px-4 py-2 text-destructive hover:bg-destructive/10 transition-colors text-sm text-left cursor-pointer border-none bg-transparent">
                                <LogOut class="size-4" />
                                Log out
                            </Link>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content Slot -->
            <main class="flex-1 w-full max-w-7xl mx-auto px-4 md:px-8 py-6 flex flex-col">
                <!-- Breadcrumbs display if provided -->
                <nav v-if="breadcrumbs && breadcrumbs.length > 0" class="flex items-center gap-2 text-xs text-muted-foreground mb-6 select-none">
                    <template v-for="(item, idx) in breadcrumbs" :key="idx">
                        <Link v-if="item.href" :href="item.href" class="hover:text-primary transition-colors font-medium">{{ item.title }}</Link>
                        <span v-else class="text-foreground font-semibold">{{ item.title }}</span>
                        <span v-if="idx < breadcrumbs.length - 1" class="text-border mx-1">/</span>
                    </template>
                </nav>
                
                <slot />
            </main>

            <!-- Floating DM Widget -->
            <div v-if="currentUrl !== '/direct-messages'" class="fixed bottom-6 right-6 z-50 flex flex-col items-end">
                <!-- Expanded DM Box -->
                <div v-if="showDmWidget" class="w-80 sm:w-96 h-[480px] bg-card border border-border rounded-xl shadow-xl flex flex-col mb-4 transition-all duration-300 overflow-hidden text-card-foreground">
                    <!-- Header -->
                    <div class="bg-primary text-primary-foreground p-4 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <MessageCircle class="size-5" />
                            <span class="text-lg font-bold">Direct Messages</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button v-if="activeDmChat" @click="closeActiveChat" class="text-primary-foreground hover:bg-primary-foreground/20 rounded p-1 cursor-pointer border-none bg-transparent flex items-center justify-center">
                                <ArrowLeft class="size-4" />
                            </button>
                            <button @click="toggleDmWidget" class="text-primary-foreground hover:bg-primary-foreground/20 rounded p-1 cursor-pointer border-none bg-transparent flex items-center justify-center">
                                <X class="size-4" />
                            </button>
                        </div>
                    </div>

                    <!-- Contact List View -->
                    <div v-if="!activeDmChat" class="flex-1 overflow-y-auto p-2 divide-y divide-border">
                        <div v-for="contact in dmContacts" :key="contact.id" @click="openChat(contact)" class="flex items-center gap-3 p-3 rounded-lg hover:bg-secondary transition-colors cursor-pointer group">
                            <div class="relative shrink-0">
                                <div class="w-10 h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-sm shrink-0 border border-border">
                                    {{ getInitials(contact.name) }}
                                </div>
                                <div :class="['absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full border-2 border-background', contact.status === 'online' ? 'bg-green-500' : 'bg-muted']"></div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex justify-between items-baseline">
                                    <h4 class="text-sm font-semibold text-foreground truncate group-hover:text-primary transition-colors">{{ contact.name }}</h4>
                                    <span v-if="contact.last_message_time" class="text-[10px] text-muted-foreground select-none">{{ contact.last_message_time }}</span>
                                </div>
                                <p class="text-xs text-muted-foreground truncate">{{ contact.last_message || contact.role }}</p>
                            </div>
                            <div v-if="contact.unread_count > 0" class="bg-destructive text-destructive-foreground text-xs px-1.5 py-0.5 rounded-full shrink-0">
                                {{ contact.unread_count }}
                            </div>
                        </div>
                        <div v-if="dmContacts.length === 0" class="text-center py-12 text-muted-foreground text-xs select-none">
                            <Contact class="size-10 mx-auto text-muted mb-2" />
                            <p>No contacts found.</p>
                        </div>
                    </div>

                    <!-- Active Chat History View -->
                    <div v-else class="flex-1 flex flex-col overflow-hidden bg-secondary/50">
                        <!-- Contact Info Bar -->
                        <div class="bg-card px-4 py-2 border-b border-border flex items-center gap-2">
                            <div class="relative shrink-0">
                                <div class="w-8 h-8 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-xs shrink-0 border border-border">
                                    {{ getInitials(activeDmChat.name) }}
                                </div>
                                <div :class="['absolute bottom-0 right-0 w-2 h-2 rounded-full border-2 border-background', activeDmChat.status === 'online' ? 'bg-green-500' : 'bg-muted']"></div>
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-xs font-semibold text-foreground truncate">{{ activeDmChat.name }}</h4>
                                <p class="text-[10px] text-muted-foreground truncate">{{ activeDmChat.role }}</p>
                            </div>
                        </div>

                        <!-- Messages Container -->
                        <div ref="messagesContainer" class="flex-1 overflow-y-auto p-4 space-y-3 flex flex-col">
                            <div v-for="msg in dmMessages" :key="msg.id" :class="['max-w-[75%] rounded-xl px-3.5 py-2 text-sm shadow-sm flex flex-col', msg.is_mine ? 'bg-primary text-primary-foreground self-end rounded-br-none' : 'bg-card text-card-foreground self-start rounded-bl-none']">
                                <p class="whitespace-pre-wrap leading-relaxed">{{ msg.message }}</p>
                                <span :class="['text-[9px] self-end mt-1', msg.is_mine ? 'text-primary-foreground/60' : 'text-muted-foreground']">{{ msg.time }}</span>
                            </div>
                            <div v-if="dmMessages.length === 0" class="text-center text-muted-foreground text-[11px] py-12 select-none">
                                Start of conversation. Send a message to say hello!
                            </div>
                        </div>

                        <!-- Input Bar -->
                        <div class="bg-card p-3 border-t border-border flex gap-2">
                            <input v-model="newDmMessage" @keyup.enter="sendDmMessage" type="text" class="flex-1 bg-secondary border border-border focus:border-primary rounded-lg px-3 py-1.5 text-xs text-foreground focus:outline-none placeholder-muted-foreground" placeholder="Type a message..." />
                            <button @click="sendDmMessage" class="bg-primary hover:bg-primary/90 text-primary-foreground px-3.5 py-1.5 rounded-lg border-none cursor-pointer flex items-center justify-center transition-colors">
                                <Send class="size-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Floating DM Button -->
                <button @click="toggleDmWidget" class="w-14 h-14 bg-primary text-primary-foreground hover:bg-primary/90 shadow-lg rounded-full flex items-center justify-center cursor-pointer border-none transition-all duration-300 transform hover:scale-105 active:scale-95">
                    <MessageCircle v-if="!showDmWidget" class="size-6" />
                    <X v-else class="size-6" />
                </button>
            </div>
        </SidebarInset>
    </SidebarProvider>
</template>
