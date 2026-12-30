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

		<div v-if="entry" class="mt-2 flex gap-2">
			<ui-input
				class="flex-1"
				:model-value="entry.query"
				:read-only="isReadOnly"
				prepend="?"
				:placeholder="__('name=value')"
				:aria-label="__('Query')"
				@update:model-value="queryUpdated"
				@focus="$emit('focus')"
				@blur="$emit('blur')"
			/>

			<ui-input
				class="flex-1"
				:model-value="entry.fragment"
				:read-only="isReadOnly"
				prepend="#"
				:placeholder="__('section')"
				:aria-label="__('Fragment')"
				@update:model-value="fragmentUpdated"
				@focus="$emit('focus')"
				@blur="$emit('blur')"
			/>
		</div>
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
		queryUpdated(typed) {
			this.update(joinEntryValue(this.entry.reference, typed, this.entry.fragment));
		},
		fragmentUpdated(typed) {
			this.update(joinEntryValue(this.entry.reference, this.entry.query, typed));
		},
	},
};
</script>
