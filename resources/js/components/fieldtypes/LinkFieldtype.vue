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

		<div v-if="entry" class="mt-2 flex items-start gap-2">
			<div class="flex-1">
				<ui-input
					:model-value="entry.query"
					:read-only="isReadOnly"
					prepend="?"
					:placeholder="__('name=value')"
					:aria-label="__('Query')"
					:aria-invalid="! isValidPart(entry.query)"
					@update:model-value="queryUpdated"
					@focus="$emit('focus')"
					@blur="$emit('blur')"
				/>
				<ui-error-message
					v-if="! isValidPart(entry.query)"
					class="mt-1"
					:text="__('The query cannot hold spaces, quotes, angle brackets, braces, pipes, backslashes or a lone %. Write a space as %20.')"
				/>
			</div>

			<div class="flex-1">
				<ui-input
					:model-value="entry.fragment"
					:read-only="isReadOnly"
					prepend="#"
					:placeholder="__('section')"
					:aria-label="__('Fragment')"
					:aria-invalid="! isValidPart(entry.fragment)"
					@update:model-value="fragmentUpdated"
					@focus="$emit('focus')"
					@blur="$emit('blur')"
				/>
				<ui-error-message
					v-if="! isValidPart(entry.fragment)"
					class="mt-1"
					:text="__('The fragment cannot hold spaces, quotes, angle brackets, braces, pipes, backslashes or a lone %. Write a space as %20.')"
				/>
			</div>
		</div>
	</div>
</template>

<script>
import { FieldtypeMixin as Fieldtype } from '@statamic/cms';
import { carryEnding, isValidPart, joinEntryValue, splitEntryValue } from '../../lib/link-ending.js';

export default {
	mixins: [Fieldtype],
	computed: {
		entry() {
			return splitEntryValue(this.value);
		},
	},
	methods: {
		isValidPart,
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
