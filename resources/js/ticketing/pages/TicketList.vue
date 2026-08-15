<script setup lang="ts">
import { onMounted } from 'vue';
import { faDigits, pill, type TicketStatusValue } from '../design/tokens';
import StateCard from '../components/StateCard.vue';
import StatusBadge from '../components/StatusBadge.vue';
import SkeletonRows from '../components/SkeletonRows.vue';
import { useTicketList } from '../composables/useTicketList';

const { tickets, meta, view, errorMessage, filter, goToPage, setFilter, load } = useTicketList();

const filters: Array<{ key: TicketStatusValue | 'all'; label: string }> = [
    { key: 'all', label: 'همه' },
    { key: 'pending', label: 'در انتظار' },
    { key: 'dispatching', label: 'در حال ارسال' },
    { key: 'dispatched', label: 'ارسال شده' },
    { key: 'rejected', label: 'رد شده' },
    { key: 'dispatch_failed', label: 'خطا در ارسال' },
];

onMounted(load);
</script>

<template>
    <section>
        <div class="mb-5 flex flex-wrap items-end gap-4">
            <div>
                <h1 class="m-0 text-xl font-bold">تیکت‌های من</h1>
                <p class="mt-1 text-[13px] text-muted">پیگیری تیکت‌های ثبت‌شده و مرحلهٔ جاری تأیید هرکدام.</p>
            </div>
            <a href="/tickets/create" class="btn-primary ms-auto no-underline">تیکت جدید</a>
        </div>

        <div role="group" aria-label="پالایش بر اساس وضعیت" class="mb-4 flex flex-wrap gap-1.5">
            <button
                v-for="f in filters"
                :key="f.key"
                type="button"
                :aria-pressed="filter === f.key"
                class="filter-pill"
                :class="pill(filter === f.key)"
                @click="setFilter(f.key)"
            >
                {{ f.label }}
            </button>
        </div>

        <SkeletonRows v-if="view === 'loading'" label="در حال بارگذاری تیکت‌ها…" />

        <StateCard v-else-if="view === 'error'" kind="error" title="فهرست تیکت‌ها بارگذاری نشد" :body="errorMessage">
            <button type="button" class="btn-primary" @click="load">تلاش دوباره</button>
        </StateCard>

        <StateCard
            v-else-if="view === 'empty'"
            kind="empty"
            :title="filter === 'all' ? 'هنوز تیکتی ثبت نکرده‌اید' : 'تیکتی با این وضعیت نیست'"
            :body="filter === 'all' ? 'نخستین تیکت خود را ثبت کنید؛ کد رهگیری بلافاصله صادر می‌شود و می‌توانید مرحلهٔ تأیید را دنبال کنید.' : 'پالایهٔ فعلی نتیجه‌ای ندارد. پالایه را بردارید یا تیکت جدیدی ثبت کنید.'"
        >
            <a href="/tickets/create" class="btn-primary no-underline">ثبت تیکت جدید</a>
            <button v-if="filter !== 'all'" type="button" class="btn-ghost" @click="setFilter('all')">حذف پالایه</button>
        </StateCard>

        <div v-else class="list-card">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] border-collapse text-right">
                    <thead>
                        <tr class="bg-[oklch(0.975_0.003_260)]">
                            <th scope="col" class="table-th">کد رهگیری</th>
                            <th scope="col" class="table-th">عنوان</th>
                            <th scope="col" class="table-th">وضعیت</th>
                            <th scope="col" class="table-th">تاریخ ثبت</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="t in tickets" :key="t.id" class="border-b border-[oklch(0.945_0.004_260)]">
                            <td class="px-[18px] py-[15px] align-middle">
                                <a :href="`/tickets/${t.id}`" dir="ltr" class="inline-block font-mono text-[12.5px]">{{ t.tracking_code }}</a>
                            </td>
                            <td class="max-w-[340px] px-[18px] py-[15px] align-middle font-medium">{{ t.title }}</td>
                            <td class="px-[18px] py-[15px] align-middle">
                                <StatusBadge :status="t.status" />
                            </td>
                            <td class="whitespace-nowrap px-[18px] py-[15px] align-middle text-[13px] text-muted">{{ new Date(t.created_at).toLocaleDateString('fa-IR') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="meta" class="flex flex-wrap items-center gap-3 border-t border-[oklch(0.94_0.004_260)] bg-page-bg px-[18px] py-3">
                <span class="text-[12.5px] text-muted">نمایش صفحهٔ {{ faDigits(meta.current_page) }} از {{ faDigits(meta.last_page) }} · {{ faDigits(meta.total) }} تیکت</span>
                <nav aria-label="صفحه‌بندی" class="ms-auto flex items-center gap-1">
                    <button type="button" :disabled="meta.current_page <= 1" class="cursor-pointer rounded-[7px] border border-[oklch(0.88_0.008_260)] bg-white px-3 py-1.5 text-[13px]" @click="goToPage(meta.current_page - 1)">قبلی</button>
                    <button type="button" :disabled="meta.current_page >= meta.last_page" class="cursor-pointer rounded-[7px] border border-[oklch(0.88_0.008_260)] bg-white px-3 py-1.5 text-[13px]" @click="goToPage(meta.current_page + 1)">بعدی</button>
                </nav>
            </div>
        </div>
    </section>
</template>
