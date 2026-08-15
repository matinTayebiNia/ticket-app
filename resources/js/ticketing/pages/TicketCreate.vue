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
    <section style="max-width: 720px">
        <div style="margin-bottom: 20px">
            <h1 style="margin: 0; font-size: 20px; font-weight: 700">ثبت تیکت جدید</h1>
            <p style="margin: 4px 0 0; font-size: 13px; color: oklch(0.54 0.015 260)">پس از ثبت، تیکت وارد نخستین مرحلهٔ گردش تأیید می‌شود و کد رهگیری دریافت می‌کند.</p>
        </div>

        <div v-if="generalError" role="alert" style="display: flex; gap: 10px; align-items: flex-start; padding: 11px 13px; margin-bottom: 16px; border-radius: 9px; background: oklch(0.965 0.022 25); border: 1px solid oklch(0.88 0.05 25)">
            <span aria-hidden="true" style="color: oklch(0.5 0.16 25); font-weight: 700">✕</span>
            <div style="font-size: 13px; color: oklch(0.44 0.13 25)">{{ generalError }}</div>
        </div>

        <form style="background: #fff; border: 1px solid oklch(0.9 0.006 260); border-radius: 12px; padding: 24px; display: grid; gap: 22px" @submit.prevent="submit">
            <div>
                <label for="t-title" style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 6px">عنوان <span style="color: oklch(0.5 0.16 25)">*</span></label>
                <input
                    id="t-title"
                    v-model="title"
                    type="text"
                    :aria-invalid="!!fieldError('title')"
                    aria-describedby="t-title-err"
                    placeholder="مثلاً: اختلال در چاپگر شبکه طبقه سوم"
                    :style="{ width: '100%', padding: '10px 12px', borderRadius: '8px', background: '#fff', border: `1px solid ${fieldError('title') ? 'oklch(0.72 0.14 25)' : 'oklch(0.86 0.008 260)'}` }"
                />
                <p v-if="fieldError('title')" id="t-title-err" style="margin: 6px 0 0; font-size: 12.5px; color: oklch(0.47 0.15 25)">{{ fieldError('title') }}</p>
            </div>

            <div>
                <label for="t-desc" style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 6px">توضیحات <span style="color: oklch(0.5 0.16 25)">*</span></label>
                <textarea
                    id="t-desc"
                    v-model="description"
                    rows="5"
                    :aria-invalid="!!fieldError('description')"
                    aria-describedby="t-desc-err"
                    placeholder="شرح مشکل، محل دقیق و اقدام‌های انجام‌شده را بنویسید."
                    :style="{ width: '100%', padding: '10px 12px', borderRadius: '8px', background: '#fff', resize: 'vertical', lineHeight: 1.8, border: `1px solid ${fieldError('description') ? 'oklch(0.72 0.14 25)' : 'oklch(0.86 0.008 260)'}` }"
                />
                <p v-if="fieldError('description')" id="t-desc-err" style="margin: 6px 0 0; font-size: 12.5px; color: oklch(0.47 0.15 25)">{{ fieldError('description') }}</p>
            </div>

            <div>
                <span style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 6px">پیوست <span style="color: oklch(0.5 0.16 25)">*</span></span>

                <div v-if="file" style="display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid oklch(0.9 0.006 260); border-radius: 10px; background: oklch(0.985 0.002 260)">
                    <span aria-hidden="true" style="width: 30px; height: 34px; border-radius: 5px; background: oklch(0.94 0.01 255); border: 1px solid oklch(0.88 0.02 255); flex: none; display: inline-block"></span>
                    <span style="min-width: 0">
                        <span style="display: block; font-size: 13px; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap">{{ file.name }}</span>
                        <span style="display: block; font-size: 12px; color: oklch(0.54 0.015 260)">{{ file.type || 'فایل' }} · {{ fileSizeLabel }}</span>
                    </span>
                    <button type="button" aria-label="حذف پیوست" style="margin-inline-start: auto; padding: 6px 12px; border-radius: 7px; border: 1px solid oklch(0.88 0.008 260); background: #fff; cursor: pointer; font-size: 12.5px" @click="removeFile">حذف</button>
                </div>
                <div
                    v-else
                    :style="{ border: `1.5px dashed ${dragOver ? 'oklch(0.6 0.12 255)' : 'oklch(0.86 0.01 260)'}`, background: dragOver ? 'oklch(0.975 0.018 255)' : 'oklch(0.99 0.002 260)', borderRadius: '10px', padding: '26px 20px', textAlign: 'center' }"
                    @dragover="onDragOver"
                    @dragleave="onDragLeave"
                    @drop="onDrop"
                >
                    <div aria-hidden="true" style="width: 32px; height: 32px; border-radius: 8px; background: #fff; border: 1px solid oklch(0.9 0.006 260); margin: 0 auto 12px"></div>
                    <p style="margin: 0; font-size: 13.5px; font-weight: 500">فایل را اینجا رها کنید</p>
                    <p style="margin: 4px 0 12px; font-size: 12.5px; color: oklch(0.54 0.015 260)">فقط PDF یا تصویر (JPG، PNG، WebP) — حداکثر ۱۰ مگابایت — یک فایل</p>
                    <label style="display: inline-block; padding: 8px 16px; border-radius: 8px; border: 1px solid oklch(0.86 0.008 260); background: #fff; cursor: pointer; font-size: 13px; font-weight: 500">
                        انتخاب فایل
                        <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0)" @change="onPick" />
                    </label>
                </div>
                <p v-if="fieldError('attachment_uuid')" style="margin: 6px 0 0; font-size: 12.5px; color: oklch(0.47 0.15 25)">{{ fieldError('attachment_uuid') }}</p>
            </div>

            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding-top: 4px; border-top: 1px solid oklch(0.945 0.004 260)">
                <button type="submit" :disabled="submitting" style="margin-top: 16px; padding: 10px 18px; border-radius: 8px; border: 1px solid oklch(0.47 0.13 255); background: oklch(0.52 0.13 255); color: #fff; font-weight: 600; cursor: pointer">
                    {{ submitting ? 'در حال ثبت…' : 'ثبت تیکت' }}
                </button>
                <a href="/tickets" style="margin-top: 16px; padding: 10px 16px; border-radius: 8px; border: 1px solid oklch(0.86 0.008 260); background: #fff; text-decoration: none; color: inherit">انصراف</a>
            </div>
        </form>
    </section>
</template>
