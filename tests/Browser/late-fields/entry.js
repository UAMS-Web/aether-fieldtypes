import Alpine from '@alpinejs/csp';

import {
	registerCalculationEngine,
	registerProductPricingEngine,
	registerTotalPricingEngine,
} from '../../../resources/js/alpine.js';

window.Alpine = Alpine;

/** Every write to a calculated field, as [handle, value]. */
window.writes = [];

Alpine.data('lateForm', () => ({
	show: false,
	qty: '3',
	outStored: '',
	fixedStored: '',
	toggle() {
		this.show = !this.show;
	},
	get out() {
		return this.outStored;
	},
	set out(value) {
		window.writes.push(['out', value]);
		this.outStored = value;
	},
	get fixed() {
		return this.fixedStored;
	},
	set fixed(value) {
		window.writes.push(['fixed', value]);
		this.fixedStored = value;
	},
}));

// A host registers its engines before it starts Alpine.
registerCalculationEngine();
registerProductPricingEngine();
registerTotalPricingEngine();
Alpine.start();
