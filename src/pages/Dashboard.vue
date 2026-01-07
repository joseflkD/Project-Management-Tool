<script setup>
import { ref, computed, reactive, provide } from 'vue'
import Sidebar from '../components/sidebar/Sidebar.vue'
import Header from '../components/header/Header.vue'

const isSidebarOpen = ref(true)

// Make toggleSidebar available for child components
provide('toggleSidebar', toggleSidebar)
// User name (can come from your auth/user state)
const userName = 'Leenux'
// Compute greeting based on current hour
const greeting = ref('')
const setGreeting = () => {
    const hour = new Date().getHours()
    if (hour >= 5 && hour < 12) {
        greeting.value = 'Good Morning'
    } else if (hour >= 12 && hour < 17) {
        greeting.value = 'Good Afternoon'
    } else if (hour >= 17 && hour < 21) {
        greeting.value = 'Good Evening'
    } else {
        greeting.value = 'Good Night'
    }
}

function toggleSidebar() {
    isSidebarOpen.value = !isSidebarOpen.value
    console.log(isSidebarOpen.value)
}

// Simulated chart data: remaining tasks per day
const burnDownData = [
    { day: 1, value: 42 },
    { day: 2, value: 36 },
    { day: 3, value: 30 },
    { day: 4, value: 25 },
    { day: 5, value: 20 },
    { day: 6, value: 12 },
    { day: 7, value: 8 },
    { day: 8, value: 4 },
    { day: 9, value: 2 },
    { day: 10, value: 0 },
]

const maxX = 100   // SVG width
const maxY = 50    // SVG height
const stepX = maxX / (burnDownData.length - 1)

// Actual chart path
const chartPath = computed(() => {
    let path = `M0 ${maxY - burnDownData[0].value}`
    for (let i = 1; i < burnDownData.length; i++) {
        const x = stepX * i
        const y = maxY - burnDownData[i].value
        path += ` L${x} ${y}`
    }
    return path
})

// Ideal line: linear slope from first value to last value
const idealPath = computed(() => {
    const startY = maxY - burnDownData[0].value
    const endY = maxY - burnDownData[burnDownData.length - 1].value
    return `M0 ${startY} L${maxX} ${endY}`
})

