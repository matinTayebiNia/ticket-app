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
        <div class="mb-5 flex flex-wrap items-end gap-4">
            <div>
                <h1 class="m-0 text-xl font-bold">صف من — {{ props.stepName }}</h1>
                <p class="mt-1 text-[13px] text-muted">تیکت‌هایی که منتظر اقدام شما در این مرحله هستند.</p>
            </div>
        </div>

        <div v-if="bulkResult" role="status" class="mb-4 rounded-xl border border-tone-amber-bd bg-tone-amber-bg px-[18px] py-4">
            <div class="flex flex-wrap items-start gap-2.5">
                <span aria-hidden="true" class="grid h-6 w-6 flex-none place-items-center rounded-full border border-tone-amber-bd bg-tone-amber-bg text-xs font-bold text-tone-amber-fg">!</span>
                <div class="min-w-0 flex-1">
                    <p class="m-0 text-[13.5px] font-semibold">{{ faDigits(bulkResult.approved_ticket_ids.length) }} تیکت تأیید شد · {{ faDigits(bulkResult.skipped_ticket_ids.length) }} مورد واجد شرایط نبود</p>
                    <p class="mt-0.5 text-[12.5px] text-muted">نتیجه به‌صورت جزئی اعمال شد؛ موارد ناموفق ممکن است توسط همکار دیگری اقدام شده یا از صف خارج شده باشند.</p>
                    <ul v-if="bulkResult.skipped_ticket_ids.length" class="mt-2.5 grid list-none gap-1.5 p-0">
                        <li v-for="id in bulkResult.skipped_ticket_ids" :key="id" class="text-[12.5px]">
                            <span dir="ltr" class="font-mono">{{ skippedTitle(id) }}</span>
                        </li>
                    </ul>
                </div>
                <button type="button" class="ms-auto cursor-pointer rounded-[7px] border border-tone-amber-bd bg-white px-3 py-1.5 text-[12.5px]" @click="clearBulkResult">بستن</button>
            </div>
        </div>

        <SkeletonRows v-if="view === 'loading'" :count="5" label="در حال بارگذاری صف…" />

        <StateCard v-else-if="view === 'error'" kind="error" title="صف بارگذاری نشد" :body="errorMessage">
            <button type="button" class="btn-primary" @click="load">تلاش دوباره</button>
        </StateCard>

        <StateCard v-else-if="view === 'empty'" kind="empty" title="صف شما خالی است" :body="`تیکتی منتظر مرحلهٔ «${props.stepName}» نیست.`" />

        <div v-else>
            <div class="list-card">
                <div class="flex flex-wrap items-center gap-3 border-b border-[oklch(0.91_0.006_260)] bg-[oklch(0.975_0.003_260)] px-[18px] py-3">
                    <label class="flex cursor-pointer items-center gap-2.5 text-[13px]">
                        <input type="checkbox" :checked="allChecked" class="h-4 w-4 cursor-pointer accent-accent" @change="toggleAll" />
                        انتخاب همه
                    </label>
                    <span class="text-[12.5px] text-muted">{{ faDigits(queue.length) }} تیکت در انتظار اقدام شما</span>
                </div>
                <div
                    v-for="q in queue"
                    :key="q.id"
                    class="flex flex-wrap items-start gap-3.5 border-b border-[oklch(0.945_0.004_260)] px-[18px] py-[15px]"
                    :class="selected.has(q.id) ? 'bg-[oklch(0.985_0.012_255)]' : 'bg-white'"
                >
                    <label class="flex items-center gap-2.5 pt-0.5 cursor-pointer">
                        <input type="checkbox" :checked="selected.has(q.id)" :aria-label="`انتخاب تیکت ${q.tracking_code}`" class="h-4 w-4 cursor-pointer accent-accent" @change="toggle(q.id)" />
                    </label>
                    <div class="min-w-[200px] flex-[1_1_300px]">
                        <a :href="`/admin/tickets/${q.id}`" dir="ltr" class="inline-block font-mono text-[12.5px]">{{ q.tracking_code }}</a>
                        <div class="mt-0.5 text-[13.5px] font-medium [text-wrap:pretty]">{{ q.title }}</div>
                    </div>
                    <StatusBadge :status="q.status" :step-name="props.stepName" />
                    <a :href="`/admin/tickets/${q.id}`" class="ms-auto rounded-[7px] border border-input-border bg-white px-[13px] py-[7px] text-[12.5px] font-medium text-ink no-underline">بررسی</a>
                </div>
            </div>

            <div v-if="selectionCount > 0" role="region" aria-label="اقدام گروهی" class="sticky bottom-[18px] z-30 mt-[18px] flex flex-wrap items-center gap-3 rounded-xl bg-[oklch(0.22_0.015_260)] px-4 py-3 text-[oklch(0.97_0.003_260)] shadow-[0_8px_24px_-8px_oklch(0.3_0.02_260_/_0.45)]">
                <span aria-live="polite" class="text-[13.5px] font-medium">{{ faDigits(selectionCount) }} تیکت انتخاب شده</span>
                <div class="ms-auto flex flex-wrap gap-2">
                    <button type="button" class="cursor-pointer rounded-lg border border-[oklch(0.38_0.015_260)] bg-transparent px-3.5 py-2.5 text-[13px] text-[oklch(0.9_0.005_260)]" @click="clearSelection">پاک کردن انتخاب</button>
                    <button type="button" :disabled="bulkBusy" class="btn-primary" @click="bulkApprove">
                        {{ bulkBusy ? 'در حال ارسال…' : `تأیید ${faDigits(selectionCount)} مورد انتخاب‌شده` }}
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>
