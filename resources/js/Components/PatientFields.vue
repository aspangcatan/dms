<script setup>
/** Patient inputs, shared by the request form and the correction dialog. */
defineProps({
    form: { type: Object, required: true },
});

const today = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Manila' }).format(new Date());

const fields = [
    { name: 'patient_hospital_number', label: 'Hospital number', max: 50, required: true },
    { name: 'patient_birthdate', label: 'Date of birth (optional)', type: 'date' },
    { name: 'patient_last_name', label: 'Last name', max: 100, required: true },
    { name: 'patient_first_name', label: 'First name', max: 100, required: true },
    { name: 'patient_middle_name', label: 'Middle name (optional)', max: 100 },
    { name: 'patient_suffix', label: 'Suffix (optional)', max: 20 },
];
</script>

<template>
    <div class="grid sm:grid-cols-2 gap-space-md">
        <div v-for="field in fields" :key="field.name" class="flex flex-col gap-1.5">
            <label :for="field.name" class="font-label-md text-label-md font-semibold">{{ field.label }}</label>
            <input
                :id="field.name"
                v-model="form[field.name]"
                :type="field.type ?? 'text'"
                :maxlength="field.max"
                :max="field.type === 'date' ? today : undefined"
                :required="field.required"
                autocomplete="off"
                class="w-full p-3 rounded-lg bg-surface-container-low"
            />
            <span v-if="form.errors[field.name]" class="text-body-sm text-error" role="alert">{{ form.errors[field.name] }}</span>
        </div>
    </div>
</template>