// Kanban data
const kanbanData = reactive([
    {
        column: 'To Do',
        color: 'text-text-secondary',
        count: 2,
        tasks: [
            {
                code: 'DEV-102',
                codeColor: 'bg-blue-400/10 text-blue-400',
                title: 'Update authentication logic for OAuth2',
                avatars: [
                    'https://lh3.googleusercontent.com/aida-public/AB6AXuAe3EdR6oNVtJOAfC9HZfh6hRiPU8Au64lIzUYORh7eouO-WtDihf3H2-G7csOZD8JHk4KgY52yeujhgdd6Va0nYV-gVtyPPaSot7n0Y6LFrUrbgIC6jiukKgYN3F7viVXCGxBOPpgcJORFfoMW65NGG4HBLQ5US64wnp3THECVXwcQF7LReCvtf2uANUI7OuPx2tgL5zcN0udzOM6XaY3K4u65p2vcUmh42HlUqkRwJzJ8L686cy61A59ohLEilN37YuUplob2ilQ',
                ],
                flagColor: 'text-text-secondary',
            },
            {
                code: 'DES-40',
                codeColor: 'bg-purple-400/10 text-purple-400',
                title: 'Refactor user settings modal UI',
                avatars: [
                    'https://lh3.googleusercontent.com/aida-public/AB6AXuCI7zjK2y-hdzY166e16wq4Be_YGahciZt1ZIiT4Em1kfHQBT52qnZDWVVQ8dxOU_w3XCZhtIvNnMfyMhU-yflmoj5kB3F2G8vVnqRsgy18u2x2e7SmIbOFa6bjErM27dw4rZB-r7LgiJ_Ad5mV2a9-QYvoc3sdkDWr6IK6n48Y-mt1NDXhjnZs5on3n3mqu6sy9iwhNCJg55w2plDe6aXQg6pA6J2yi_uLWAC7ubamsS3-zl61MCh4I7vVOF-vKSCs7mQ8nohD_sA',
                ],
                flagColor: 'text-orange-400',
            },
        ],
    },
    {
        column: 'In Progress',
        color: 'text-primary',
        count: 1,
        tasks: [
            {
                code: 'DEV-88',
                codeColor: 'bg-primary/20 text-primary',
                title: 'Integrate Stripe payment gateway API',
                avatars: [
                    'https://lh3.googleusercontent.com/aida-public/AB6AXuDEHxQs_m9s6EnFlGlKjfGBa4WxpgakegqKAprEWyAGAibuGOumao2XEi5tqZGUh4Fk4LvbKSgti5d4g5fb6XNv47jgCxvfzMyg9iuSBzafGCIwKQdeVJcyEJhrO8ohSyiGR50dz_ivXBPviht2Bgm1L4W-K4-99k4C2o2JmylYxvIuB_KHOnrz2j4F9ejhI7X9g02IhPUhANFu8iuWZSdRq-OzG2NegpnR3c0uEnNt9DaeRYTqMHYGb6xtIGWUDBgVPFA9VnK5Sus',
                    'https://lh3.googleusercontent.com/aida-public/AB6AXuBJprbaHkjc5WSqIEaeDe47_RY_5WxO5xzxuvzBqo9mjZmQE2CfjPbgicdgSjfjtchFoLZpKwvzwFqBzNvfPk5gcnofhWnJ0sCIrma-ZTJjbs_Dm6hXaLR3U9fUikwCuaDIGpTdaB0p42j0enoPl4O26W8bWrD1aWITqusYM8uEft5LceA7vPH8rdwhgHsCjwUgKF6cQFxTd5I2RyXicq_hDjIGVUbdvcpcN5gR2WmbzCcQ9pArZwoJQ-dZOTF52f1mUgMhT_QDbfQ',
                ],
                flagColor: 'text-text-secondary',
                timeLeft: '2d left',
            },
        ],
    },
    {
        column: 'Review',
        color: 'text-yellow-500',
        count: 1,
        tasks: [
            {
                code: 'QA-12',
                codeColor: 'bg-green-400/10 text-green-400',
                title: 'Fix mobile navigation z-index issue',
                avatars: [
                    'https://lh3.googleusercontent.com/aida-public/AB6AXuC4cHz1SFeobeexaBlvuP6XG2XlyFhHZCzLjT1tKu6_BhOjwz9bhvOAUAsZDonkllo9wTOHxYOvfjMQqsUSju8bKdKZdXPtEbw6jYpLZ8kK8z1F_kb9Zcf7Ai64_uIdSaJuguWkNAlNIez2Nxg4bj_GORLb19KNhkTnRGwxGurEjX9AkcS2lIKh2SZcXYTj2A0zNkIqV714kPYnoRriPte7umREzjkicB81cxJfD9LLiGF6ZXMlTgXQSsw4GbsmEaufo01qRwRvqrQ',
                ],
                comments: 3,
            },
        ],
    },
])

