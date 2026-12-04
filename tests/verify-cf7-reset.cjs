// Exercise Contact Form 7's response event without a browser or a REST submission.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const cases = [
	{ status: 'mail_sent', reset: true },
	{ status: 'spam', reset: true },
	{ status: 'validation_failed', fields: [{ field: 'form-challenge' }], reset: true },
	// Field errors are returned before PHP verifies, so the solved token is still usable.
	{ status: 'validation_failed', fields: [{ field: 'your-email' }], reset: false },
];

for (const { status, fields = [], reset } of cases) {
	let resetCount = 0;
	const listeners = {};
	class HTMLFormElement {}
	const form = new HTMLFormElement();
	const widget = {
		dataset: { challenge: 'cap', context: 'cf7_7', token: 'solved' },
		querySelector: () => ({ reset: () => { resetCount++; } }),
		closest: (selector) => selector === 'form' ? form : null,
		dispatchEvent: () => {},
	};
	Object.assign(form, {
		querySelectorAll: () => [widget],
		querySelector: () => ({ value: 'solved' }),
	});
	const document = {
		documentElement: {}, readyState: 'complete',
		querySelectorAll: () => [],
		addEventListener: (name, callback) => { listeners[name] = callback; },
	};
	vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../assets/challenge.js'), 'utf8'), {
		window: {}, document, HTMLFormElement,
		CustomEvent: class {},
		MutationObserver: class { observe() {} },
	});
	listeners.wpcf7submit({ target: form, detail: { apiResponse: { status, invalid_fields: fields } } });
	assert.equal(widget.dataset.token, reset ? '' : 'solved', `${status}: token state`);
	assert.equal(resetCount, reset ? 1 : 0, `${status}: Cap reset`);
}
console.log('Contact Form 7 reset checks passed.');
