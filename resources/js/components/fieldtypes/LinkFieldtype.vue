<template>
	<div>
		<link-fieldtype
			v-bind="$props"
			:value="entry ? entry.reference : value"
			@update:value="choiceUpdated"
			@update:meta="updateMeta"
			@focus="$emit('focus')"
			@blur="$emit('blur')"
			@replicator-preview-updated="$emit('replicator-preview-updated', $event)"
		/>

		<ui-input
			v-if="entry"
			class="mt-2"
			:model-value="entry.ending"
			:read-only="isReadOnly"
			:prepend="__('Section or query')"
			placeholder="#section or ?name=value"
			:aria-label="__('Section or query')"
			@update:model-value="endingUpdated"
			@focus="$emit('focus')"
			@blur="$emit('blur')"
		/>
	</div>
</template>

<script>
import { FieldtypeMixin as Fieldtype } from '@statamic/cms';
import { carryEnding, joinEntryValue, splitEntryValue } from '../../lib/link-ending.js';

export default {
	mixins: [Fieldtype],
	computed: {
		entry() {
			return splitEntryValue(this.value);
		},
	},
	methods: {
		choiceUpdated(next) {
			this.update(carryEnding(this.value, next));
		},
		endingUpdated(typed) {
			this.update(joinEntryValue(this.entry.reference, typed));
		},
	},
};
</script>