// Team activity feed static data
const feedData = reactive([
    {
        avatar: 'https://lh3.googleusercontent.com/aida-public/AB6AXuADXe0wInR3KoJlumgKZpfEaeU_5W1o3tfJqHAtM1AgExLOzERuEm3jjyH13Achs007Vq1N0PvhZ5JTol-T1dTwE8KIrGQkgZMbmiX3hNQB7boXIfi38T3bSEfAGRhKz5TLUGoFXEBZsXrx1JJCUzxfeIMHwnXa7DdLoEVMmKC8U86UpWmZMsTlH-5r1Wei8G0bWN9ule5PRJrRiFtXg8aFIjkdkZbGIIlk2eg4azfIQQeLV_Lg79sTMrbDglTu01-n3Qaj9WphJVg',
        name: 'James',
        action: 'pushed to',
        target: 'feature/auth',
        targetClass: 'text-primary cursor-pointer hover:underline',
        time: '2m ago',
        message: null,
        icon: null,
    },
    {
        avatar: 'https://lh3.googleusercontent.com/aida-public/AB6AXuCBlM0dEYH1wqzW70usI9AU3212FPbKX2C2v1tPKrB3RJ3jmdEN8pjLGpIxEvRKPg-FUKiBQ6wrWJI9IzNvEWDEOB7Z3SS8DVgdNFgkYsuFTmHOQIs38s6fMmpah0B1H4R-gbnERyX6CeP2frpuZtSLT798e5yye_BdiMKyfMTT-IlSgDhVC5qtOFoUMVZ2id3WUgGhyOFtpiNgqVwbf0VwE_891_fXvyQlZz86sRKBbqvKx3vZp20tFJJiNkoJVz6CiUpNG3UwKls',
        name: 'Sarah',
        action: 'commented on',
        target: 'DEV-102',
        targetClass: 'text-white font-medium',
        time: '1h ago',
        message: '"I think we need to update the schema first..."',
        icon: null,
    },
    {
        avatar: null,
        name: null,
        action: 'Release v2.1.0 was deployed successfully.',
        time: '3h ago',
        icon: 'check',
        iconColor: 'text-green-500',
    },
])

// Deadlines static data
const deadlinesData = reactive([
    { title: 'Beta Release', date: 'Mar 24, 2026', priority: 'HIGH', color: 'red' },
    { title: 'Client Demo', date: 'Feb 26, 2026', priority: 'MED', color: 'yellow' },
    { title: 'Design Review', date: 'Jan 28, 2026', priority: 'LOW', color: 'blue' },
])
// Initialize on load
setGreeting()
</script>

