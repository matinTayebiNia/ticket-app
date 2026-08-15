<script setup lang="ts">
import { computed, ref } from 'vue';
import api from '../../services/api';

const title = ref('');
const description = ref('');
const file = ref<File | null>(null);
const dragOver = ref(false);
const submitting = ref(false);
const errors = ref<Record<string, string[]>>({});
const generalError = ref('');

const fileSizeLabel = computed(() => (file.value ? `${(file.value.size / 1024 / 1024).toFixed(1)} مگابایت` : ''));

function fieldError(field: string): string | null {
    return errors.value[field]?.[0] ?? null;
}

function onDragOver(e: DragEvent): void {
    e.preventDefault();
    dragOver.value = true;
}
function onDragLeave(): void {
    dragOver.value = false;
}
function onDrop(e: DragEvent): void {
    e.preventDefault();
    dragOver.value = false;
    const dropped = e.dataTransfer?.files?.[0];
    if (dropped) file.value = dropped;
}
function onPick(e: Event): void {
    const picked = (e.target as HTMLInputElement).files?.[0];
    if (picked) file.value = picked;
}
function removeFile(): void {
    file.value = null;
}

async function submit(): Promise<void> {
    submitting.value = true;
    errors.value = {};
    generalError.value = '';

    try {
        if (!file.value) {
            errors.value = { attachment_uuid: ['پیوست الزامی است.'] };
            return;
        }

        const form = new FormData();
        form.append('file', file.value);
        const uploadResponse = await api.post<{ data: { uuid: string } }>('/media-files', form);

        const ticketResponse = await api.post<{ data: { id: number } }>('/tickets', {
            title: title.value,
            description: description.value,
            attachment_uuid: uploadResponse.data.data.uuid,
        });

        window.location.href = `/tickets/${ticketResponse.data.data.id}`;
    } catch (e: unknown) {
        const err = e as { status?: number; errors?: Record<string, string[]>; message?: string };
        if (err.status === 422 && err.errors) {
            errors.value = err.errors;
        } else {
            generalError.value = err.message ?? 'خطای غیرمنتظره رخ داد.';
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <section class="max-w-[720px]">
        <div class="mb-5">
            <h1 class="m-0 text-xl font-bold">ثبت تیکت جدید</h1>
            <p class="mt-1 text-[13px] text-muted">پس از ثبت، تیکت وارد نخستین مرحلهٔ گردش تأیید می‌شود و کد رهگیری دریافت می‌کند.</p>
        </div>

        <div
            v-if="generalError"
            role="alert"
            class="mb-4 flex items-start gap-2.5 rounded-[9px] border border-tone-red-bd bg-tone-red-bg px-[13px] py-[11px]"
        >
            <span aria-hidden="true" class="font-bold text-danger">✕</span>
            <div class="text-[13px] text-tone-red-fg">{{ generalError }}</div>
        </div>

        <form class="grid gap-[22px] rounded-xl border border-card-border bg-white p-6" @submit.prevent="submit">
            <div>
                <label for="t-title" class="field-label">عنوان <span class="text-danger">*</span></label>
                <input
                    id="t-title"
                    v-model="title"
                    type="text"
                    :aria-invalid="!!fieldError('title')"
                    aria-describedby="t-title-err"
                    placeholder="مثلاً: اختلال در چاپگر شبکه طبقه سوم"
                    class="field-input"
                    :class="fieldError('title') ? 'border-danger' : ''"
                />
                <p v-if="fieldError('title')" id="t-title-err" class="field-error">{{ fieldError('title') }}</p>
            </div>

            <div>
                <label for="t-desc" class="field-label">توضیحات <span class="text-danger">*</span></label>
                <textarea
                    id="t-desc"
                    v-model="description"
                    rows="5"
                    :aria-invalid="!!fieldError('description')"
                    aria-describedby="t-desc-err"
                    placeholder="شرح مشکل، محل دقیق و اقدام‌های انجام‌شده را بنویسید."
                    class="field-input resize-y leading-[1.8]"
                    :class="fieldError('description') ? 'border-danger' : ''"
                />
                <p v-if="fieldError('description')" id="t-desc-err" class="field-error">{{ fieldError('description') }}</p>
            </div>

            <div>
                <span class="field-label">پیوست <span class="text-danger">*</span></span>

                <div v-if="file" class="attachment-card">
                    <span aria-hidden="true" class="attachment-icon"></span>
                    <span class="min-w-0">
                        <span class="block truncate text-[13px] font-medium">{{ file.name }}</span>
                        <span class="block text-xs text-muted">{{ file.type || 'فایل' }} · {{ fileSizeLabel }}</span>
                    </span>
                    <button
                        type="button"
                        aria-label="حذف پیوست"
                        class="ms-auto cursor-pointer rounded-[7px] border border-[oklch(0.88_0.008_260)] bg-white px-3 py-1.5 text-[12.5px]"
                        @click="removeFile"
                    >
                        حذف
                    </button>
                </div>
                <div
                    v-else
                    class="rounded-[10px] border-[1.5px] border-dashed px-5 py-[26px] text-center"
                    :class="dragOver ? 'border-accent bg-accent-soft' : 'border-input-border bg-surface'"
                    @dragover="onDragOver"
                    @dragleave="onDragLeave"
                    @drop="onDrop"
                >
                    <div aria-hidden="true" class="mx-auto mb-3 h-8 w-8 rounded-lg border border-card-border bg-white"></div>
                    <p class="m-0 text-[13.5px] font-medium">فایل را اینجا رها کنید</p>
                    <p class="mb-3 mt-1 text-[12.5px] text-muted">
                        فایل های (jpg،png،pdf،zip،rar،xlsx،doc،docx،xls ) — حداکثر ۱۰ مگابایت — یک فایل
                    </p>
                    <label class="inline-block cursor-pointer rounded-lg border border-input-border bg-white px-4 py-2 text-[13px] font-medium">
                        انتخاب فایل
                        <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="sr-only" @change="onPick" />
                    </label>
                </div>
                <p v-if="fieldError('attachment_uuid')" class="field-error">{{ fieldError('attachment_uuid') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 border-t border-[oklch(0.945_0.004_260)] pt-1">
                <button type="submit" :disabled="submitting" class="btn-primary mt-4">
                    {{ submitting ? 'در حال ثبت…' : 'ثبت تیکت' }}
                </button>
                <a href="/tickets" class="btn-ghost mt-4 no-underline">انصراف</a>
            </div>
        </form>
    </section>
</template>
