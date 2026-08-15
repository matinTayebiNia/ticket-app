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
        <div style="display: flex; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 20px">
            <div>
                <h1 style="margin: 0; font-size: 20px; font-weight: 700">تیکت‌های من</h1>
                <p style="margin: 4px 0 0; font-size: 13px; color: oklch(0.54 0.015 260)">پیگیری تیکت‌های ثبت‌شده و مرحلهٔ جاری تأیید هرکدام.</p>
            </div>
            <a
                href="/tickets/create"
                style="margin-inline-start: auto; padding: 10px 16px; border-radius: 8px; border: 1px solid oklch(0.47 0.13 255); background: oklch(0.52 0.13 255); color: #fff; font-weight: 600; text-decoration: none"
                >تیکت جدید</a
            >
        </div>

        <div role="group" aria-label="پالایش بر اساس وضعیت" style="display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 16px">
            <button
                v-for="f in filters"
                :key="f.key"
                type="button"
                :aria-pressed="filter === f.key"
                :style="{
                    padding: '6px 12px',
                    borderRadius: '999px',
                    cursor: 'pointer',
                    fontSize: '13px',
                    fontWeight: pill(filter === f.key).fw,
                    background: pill(filter === f.key).bg,
                    color: pill(filter === f.key).fg,
                    border: `1px solid ${pill(filter === f.key).bd}`,
                }"
                @click="setFilter(f.key)"
            >
                {{ f.label }}
            </button>
        </div>

        <SkeletonRows v-if="view === 'loading'" label="در حال بارگذاری تیکت‌ها…" />

        <StateCard v-else-if="view === 'error'" kind="error" title="فهرست تیکت‌ها بارگذاری نشد" :body="errorMessage">
            <button type="button" style="padding: 9px 16px; border-radius: 8px; border: 1px solid oklch(0.47 0.13 255); background: oklch(0.52 0.13 255); color: #fff; font-weight: 600; cursor: pointer" @click="load">تلاش دوباره</button>
        </StateCard>

        <StateCard
            v-else-if="view === 'empty'"
            kind="empty"
            :title="filter === 'all' ? 'هنوز تیکتی ثبت نکرده‌اید' : 'تیکتی با این وضعیت نیست'"
            :body="filter === 'all' ? 'نخستین تیکت خود را ثبت کنید؛ کد رهگیری بلافاصله صادر می‌شود و می‌توانید مرحلهٔ تأیید را دنبال کنید.' : 'پالایهٔ فعلی نتیجه‌ای ندارد. پالایه را بردارید یا تیکت جدیدی ثبت کنید.'"
        >
            <a href="/tickets/create" style="padding: 9px 16px; border-radius: 8px; border: 1px solid oklch(0.47 0.13 255); background: oklch(0.52 0.13 255); color: #fff; font-weight: 600; text-decoration: none">ثبت تیکت جدید</a>
            <button v-if="filter !== 'all'" type="button" style="padding: 9px 16px; border-radius: 8px; border: 1px solid oklch(0.86 0.008 260); background: #fff; cursor: pointer" @click="setFilter('all')">حذف پالایه</button>
        </StateCard>

        <div v-else style="background: #fff; border: 1px solid oklch(0.9 0.006 260); border-radius: 12px; overflow: hidden">
            <div style="overflow-x: auto">
                <table style="width: 100%; min-width: 620px; border-collapse: collapse; text-align: right">
                    <thead>
                        <tr style="background: oklch(0.975 0.003 260)">
                            <th scope="col" style="text-align: right; font-size: 12px; font-weight: 600; color: oklch(0.5 0.015 260); padding: 11px 18px; border-bottom: 1px solid oklch(0.91 0.006 260)">کد رهگیری</th>
                            <th scope="col" style="text-align: right; font-size: 12px; font-weight: 600; color: oklch(0.5 0.015 260); padding: 11px 18px; border-bottom: 1px solid oklch(0.91 0.006 260)">عنوان</th>
                            <th scope="col" style="text-align: right; font-size: 12px; font-weight: 600; color: oklch(0.5 0.015 260); padding: 11px 18px; border-bottom: 1px solid oklch(0.91 0.006 260)">وضعیت</th>
                            <th scope="col" style="text-align: right; font-size: 12px; font-weight: 600; color: oklch(0.5 0.015 260); padding: 11px 18px; border-bottom: 1px solid oklch(0.91 0.006 260)">تاریخ ثبت</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="t in tickets" :key="t.id" style="border-bottom: 1px solid oklch(0.945 0.004 260)">
                            <td style="padding: 15px 18px; vertical-align: middle">
                                <a :href="`/tickets/${t.id}`" dir="ltr" style="font-family: ui-monospace, monospace; font-size: 12.5px; display: inline-block">{{ t.tracking_code }}</a>
                            </td>
                            <td style="padding: 15px 18px; vertical-align: middle; font-weight: 500; max-width: 340px">{{ t.title }}</td>
                            <td style="padding: 15px 18px; vertical-align: middle">
                                <StatusBadge :status="t.status" />
                            </td>
                            <td style="padding: 15px 18px; vertical-align: middle; font-size: 13px; color: oklch(0.54 0.015 260); white-space: nowrap">{{ new Date(t.created_at).toLocaleDateString('fa-IR') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="meta" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 12px 18px; background: oklch(0.985 0.002 260); border-top: 1px solid oklch(0.94 0.004 260)">
                <span style="font-size: 12.5px; color: oklch(0.54 0.015 260)">نمایش صفحهٔ {{ faDigits(meta.current_page) }} از {{ faDigits(meta.last_page) }} · {{ faDigits(meta.total) }} تیکت</span>
                <nav aria-label="صفحه‌بندی" style="margin-inline-start: auto; display: flex; gap: 4px; align-items: center">
                    <button type="button" :disabled="meta.current_page <= 1" style="padding: 6px 12px; border-radius: 7px; border: 1px solid oklch(0.88 0.008 260); background: #fff; cursor: pointer; font-size: 13px" @click="goToPage(meta.current_page - 1)">قبلی</button>
                    <button type="button" :disabled="meta.current_page >= meta.last_page" style="padding: 6px 12px; border-radius: 7px; border: 1px solid oklch(0.88 0.008 260); background: #fff; cursor: pointer; font-size: 13px" @click="goToPage(meta.current_page + 1)">بعدی</button>
                </nav>
            </div>
        </div>
    </section>
</template>