<template>
    <div
        class="flex h-screen bg-background-light dark:bg-background-dark text-slate-900 dark:text-white font-display overflow-hidden antialiased">
        <!-- Reusable Sidebar -->
        <Sidebar :is-open="isSidebarOpen" />

        <!-- Main Content -->
        <div class="flex-1 flex flex-col h-full overflow-hidden relative">
            <!-- Reusable Header -->
            <Header pageTitle="Overview" />

            <!-- Scrollable Content -->
            <main class="flex-1 overflow-y-auto custom-scrollbar p-6 lg:px-10 space-y-8">
                <!-- Greeting & Action -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4">
                    <div>
                        <h1 class="text-3xl font-bold text-white tracking-tight">{{ greeting }}, {{ userName }}</h1>
                        <p class="text-text-secondary mt-1">Here is the latest update on your active sprints.</p>
                    </div>
                    <button
                        class="flex items-center gap-2 px-4 py-2.5 bg-primary hover:bg-primary/90 text-white text-sm font-semibold rounded-lg shadow-lg shadow-primary/20 transition-all active:scale-95">
                        <span class="material-symbols-outlined text-[18px]">add</span>
                        Create New Task
                    </button>
                </div>

                <!-- KPI Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div
                        class="bg-card-dark rounded-xl p-5 border border-border-dark flex flex-col gap-1 relative overflow-hidden group">
                        <div class="absolute right-0 top-0 p-4 opacity-40 group-hover:opacity-20 transition-opacity">
                            <span class="material-symbols-outlined text-7xl! text-[#0bda5e]">speed</span>
                        </div>
                        <p class="text-text-secondary text-sm font-medium">Sprint Velocity</p>
                        <div class="flex items-end gap-3 mt-1">
                            <p class="text-white text-3xl font-bold">42 pts</p>
                            <span
                                class="flex items-center text-[#0bda5e] text-xs font-semibold bg-[#0bda5e]/10 px-2 py-1 rounded-md mb-1">
                                <span class="material-symbols-outlined text-[14px] mr-1">trending_up</span>+12%
                            </span>
                        </div>
                    </div>
                    <div
                        class="bg-card-dark rounded-xl p-5 border border-border-dark flex flex-col gap-1 relative overflow-hidden group">
                        <div class="absolute right-0 top-0 p-4 opacity-40 group-hover:opacity-20 transition-opacity">
                            <span class="material-symbols-outlined text-7xl! text-red-500">bug_report</span>
                        </div>
                        <p class="text-text-secondary text-sm font-medium">Open Bugs</p>
                        <div class="flex items-end gap-3 mt-1">
                            <p class="text-white text-3xl font-bold">8</p>
                            <span class="text-red-400 text-sm font-medium mb-1">3 Critical Priority</span>
                        </div>
                    </div>
                    <div
                        class="bg-card-dark rounded-xl p-5 border border-border-dark flex flex-col gap-1 relative overflow-hidden group">
                        <div class="absolute right-0 top-0 p-4 opacity-40 group-hover:opacity-20 transition-opacity">
                            <span class="material-symbols-outlined text-7xl! text-blue-400">rocket_launch</span>
                        </div>
                        <p class="text-text-secondary text-sm font-medium">Active Projects</p>
                        <div class="flex items-end gap-3 mt-1">
                            <p class="text-white text-3xl font-bold">4</p>
                            <span class="text-blue-400 text-sm font-medium mb-1">All on track</span>
                        </div>
                    </div>
                </div>

                <!-- Sprint Burndown Chart -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Burn Down Chart -->
                    <div class="bg-card-dark rounded-xl border border-border-dark p-6 flex flex-col justify-between">
                        <!-- Header -->
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="text-white font-semibold text-lg">Sprint Burn-down</h3>
                                <p class="text-text-secondary text-sm">85% Completed</p>
                            </div>
                            <button class="text-text-secondary hover:text-white">
                                <span class="material-symbols-outlined">more_horiz</span>
                            </button>
                        </div>

                        <!-- Chart SVG -->
                        <div class="relative h-48 w-full mt-2">
                            <svg class="w-full h-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 100 50">
                                <!-- Grid Lines -->
                                <line stroke="#292e38" stroke-width="0.5" x1="0" x2="100" y1="0" y2="0"></line>
                                <line stroke="#292e38" stroke-width="0.5" x1="0" x2="100" y1="25" y2="25"></line>
                                <line stroke="#292e38" stroke-width="0.5" x1="0" x2="100" y1="50" y2="50"></line>

                                <!-- Ideal line -->
                                <path :d="idealPath" fill="none" stroke="#9da6b8" stroke-dasharray="2,2"
                                    stroke-width="1"></path>

                                <!-- Chart line -->
                                <path :d="chartPath" fill="none" stroke="#306ee8" stroke-linecap="round"
                                    stroke-width="2"></path>

                                <!-- Gradient fill below chart line -->
                                <defs>
                                    <linearGradient id="chartGradient" x1="0" x2="0" y1="0" y2="1">
                                        <stop offset="0%" stop-color="#306ee8" stop-opacity="0.2"></stop>
                                        <stop offset="100%" stop-color="#306ee8" stop-opacity="0"></stop>
                                    </linearGradient>
                                </defs>
                                <path :d="chartPath + ' L100 50 L0 50 Z'" fill="url(#chartGradient)"></path>
                            </svg>
                        </div>

                        <!-- X-axis Labels -->
                        <div
                            class="flex justify-between text-xs text-text-secondary font-medium mt-4 pt-4 border-t border-border-dark">
                            <span v-for="point in burnDownData" :key="point.day">Day {{ point.day }}</span>
                        </div>
                    </div>

                    <!-- Task Distribution -->
                    <div class="bg-card-dark rounded-xl border border-border-dark p-6">
                        <div class="flex justify-between items-start mb-6">
                            <div>
                                <h3 class="text-white font-semibold text-lg">Task Distribution</h3>
                                <p class="text-text-secondary text-sm">24 Active Tasks</p>
                            </div>
                            <button class="text-text-secondary hover:text-white">
                                <span class="material-symbols-outlined">filter_list</span>
                            </button>
                        </div>
                        <div class="space-y-5">
                            <div class="grid grid-cols-[80px_1fr_40px] items-center gap-4">
                                <span class="text-sm font-medium text-text-secondary">To Do</span>
                                <div class="h-2.5 w-full bg-[#292e38] rounded-full overflow-hidden">
                                    <div class="h-full bg-blue-300 rounded-full" style="width: 35%"></div>
                                </div>
                                <span class="text-sm font-bold text-white text-right">8</span>
                            </div>
                            <div class="grid grid-cols-[80px_1fr_40px] items-center gap-4">
                                <span class="text-sm font-medium text-text-secondary">In Prog</span>
                                <div class="h-2.5 w-full bg-[#292e38] rounded-full overflow-hidden">
                                    <div class="h-full bg-primary rounded-full" style="width: 55%"></div>
                                </div>
                                <span class="text-sm font-bold text-white text-right">12</span>
                            </div>
                            <div class="grid grid-cols-[80px_1fr_40px] items-center gap-4">
                                <span class="text-sm font-medium text-text-secondary">Review</span>
                                <div class="h-2.5 w-full bg-[#292e38] rounded-full overflow-hidden">
                                    <div class="h-full bg-yellow-500 rounded-full" style="width: 15%"></div>
                                </div>
                                <span class="text-sm font-bold text-white text-right">3</span>
                            </div>
                            <div class="grid grid-cols-[80px_1fr_40px] items-center gap-4">
                                <span class="text-sm font-medium text-text-secondary">Done</span>
                                <div class="h-2.5 w-full bg-[#292e38] rounded-full overflow-hidden">
                                    <div class="h-full bg-green-500 rounded-full" style="width: 45%"></div>
                                </div>
                                <span class="text-sm font-bold text-white text-right">14</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kanban & Feed Sections -->
                <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 pb-6">
                    <div class="xl:col-span-2 flex flex-col gap-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-white text-lg font-bold">My Active Tasks</h3>
                            <a class="text-primary text-sm font-semibold hover:underline" href="#">View Board</a>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 h-full">
                            <div v-for="column in kanbanData" :key="column.column" class="flex flex-col gap-3">
                                <div class="flex items-center justify-between px-1">
                                    <span :class="['text-xs font-bold uppercase tracking-wider', column.color]">{{
                                        column.column }}</span>
                                    <span class="bg-[#292e38] text-white text-xs px-2 py-0.5 rounded-full">{{
                                        column.count }}</span>
                                </div>
                                <div v-for="task in column.tasks" :key="task.code"
                                    :class="['p-3 rounded-lg shadow-sm transition-colors cursor-pointer group',
                                        column.column === 'In Progress' ? 'bg-[#1e2430] border border-primary/40 relative overflow-hidden' : 'bg-card-dark border border-border-dark hover:border-primary/50']">
                                    <!-- Active line for In Progress -->
                                    <div v-if="column.column === 'In Progress'"
                                        class="absolute left-0 top-0 bottom-0 w-1 bg-primary"></div>
                                    <div class="flex justify-between items-start mb-2"
                                        :class="column.column === 'In Progress' ? 'pl-2' : ''">
                                        <span
                                            :class="['text-[10px] font-bold px-1.5 py-0.5 rounded', task.codeColor]">{{
                                                task.code }}</span>
                                        <span
                                            class="material-symbols-outlined text-text-secondary text-[16px] opacity-0 group-hover:opacity-100">edit</span>
                                    </div>
                                    <p
                                        :class="['text-sm font-medium leading-snug mb-3', column.column === 'In Progress' ? 'text-white pl-2' : 'text-white']">
                                        {{ task.title }}</p>
                                    <div class="flex items-center justify-between mt-auto"
                                        :class="column.column === 'In Progress' ? 'pl-2' : ''">
                                        <div class="flex -space-x-2">
                                            <div v-for="(avatar, idx) in task.avatars" :key="idx"
                                                class="size-6 rounded-full bg-cover bg-center border border-card-dark"
                                                :style="{ backgroundImage: 'url(' + avatar + ')' }"></div>
                                        </div>
                                        <span v-if="task.timeLeft" class="text-xs font-mono text-text-secondary">{{
                                            task.timeLeft }}</span>
                                        <div v-else-if="task.comments"
                                            class="flex items-center gap-1 text-text-secondary">
                                            <span class="material-symbols-outlined text-[14px]">chat_bubble</span>
                                            <span class="text-xs">{{ task.comments }}</span>
                                        </div>
                                        <span v-else class="material-symbols-outlined text-[16px]"
                                            :class="task.flagColor">flag</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Sidebar -->
                    <div class="flex flex-col gap-6">
                        <!-- Activity Feed -->
                        <div class="bg-card-dark border border-border-dark rounded-xl p-5 flex-1">
                            <h3 class="text-white text-base font-bold mb-4">Team Activity</h3>
                            <div class="flex flex-col gap-4">
                                <div v-for="(feed, idx) in feedData" :key="idx" class="flex gap-3">
                                    <div v-if="feed.avatar" class="size-8 rounded-full bg-cover bg-center shrink-0"
                                        :style="{ backgroundImage: 'url(' + feed.avatar + ')' }"></div>
                                    <div v-else
                                        class="size-8 flex items-center justify-center rounded-full bg-green-500/20 text-green-500 shrink-0">
                                        <span class="material-symbols-outlined text-sm">{{ feed.icon }}</span>
                                    </div>
                                    <div class="flex flex-col">
                                        <p v-if="feed.message" class="text-sm text-text-secondary">
                                            <span class="text-white font-medium">{{ feed.name }}</span> {{ feed.action
                                            }} <span :class="feed.targetClass">{{ feed.target }}</span>
                                        </p>
                                        <p v-else class="text-sm text-text-secondary">{{ feed.action }}</p>

                                        <div v-if="feed.message"
                                            class="bg-[#111318] p-2 rounded text-xs text-text-secondary italic mt-1 border border-border-dark">
                                            {{ feed.message }}</div>
                                        <p class="text-xs text-text-secondary mt-0.5">{{ feed.time }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Upcoming Deadlines -->
                        <div class="bg-card-dark border border-border-dark rounded-xl p-5">
                            <div class="flex justify-between items-center mb-4">
                                <h3 class="text-white text-base font-bold">Deadlines</h3>
                                <span class="text-xs text-text-secondary">Next 7 days</span>
                            </div>
                            <div class="flex flex-col gap-3">
                                <div v-for="(deadline, idx) in deadlinesData" :key="idx"
                                    class="flex items-center justify-between p-2 hover:bg-[#292e38] rounded-lg transition-colors cursor-pointer group">
                                    <div class="flex flex-col">
                                        <span
                                            :class="['text-sm font-medium group-hover:text-primary transition-colors text-white']">{{
                                                deadline.title }}</span>
                                        <span class="text-xs text-text-secondary">{{ deadline.date }}</span>
                                    </div>
                                    <span :class="['px-2 py-1 rounded text-[10px] font-bold border',
                                        deadline.color === 'red' ? 'bg-red-500/10 text-red-500 border-red-500/20' :
                                            deadline.color === 'yellow' ? 'bg-yellow-500/10 text-yellow-500 border-yellow-500/20' :
                                                'bg-blue-400/10 text-blue-400 border-blue-400/20']">{{
                                                    deadline.priority }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</template>