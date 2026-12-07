<template>
	<custom-text-input
		:value="displayValue"
		:model-value="displayValue"
		:meta="meta"
		:id="id"
		:field-id="fieldId"
		:name="name"
		:readonly="isReadOnly"
		:config="effectiveConfig"
		@update:modelValue="onInput"
		@focus="$emit('focus')"
		@blur="$emit('blur')"
	/>
</template>

<script>
import { FieldtypeMixin as Fieldtype } from '@statamic/cms';
import { phoneDisplayValue, phoneStoredValue } from '../../lib/phone-field.js';
import CustomTextInputFieldtypeMixin from './mixins/CustomTextInputFieldtypeMixin.js';

export default {
	mixins: [Fieldtype, CustomTextInputFieldtypeMixin],
	data() {
		return {
			internalValue: this.value
		};
	},
	computed: {
		displayValue() {
			return phoneDisplayValue(this.internalValue, this.effectiveConfig);
		}
	},
	watch: {
		value(newVal) {
			this.internalValue = newVal;
		}
	},
	methods: {
		onInput(val) {
			this.internalValue = val;
			this.update(phoneStoredValue(val, this.effectiveConfig));
		}
	}
};
</script>
