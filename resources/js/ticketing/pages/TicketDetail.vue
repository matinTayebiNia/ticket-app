<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import StateCard from '../components/StateCard.vue';
import StatusBadge from '../components/StatusBadge.vue';
import ApprovalChainPills from '../components/ApprovalChainPills.vue';
import TimelineList from '../components/TimelineList.vue';
import { pill } from '../design/tokens';
import { useTicketDetail } from '../composables/useTicketDetail';
import type { ChainStep } from '../types';

const props = defineProps<{
    ticketId: number;
    backHref: string;
    backLabel: string;
}>();

const { ticket, view, errorMessage, errorStatus, load, deciding, decideErrors, approve, reject } = useTicketDetail(props.ticketId);

const action = ref<'approve' | 'reject'>('approve');
const reason = ref('');
const rejectReady = computed(() => reason.value.trim().length > 0);

const chain = computed<ChainStep[]>(() => ticket.value?.approval_chain ?? []);

async function onApprove(): Promise<void> {
    await approve();
}
async function onReject(): Promise<void> {
    if (!rejectReady.value) return;
    const ok = await reject(reason.value);
    if (ok) reason.value = '';
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString('fa-IR');
}

onMounted(load);
</script>

<template>
    <section>
        <a :href="backHref" class="mb-3.5 inline-block text-[13px]">‹ بازگشت به {{ backLabel }}</a>

        <div v-if="view === 'loading'" aria-busy="true" class="grid gap-[18px]">
            <div class="card grid gap-3">
                <div class="skeleton-bar h-3 w-[120px]" />
                <div class="skeleton-bar h-5 w-[min(420px,80%)]" />
                <div class="skeleton-bar h-6 w-[180px] rounded-full" />
            </div>
        </div>

        <StateCard
            v-else-if="view === 'error'"
            kind="error"
            :title="errorStatus === 403 ? 'دسترسی به این تیکت ندارید' : 'این تیکت بارگذاری نشد'"
            :body="errorMessage"
            padding="32px"
        >
            <button v-if="errorStatus !== 403" type="button" class="btn-primary" @click="load">تلاش دوباره</button>
            <a :href="backHref" class="btn-ghost no-underline">بازگشت به {{ backLabel }}</a>
        </StateCard>

        <div v-else-if="ticket" class="grid gap-[18px]">
            <div class="card">
                <div class="flex flex-wrap items-start gap-3.5">
                    <div class="min-w-0 flex-[1_1_320px]">
                        <span dir="ltr" class="inline-block font-mono text-[12.5px] text-muted">{{ ticket.tracking_code }}</span>
                        <h1 class="mb-2.5 mt-1 text-xl font-bold [text-wrap:pretty]">{{ ticket.title }}</h1>
                        <StatusBadge :status="ticket.status" :step-name="ticket.status === 'pending' ? ticket.current_step_name : ticket.rejected_at_step_name" />
                    </div>
                    <dl class="m-0 grid flex-none gap-2 text-[13px]">
                        <div class="flex gap-2"><dt class="min-w-[78px] text-muted">ثبت‌کننده</dt><dd class="m-0 font-medium">{{ ticket.user.name }}</dd></div>
                        <div class="flex gap-2"><dt class="min-w-[78px] text-muted">تاریخ ثبت</dt><dd class="m-0">{{ formatDate(ticket.created_at) }}</dd></div>
                    </dl>
                </div>
                <div v-if="chain.length" class="mt-[18px] border-t border-[oklch(0.945_0.004_260)] pt-4">
                    <span class="mb-2 block text-xs text-muted">مراحل تأیید این تیکت</span>
                    <ApprovalChainPills :chain="chain" />
                </div>
            </div>

            <div class="grid items-start gap-[18px] [grid-template-columns:repeat(auto-fit,minmax(330px,1fr))]">
                <div class="grid gap-[18px]">
                    <div class="card">
                        <h2 class="m-0 mb-2.5 text-sm font-semibold">توضیحات</h2>
                        <p class="m-0 text-[13.5px] leading-[1.9] text-[oklch(0.34_0.012_260)] [text-wrap:pretty]">{{ ticket.description }}</p>
                        <template v-if="ticket.attachment">
                            <h2 class="mb-2.5 mt-5 text-sm font-semibold">پیوست</h2>
                            <a :href="ticket.attachment.download_url ?? ticket.attachment.src" class="attachment-card">
                                <span aria-hidden="true" class="attachment-icon"></span>
                                <span class="min-w-0">
                                    <span class="block text-[13px] font-medium text-accent">{{ ticket.attachment.name }}</span>
                                    <span class="block text-xs text-muted">{{ ticket.attachment.mime_type }} · {{ (ticket.attachment.size / 1024 / 1024).toFixed(1) }} مگابایت · دریافت</span>
                                </span>
                                <span aria-hidden="true" class="ms-auto text-muted">↓</span>
                            </a>
                        </template>
                    </div>

                    <div v-if="ticket.can_decide" class="overflow-hidden rounded-xl border border-[oklch(0.88_0.03_255)] bg-white">
                        <div class="border-b border-[oklch(0.9_0.02_255)] bg-[oklch(0.975_0.012_255)] px-[18px] py-3.5">
                            <h2 class="m-0 text-sm font-semibold">اقدام شما — مرحلهٔ {{ ticket.current_step_name }}</h2>
                            <p class="mt-[3px] text-[12.5px] text-[oklch(0.5_0.02_260)]">تصمیم شما در گردش تأیید برای ثبت‌کننده نمایش داده می‌شود.</p>
                        </div>
                        <div class="p-[18px]">
                            <div role="radiogroup" aria-label="نوع اقدام" class="mb-4 flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    role="radio"
                                    :aria-checked="action === 'approve'"
                                    class="rounded-lg border px-4 py-2 text-[13px] transition-colors"
                                    :class="pill(action === 'approve')"
                                    @click="action = 'approve'"
                                >
                                    تأیید
                                </button>
                                <button
                                    type="button"
                                    role="radio"
                                    :aria-checked="action === 'reject'"
                                    class="rounded-lg border px-4 py-2 text-[13px] transition-colors"
                                    :class="pill(action === 'reject')"
                                    @click="action = 'reject'"
                                >
                                    رد کردن
                                </button>
                            </div>

                            <div v-if="action === 'approve'">
                                <button type="button" :disabled="deciding" class="btn-success mt-3.5" @click="onApprove">
                                    {{ deciding ? 'در حال ارسال…' : 'تأیید و ارسال به مرحلهٔ بعد' }}
                                </button>
                                <p v-if="decideErrors.ticket" class="mt-2 text-[12.5px] text-[oklch(0.47_0.15_25)]">{{ decideErrors.ticket[0] }}</p>
                            </div>
                            <div v-else>
                                <label for="a-reason" class="field-label">دلیل رد <span class="text-danger">*</span></label>
                                <textarea
                                    id="a-reason"
                                    v-model="reason"
                                    rows="3"
                                    aria-describedby="a-reason-hint"
                                    placeholder="دلیل رد را دقیق بنویسید؛ برای ثبت‌کننده نمایش داده می‌شود."
                                    class="field-input resize-y leading-[1.8]"
                                />
                                <p id="a-reason-hint" class="mt-1.5 text-[12.5px]" :class="rejectReady ? 'text-muted' : 'text-[oklch(0.47_0.15_25)]'">
                                    {{ rejectReady ? 'این متن در گردش تأیید تیکت برای ثبت‌کننده نمایش داده می‌شود.' : 'برای فعال شدن دکمهٔ رد، نوشتن دلیل الزامی است.' }}
                                </p>
                                <button
                                    type="button"
                                    :disabled="!rejectReady || deciding"
                                    class="btn-danger mt-3.5"
                                    @click="onReject"
                                >
                                    {{ deciding ? 'در حال ارسال…' : 'رد تیکت' }}
                                </button>
                                <p v-if="decideErrors.reason" class="mt-2 text-[12.5px] text-[oklch(0.47_0.15_25)]">{{ decideErrors.reason[0] }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="mb-[18px] flex items-baseline gap-2.5">
                        <h2 class="m-0 text-sm font-semibold">گردش تأیید</h2>
                        <span class="text-xs text-muted">{{ ticket.logs.length }} رویداد · از قدیمی‌ترین</span>
                    </div>
                    <TimelineList :events="ticket.logs" />
                </div>
            </div>
        </div>
    </section>
</template>
