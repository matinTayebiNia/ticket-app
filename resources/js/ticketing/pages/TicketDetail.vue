<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import StateCard from '../components/StateCard.vue';
import StatusBadge from '../components/StatusBadge.vue';
import ApprovalChainPills from '../components/ApprovalChainPills.vue';
import TimelineList from '../components/TimelineList.vue';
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
        <a :href="backHref" style="font-size: 13px; display: inline-block; margin-bottom: 14px">‹ بازگشت به {{ backLabel }}</a>

        <div v-if="view === 'loading'" aria-busy="true" style="display: grid; gap: 18px">
            <div style="background: #fff; border: 1px solid oklch(0.9 0.006 260); border-radius: 12px; padding: 22px; display: grid; gap: 12px">
                <div style="width: 120px; height: 12px; border-radius: 6px; background: oklch(0.93 0.005 260); animation: sk 1.5s ease-in-out infinite" />
                <div style="width: min(420px, 80%); height: 20px; border-radius: 6px; background: oklch(0.93 0.005 260); animation: sk 1.5s ease-in-out infinite" />
                <div style="width: 180px; height: 24px; border-radius: 999px; background: oklch(0.93 0.005 260); animation: sk 1.5s ease-in-out infinite" />
            </div>
        </div>

        <StateCard
            v-else-if="view === 'error'"
            kind="error"
            :title="errorStatus === 403 ? 'دسترسی به این تیکت ندارید' : 'این تیکت بارگذاری نشد'"
            :body="errorMessage"
            padding="32px"
        >
            <button v-if="errorStatus !== 403" type="button" style="padding: 9px 16px; border-radius: 8px; border: 1px solid oklch(0.47 0.13 255); background: oklch(0.52 0.13 255); color: #fff; font-weight: 600; cursor: pointer" @click="load">تلاش دوباره</button>
            <a :href="backHref" style="padding: 9px 16px; border-radius: 8px; border: 1px solid oklch(0.86 0.008 260); background: #fff; text-decoration: none; color: inherit">بازگشت به {{ backLabel }}</a>
        </StateCard>

        <div v-else-if="ticket" style="display: grid; gap: 18px">
            <div style="background: #fff; border: 1px solid oklch(0.9 0.006 260); border-radius: 12px; padding: 22px">
                <div style="display: flex; gap: 14px; align-items: flex-start; flex-wrap: wrap">
                    <div style="min-width: 0; flex: 1 1 320px">
                        <span dir="ltr" style="font-family: ui-monospace, monospace; font-size: 12.5px; color: oklch(0.54 0.015 260); display: inline-block">{{ ticket.tracking_code }}</span>
                        <h1 style="margin: 4px 0 10px; font-size: 20px; font-weight: 700; text-wrap: pretty">{{ ticket.title }}</h1>
                        <StatusBadge :status="ticket.status" :step-name="ticket.status === 'pending' ? ticket.current_step_name : ticket.rejected_at_step_name" />
                    </div>
                    <dl style="margin: 0; display: grid; gap: 8px; font-size: 13px; flex: 0 0 auto">
                        <div style="display: flex; gap: 8px"><dt style="color: oklch(0.54 0.015 260); min-width: 78px">ثبت‌کننده</dt><dd style="margin: 0; font-weight: 500">{{ ticket.user.name }}</dd></div>
                        <div style="display: flex; gap: 8px"><dt style="color: oklch(0.54 0.015 260); min-width: 78px">تاریخ ثبت</dt><dd style="margin: 0">{{ formatDate(ticket.created_at) }}</dd></div>
                    </dl>
                </div>
                <div v-if="chain.length" style="margin-top: 18px; padding-top: 16px; border-top: 1px solid oklch(0.945 0.004 260)">
                    <span style="display: block; font-size: 12px; color: oklch(0.54 0.015 260); margin-bottom: 8px">مراحل تأیید این تیکت</span>
                    <ApprovalChainPills :chain="chain" />
                </div>
            </div>

            <div style="display: grid; gap: 18px; grid-template-columns: repeat(auto-fit, minmax(330px, 1fr)); align-items: start">
                <div style="display: grid; gap: 18px">
                    <div style="background: #fff; border: 1px solid oklch(0.9 0.006 260); border-radius: 12px; padding: 22px">
                        <h2 style="margin: 0 0 10px; font-size: 14px; font-weight: 600">توضیحات</h2>
                        <p style="margin: 0; font-size: 13.5px; line-height: 1.9; color: oklch(0.34 0.012 260); text-wrap: pretty">{{ ticket.description }}</p>
                        <template v-if="ticket.attachment">
                            <h2 style="margin: 20px 0 10px; font-size: 14px; font-weight: 600">پیوست</h2>
                            <a :href="ticket.attachment.download_url ?? ticket.attachment.src" style="display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid oklch(0.9 0.006 260); border-radius: 10px; background: oklch(0.985 0.002 260); text-decoration: none; color: inherit">
                                <span aria-hidden="true" style="width: 28px; height: 32px; border-radius: 5px; background: oklch(0.94 0.01 255); border: 1px solid oklch(0.88 0.02 255); flex: none; display: inline-block"></span>
                                <span style="min-width: 0">
                                    <span style="display: block; font-size: 13px; font-weight: 500; color: oklch(0.52 0.13 255)">{{ ticket.attachment.name }}</span>
                                    <span style="display: block; font-size: 12px; color: oklch(0.54 0.015 260)">{{ ticket.attachment.mime_type }} · {{ (ticket.attachment.size / 1024 / 1024).toFixed(1) }} مگابایت · دریافت</span>
                                </span>
                                <span aria-hidden="true" style="margin-inline-start: auto; color: oklch(0.54 0.015 260)">↓</span>
                            </a>
                        </template>
                    </div>

                    <div v-if="ticket.can_decide" style="background: #fff; border: 1px solid oklch(0.88 0.03 255); border-radius: 12px; overflow: hidden">
                        <div style="padding: 14px 18px; background: oklch(0.975 0.012 255); border-bottom: 1px solid oklch(0.9 0.02 255)">
                            <h2 style="margin: 0; font-size: 14px; font-weight: 600">اقدام شما — مرحلهٔ {{ ticket.current_step_name }}</h2>
                            <p style="margin: 3px 0 0; font-size: 12.5px; color: oklch(0.5 0.02 260)">تصمیم شما در گردش تأیید برای ثبت‌کننده نمایش داده می‌شود.</p>
                        </div>
                        <div style="padding: 18px">
                            <div role="radiogroup" aria-label="نوع اقدام" style="display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap">
                                <button
                                    type="button"
                                    role="radio"
                                    :aria-checked="action === 'approve'"
                                    :style="{ padding: '8px 16px', borderRadius: '8px', cursor: 'pointer', fontSize: '13px', fontWeight: action === 'approve' ? 600 : 400, background: action === 'approve' ? 'oklch(0.955 0.025 255)' : '#fff', color: action === 'approve' ? 'oklch(0.38 0.11 255)' : 'oklch(0.4 0.012 260)', border: `1px solid ${action === 'approve' ? 'oklch(0.85 0.05 255)' : 'oklch(0.9 0.006 260)'}` }"
                                    @click="action = 'approve'"
                                >
                                    تأیید
                                </button>
                                <button
                                    type="button"
                                    role="radio"
                                    :aria-checked="action === 'reject'"
                                    :style="{ padding: '8px 16px', borderRadius: '8px', cursor: 'pointer', fontSize: '13px', fontWeight: action === 'reject' ? 600 : 400, background: action === 'reject' ? 'oklch(0.955 0.025 255)' : '#fff', color: action === 'reject' ? 'oklch(0.38 0.11 255)' : 'oklch(0.4 0.012 260)', border: `1px solid ${action === 'reject' ? 'oklch(0.85 0.05 255)' : 'oklch(0.9 0.006 260)'}` }"
                                    @click="action = 'reject'"
                                >
                                    رد کردن
                                </button>
                            </div>

                            <div v-if="action === 'approve'">
                                <button type="button" :disabled="deciding" style="margin-top: 14px; padding: 10px 18px; border-radius: 8px; border: 1px solid oklch(0.42 0.11 155); background: oklch(0.48 0.11 155); color: #fff; font-weight: 600; cursor: pointer" @click="onApprove">
                                    {{ deciding ? 'در حال ارسال…' : 'تأیید و ارسال به مرحلهٔ بعد' }}
                                </button>
                                <p v-if="decideErrors.ticket" style="margin: 8px 0 0; font-size: 12.5px; color: oklch(0.47 0.15 25)">{{ decideErrors.ticket[0] }}</p>
                            </div>
                            <div v-else>
                                <label for="a-reason" style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 6px">دلیل رد <span style="color: oklch(0.5 0.16 25)">*</span></label>
                                <textarea
                                    id="a-reason"
                                    v-model="reason"
                                    rows="3"
                                    aria-describedby="a-reason-hint"
                                    placeholder="دلیل رد را دقیق بنویسید؛ برای ثبت‌کننده نمایش داده می‌شود."
                                    style="width: 100%; padding: 10px 12px; border: 1px solid oklch(0.86 0.008 260); border-radius: 8px; line-height: 1.8; resize: vertical"
                                />
                                <p id="a-reason-hint" :style="{ margin: '6px 0 0', fontSize: '12.5px', color: rejectReady ? 'oklch(0.54 0.015 260)' : 'oklch(0.47 0.15 25)' }">
                                    {{ rejectReady ? 'این متن در گردش تأیید تیکت برای ثبت‌کننده نمایش داده می‌شود.' : 'برای فعال شدن دکمهٔ رد، نوشتن دلیل الزامی است.' }}
                                </p>
                                <button
                                    type="button"
                                    :disabled="!rejectReady || deciding"
                                    :style="{ marginTop: '14px', padding: '10px 18px', borderRadius: '8px', fontWeight: 600, background: rejectReady ? 'oklch(0.52 0.16 25)' : 'oklch(0.95 0.004 260)', color: rejectReady ? '#fff' : 'oklch(0.66 0.01 260)', border: `1px solid ${rejectReady ? 'oklch(0.46 0.16 25)' : 'oklch(0.9 0.006 260)'}`, cursor: rejectReady ? 'pointer' : 'not-allowed' }"
                                    @click="onReject"
                                >
                                    {{ deciding ? 'در حال ارسال…' : 'رد تیکت' }}
                                </button>
                                <p v-if="decideErrors.reason" style="margin: 8px 0 0; font-size: 12.5px; color: oklch(0.47 0.15 25)">{{ decideErrors.reason[0] }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="background: #fff; border: 1px solid oklch(0.9 0.006 260); border-radius: 12px; padding: 22px">
                    <div style="display: flex; align-items: baseline; gap: 10px; margin-bottom: 18px">
                        <h2 style="margin: 0; font-size: 14px; font-weight: 600">گردش تأیید</h2>
                        <span style="font-size: 12px; color: oklch(0.54 0.015 260)">{{ ticket.logs.length }} رویداد · از قدیمی‌ترین</span>
                    </div>
                    <TimelineList :events="ticket.logs" />
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
@keyframes sk {
    0% {
        opacity: 0.5;
    }
    50% {
        opacity: 1;
    }
    100% {
        opacity: 0.5;
    }
}
</style>
