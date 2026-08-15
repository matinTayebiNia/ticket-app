<script setup lang="ts">
import { computed, onMounted } from 'vue';
import { faDigits } from '../design/tokens';
import StateCard from '../components/StateCard.vue';
import StatusBadge from '../components/StatusBadge.vue';
import SkeletonRows from '../components/SkeletonRows.vue';
import { useAdminQueue } from '../composables/useAdminQueue';

const props = defineProps<{ stepName: string }>();

const { queue, view, errorMessage, selected, allChecked, toggle, toggleAll, clearSelection, bulkResult, bulkBusy, bulkApprove, clearBulkResult, load } = useAdminQueue();

const selectionCount = computed(() => selected.value.size);

function skippedTitle(id: number): string {
    return queue.value.find((t) => t.id === id)?.tracking_code ?? String(id);
}

onMounted(load);
</script>

<template>
    <section>
        <div style="display: flex; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 20px">
            <div>
                <h1 style="margin: 0; font-size: 20px; font-weight: 700">صف من — {{ props.stepName }}</h1>
                <p style="margin: 4px 0 0; font-size: 13px; color: oklch(0.54 0.015 260)">تیکت‌هایی که منتظر اقدام شما در این مرحله هستند.</p>
            </div>
        </div>

        <div v-if="bulkResult" role="status" style="margin-bottom: 16px; border: 1px solid oklch(0.88 0.03 85); border-radius: 12px; background: oklch(0.985 0.012 85); padding: 16px 18px">
            <div style="display: flex; gap: 10px; align-items: flex-start; flex-wrap: wrap">
                <span aria-hidden="true" style="width: 24px; height: 24px; border-radius: 50%; background: oklch(0.96 0.04 85); border: 1px solid oklch(0.85 0.08 80); color: oklch(0.48 0.1 70); display: grid; place-items: center; font-size: 12px; font-weight: 700; flex: none">!</span>
                <div style="min-width: 0; flex: 1">
                    <p style="margin: 0; font-size: 13.5px; font-weight: 600">{{ faDigits(bulkResult.approved_ticket_ids.length) }} تیکت تأیید شد · {{ faDigits(bulkResult.skipped_ticket_ids.length) }} مورد واجد شرایط نبود</p>
                    <p style="margin: 2px 0 0; font-size: 12.5px; color: oklch(0.5 0.015 260)">نتیجه به‌صورت جزئی اعمال شد؛ موارد ناموفق ممکن است توسط همکار دیگری اقدام شده یا از صف خارج شده باشند.</p>
                    <ul v-if="bulkResult.skipped_ticket_ids.length" style="margin: 10px 0 0; padding: 0; list-style: none; display: grid; gap: 6px">
                        <li v-for="id in bulkResult.skipped_ticket_ids" :key="id" style="font-size: 12.5px">
                            <span dir="ltr" style="font-family: ui-monospace, monospace">{{ skippedTitle(id) }}</span>
                        </li>
                    </ul>
                </div>
                <button type="button" style="margin-inline-start: auto; padding: 6px 12px; border-radius: 7px; border: 1px solid oklch(0.88 0.02 85); background: #fff; cursor: pointer; font-size: 12.5px" @click="clearBulkResult">بستن</button>
            </div>
        </div>

        <SkeletonRows v-if="view === 'loading'" :count="5" label="در حال بارگذاری صف…" />

        <StateCard v-else-if="view === 'error'" kind="error" title="صف بارگذاری نشد" :body="errorMessage">
            <button type="button" style="padding: 9px 16px; border-radius: 8px; border: 1px solid oklch(0.47 0.13 255); background: oklch(0.52 0.13 255); color: #fff; font-weight: 600; cursor: pointer" @click="load">تلاش دوباره</button>
        </StateCard>

        <StateCard v-else-if="view === 'empty'" kind="empty" title="صف شما خالی است" :body="`تیکتی منتظر مرحلهٔ «${props.stepName}» نیست.`" />

        <div v-else>
            <div style="background: #fff; border: 1px solid oklch(0.9 0.006 260); border-radius: 12px; overflow: hidden">
                <div style="display: flex; align-items: center; gap: 12px; padding: 12px 18px; background: oklch(0.975 0.003 260); border-bottom: 1px solid oklch(0.91 0.006 260); flex-wrap: wrap">
                    <label style="display: flex; align-items: center; gap: 9px; font-size: 13px; cursor: pointer">
                        <input type="checkbox" :checked="allChecked" style="width: 16px; height: 16px; accent-color: oklch(0.52 0.13 255); cursor: pointer" @change="toggleAll" />
                        انتخاب همه
                    </label>
                    <span style="font-size: 12.5px; color: oklch(0.54 0.015 260)">{{ faDigits(queue.length) }} تیکت در انتظار اقدام شما</span>
                </div>
                <div
                    v-for="q in queue"
                    :key="q.id"
                    :style="{ display: 'flex', gap: '14px', alignItems: 'flex-start', flexWrap: 'wrap', padding: '15px 18px', borderBottom: '1px solid oklch(0.945 0.004 260)', background: selected.has(q.id) ? 'oklch(0.985 0.012 255)' : '#fff' }"
                >
                    <label style="display: flex; align-items: center; gap: 9px; padding-top: 2px; cursor: pointer">
                        <input type="checkbox" :checked="selected.has(q.id)" :aria-label="`انتخاب تیکت ${q.tracking_code}`" style="width: 16px; height: 16px; accent-color: oklch(0.52 0.13 255); cursor: pointer" @change="toggle(q.id)" />
                    </label>
                    <div style="min-width: 200px; flex: 1 1 300px">
                        <a :href="`/admin/tickets/${q.id}`" dir="ltr" style="font-family: ui-monospace, monospace; font-size: 12.5px; display: inline-block">{{ q.tracking_code }}</a>
                        <div style="font-size: 13.5px; font-weight: 500; margin-top: 2px; text-wrap: pretty">{{ q.title }}</div>
                    </div>
                    <StatusBadge :status="q.status" :step-name="props.stepName" />
                    <a :href="`/admin/tickets/${q.id}`" style="margin-inline-start: auto; padding: 7px 13px; border-radius: 7px; border: 1px solid oklch(0.86 0.008 260); background: #fff; text-decoration: none; color: inherit; font-size: 12.5px; font-weight: 500">بررسی</a>
                </div>
            </div>

            <div v-if="selectionCount > 0" role="region" aria-label="اقدام گروهی" style="position: sticky; bottom: 18px; z-index: 30; margin-top: 18px; background: oklch(0.22 0.015 260); color: oklch(0.97 0.003 260); border-radius: 12px; padding: 12px 16px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap; box-shadow: 0 8px 24px -8px oklch(0.3 0.02 260 / 0.45)">
                <span aria-live="polite" style="font-size: 13.5px; font-weight: 500">{{ faDigits(selectionCount) }} تیکت انتخاب شده</span>
                <div style="margin-inline-start: auto; display: flex; gap: 8px; flex-wrap: wrap">
                    <button type="button" style="padding: 9px 14px; border-radius: 8px; border: 1px solid oklch(0.38 0.015 260); background: transparent; color: oklch(0.9 0.005 260); cursor: pointer; font-size: 13px" @click="clearSelection">پاک کردن انتخاب</button>
                    <button type="button" :disabled="bulkBusy" style="padding: 9px 16px; border-radius: 8px; border: 1px solid oklch(0.47 0.13 255); background: oklch(0.55 0.13 255); color: #fff; cursor: pointer; font-size: 13px; font-weight: 600" @click="bulkApprove">
                        {{ bulkBusy ? 'در حال ارسال…' : `تأیید ${faDigits(selectionCount)} مورد انتخاب‌شده` }}
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>
